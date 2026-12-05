<?php

namespace App\Services;

use App\Models\Sach;
use App\Models\TacGia;
use App\Models\TheLoai;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Normalizer;
use RuntimeException;

class BookCsvImportService
{
    public const EXPECTED_HEADERS = [
        'ten_sach',
        'the_loai',
        'tac_gia_1',
        'tac_gia_2',
        'tac_gia_3',
        'tac_gia_4',
        'nam_xuat_ban',
        'nha_xuat_ban',
        'so_luong',
        'mo_ta',
    ];

    public const MAX_ROWS = 1000;

    public const MAX_FILE_SIZE = 5242880; // 5 MB

    public const STAGING_DISK = 'local';

    public const STAGING_DIR = 'csv-imports';

    /**
     * Stage an uploaded file in private local storage bound to the user.
     *
     * @return array{token: string, original_name: string, file_path: string}
     */
    public function stageUploadedFile(UploadedFile $file, int|string $userId): array
    {
        if ($file->getSize() > self::MAX_FILE_SIZE) {
            throw new InvalidArgumentException('Dung lượng file vượt quá giới hạn cho phép (tối đa 5 MB).');
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());
        if ($extension !== 'csv') {
            throw new InvalidArgumentException('Định dạng file không hợp lệ. Chỉ chấp nhận file .csv.');
        }

        $token = Str::random(40);
        $fileName = "import_{$userId}_{$token}.csv";
        $path = $file->storeAs(self::STAGING_DIR, $fileName, self::STAGING_DISK);

        if (! $path) {
            throw new RuntimeException('Không thể lưu file tải lên vào vùng lưu trữ tạm.');
        }

        return [
            'token' => $token,
            'original_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'absolute_path' => Storage::disk(self::STAGING_DISK)->path($path),
        ];
    }

    /**
     * Get the real storage path for a staged import token.
     */
    public function getStagedFilePath(string $token, int|string $userId): ?string
    {
        $fileName = "import_{$userId}_{$token}.csv";
        $path = self::STAGING_DIR.'/'.$fileName;

        if (! Storage::disk(self::STAGING_DISK)->exists($path)) {
            return null;
        }

        return Storage::disk(self::STAGING_DISK)->path($path);
    }

    /**
     * Delete a staged file.
     */
    public function deleteStagedFile(string $token, int|string $userId): void
    {
        $fileName = "import_{$userId}_{$token}.csv";
        $path = self::STAGING_DIR.'/'.$fileName;

        if (Storage::disk(self::STAGING_DISK)->exists($path)) {
            Storage::disk(self::STAGING_DISK)->delete($path);
        }
    }

    /**
     * Parse and validate CSV data from file.
     *
     * @return array{
     *     total_rows: int,
     *     valid_count: int,
     *     invalid_count: int,
     *     errors: array<int, array{row: int, column: string, message: string}>,
     *     rows: array<int, mixed>,
     *     can_import: bool
     * }
     */
    public function parseAndValidate(string $absolutePath): array
    {
        if (! file_exists($absolutePath) || ! is_readable($absolutePath)) {
            throw new RuntimeException('Không tìm thấy file import hoặc file không thể đọc được.');
        }

        $handle = fopen($absolutePath, 'r');
        if ($handle === false) {
            throw new RuntimeException('Không thể mở file CSV.');
        }

        try {
            // Read first line (header)
            $firstLine = fgets($handle);
            if ($firstLine === false) {
                return [
                    'total_rows' => 0,
                    'valid_count' => 0,
                    'invalid_count' => 0,
                    'errors' => [
                        ['row' => 1, 'column' => 'header', 'message' => 'File CSV rỗng, không có dữ liệu tiêu đề.'],
                    ],
                    'rows' => [],
                    'can_import' => false,
                ];
            }

            // Strip UTF-8 BOM if present
            if (str_starts_with($firstLine, "\xEF\xBB\xBF")) {
                $firstLine = substr($firstLine, 3);
            }

            $headers = str_getcsv($firstLine, ',');
            $headers = array_map(fn ($h): string => $this->normalizeString((string) $h), $headers);

            // Validate header
            $headerErrors = $this->validateHeaders($headers);
            if (! empty($headerErrors)) {
                return [
                    'total_rows' => 0,
                    'valid_count' => 0,
                    'invalid_count' => 0,
                    'errors' => $headerErrors,
                    'rows' => [],
                    'can_import' => false,
                ];
            }

            // Pre-load reference catalogs for fast, ambiguity-aware lookup
            $genresCatalog = $this->buildGenreCatalog();
            $authorsCatalog = $this->buildAuthorCatalog();

            // Cache existing books for duplicate checking
            $existingBooks = Sach::query()
                ->with('tacGias')
                ->select(['id', 'ten_sach', 'nam_xuat_ban', 'nha_xuat_ban'])
                ->get();

            $rows = [];
            $allErrors = [];
            $fileSeenKeys = [];
            $lineNumber = 1; // 1 was header
            $dataRowCount = 0;

            while (($data = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
                $lineNumber++;

                // Ignore completely empty lines
                if ($this->isEmptyRow($data)) {
                    continue;
                }

                $dataRowCount++;
                if ($dataRowCount > self::MAX_ROWS) {
                    $allErrors[] = [
                        'row' => $lineNumber,
                        'column' => 'file',
                        'message' => 'Số lượng bản ghi vượt quá giới hạn tối đa 1.000 dòng trong một lần nhập.',
                    ];
                    break;
                }

                // Pad data row if column count is shorter
                if (count($data) < count(self::EXPECTED_HEADERS)) {
                    $data = array_pad($data, count(self::EXPECTED_HEADERS), '');
                }

                $rowAssoc = [];
                foreach (self::EXPECTED_HEADERS as $idx => $key) {
                    $rowAssoc[$key] = isset($data[$idx]) ? trim((string) $data[$idx]) : '';
                }

                $validatedRow = $this->validateRow(
                    $rowAssoc,
                    $lineNumber,
                    $genresCatalog,
                    $authorsCatalog,
                    $existingBooks,
                    $fileSeenKeys
                );

                if (! empty($validatedRow['errors'])) {
                    foreach ($validatedRow['errors'] as $err) {
                        $allErrors[] = [
                            'row' => $lineNumber,
                            'column' => $err['column'],
                            'message' => $err['message'],
                        ];
                    }
                }

                $rows[] = $validatedRow;
            }

            $validCount = count(array_filter($rows, fn ($r): bool => (bool) $r['is_valid']));
            $invalidCount = count($rows) - $validCount;
            $canImport = count($rows) > 0 && $invalidCount === 0 && empty($allErrors);

            return [
                'total_rows' => count($rows),
                'valid_count' => $validCount,
                'invalid_count' => $invalidCount,
                'errors' => $allErrors,
                'rows' => $rows,
                'can_import' => $canImport,
            ];
        } finally {
            fclose($handle);
        }
    }

    /**
     * Execute the actual import inside a database transaction.
     *
     * @return array{imported_count: int}
     */
    public function executeImport(string $absolutePath): array
    {
        $analysis = $this->parseAndValidate($absolutePath);

        if (! $analysis['can_import']) {
            $firstErr = $analysis['errors'][0]['message'] ?? 'Dữ liệu CSV không hợp lệ.';
            throw new RuntimeException("Không thể thực hiện nhập sách: {$firstErr}");
        }

        $importedCount = 0;

        DB::transaction(function () use ($analysis, &$importedCount): void {
            foreach ($analysis['rows'] as $row) {
                $bookData = [
                    'ten_sach' => $row['ten_sach'],
                    'the_loai_id' => $row['the_loai_id'],
                    'nam_xuat_ban' => $row['nam_xuat_ban'],
                    'nha_xuat_ban' => $row['nha_xuat_ban'],
                    'so_luong' => $row['so_luong'],
                    'mo_ta' => $row['mo_ta'],
                    'hinh_anh' => null,
                ];

                $sach = Sach::query()->create($bookData);
                $sach->tacGias()->sync($row['author_ids']);
                $importedCount++;
            }
        });

        return [
            'imported_count' => $importedCount,
        ];
    }

    /**
     * Validate CSV headers.
     *
     * @param  array<string>  $headers
     * @return array<int, array{row: int, column: string, message: string}>
     */
    protected function validateHeaders(array $headers): array
    {
        $errors = [];
        $expected = self::EXPECTED_HEADERS;

        // Check for duplicates in header
        $counts = array_count_values($headers);
        foreach ($counts as $name => $count) {
            if ($name !== '' && $count > 1) {
                $errors[] = [
                    'row' => 1,
                    'column' => $name,
                    'message' => "Cột tiêu đề '{$name}' bị lặp lại ({$count} lần).",
                ];
            }
        }

        // Check missing required columns
        $missing = array_diff($expected, $headers);
        if (! empty($missing)) {
            $errors[] = [
                'row' => 1,
                'column' => 'header',
                'message' => 'File CSV thiếu các cột bắt buộc: '.implode(', ', $missing).'.',
            ];
        }

        // Check unexpected columns
        $extra = array_diff($headers, $expected);
        if (! empty($extra)) {
            $errors[] = [
                'row' => 1,
                'column' => 'header',
                'message' => 'File CSV chứa các cột không được hỗ trợ: '.implode(', ', $extra).'.',
            ];
        }

        return $errors;
    }

    /**
     * Validate an individual row.
     *
     * @param  array<string, string>  $row
     * @param  array<string, mixed>  $genresCatalog
     * @param  array<string, mixed>  $authorsCatalog
     * @param  array<string, int>  $fileSeenKeys
     * @return array<string, mixed>
     */
    protected function validateRow(
        array $row,
        int $lineNumber,
        array $genresCatalog,
        array $authorsCatalog,
        mixed $existingBooks,
        array &$fileSeenKeys
    ): array {
        $rowErrors = [];

        // 1. ten_sach: required, string, max 200
        $tenSach = $this->normalizeString($row['ten_sach'] ?? '');
        if ($tenSach === '') {
            $rowErrors[] = ['column' => 'ten_sach', 'message' => "Dòng {$lineNumber}: 'ten_sach' không được để trống."];
        } elseif (mb_strlen($tenSach) > 200) {
            $rowErrors[] = ['column' => 'ten_sach', 'message' => "Dòng {$lineNumber}: 'ten_sach' vượt quá 200 ký tự."];
        }

        // 2. the_loai: required, must exist in DB
        $theLoaiRaw = $this->normalizeString($row['the_loai'] ?? '');
        $theLoaiId = null;
        $theLoaiDisplayName = $theLoaiRaw;

        if ($theLoaiRaw === '') {
            $rowErrors[] = ['column' => 'the_loai', 'message' => "Dòng {$lineNumber}: 'the_loai' không được để trống."];
        } else {
            $normalizedKey = mb_strtolower($theLoaiRaw);
            if (! isset($genresCatalog[$normalizedKey])) {
                $rowErrors[] = ['column' => 'the_loai', 'message' => "Dòng {$lineNumber}: Thể loại '{$theLoaiRaw}' không tồn tại trong hệ thống."];
            } elseif ($genresCatalog[$normalizedKey]['ambiguous']) {
                $rowErrors[] = ['column' => 'the_loai', 'message' => "Dòng {$lineNumber}: Thể loại '{$theLoaiRaw}' khớp với nhiều bản ghi trùng tên. Không thể tự động xác định."];
            } else {
                $theLoaiId = (int) $genresCatalog[$normalizedKey]['id'];
                $theLoaiDisplayName = $genresCatalog[$normalizedKey]['name'];
            }
        }

        // 3. Authors: tac_gia_1 required; tac_gia_2..4 optional; min 1, max 4; no duplicates
        $authorSlots = ['tac_gia_1', 'tac_gia_2', 'tac_gia_3', 'tac_gia_4'];
        $authorIds = [];
        $authorNames = [];
        $authorKeysSeen = [];

        foreach ($authorSlots as $slotIdx => $slotName) {
            $authorRaw = $this->normalizeString($row[$slotName] ?? '');
            if ($authorRaw === '') {
                if ($slotIdx === 0) {
                    $rowErrors[] = ['column' => $slotName, 'message' => "Dòng {$lineNumber}: 'tac_gia_1' bắt buộc phải có ít nhất 1 tác giả."];
                }

                continue;
            }

            $normalizedKey = mb_strtolower($authorRaw);
            if (! isset($authorsCatalog[$normalizedKey])) {
                $rowErrors[] = ['column' => $slotName, 'message' => "Dòng {$lineNumber}: Tác giả '{$authorRaw}' không tồn tại trong hệ thống."];
            } elseif ($authorsCatalog[$normalizedKey]['ambiguous']) {
                $rowErrors[] = ['column' => $slotName, 'message' => "Dòng {$lineNumber}: Tác giả '{$authorRaw}' khớp với nhiều tác giả trùng tên trong hệ thống."];
            } else {
                $matchedId = (int) $authorsCatalog[$normalizedKey]['id'];
                if (in_array($matchedId, $authorIds, true)) {
                    $rowErrors[] = ['column' => $slotName, 'message' => "Dòng {$lineNumber}: Tác giả '{$authorRaw}' bị lặp lại trong cùng một cuốn sách."];
                } else {
                    $authorIds[] = $matchedId;
                    $authorNames[] = $authorsCatalog[$normalizedKey]['name'];
                    $authorKeysSeen[] = $matchedId;
                }
            }
        }

        if (count($authorIds) === 0 && ! empty($rowErrors)) {
            // Already reported
        } elseif (count($authorIds) > 4) {
            $rowErrors[] = ['column' => 'tac_gia', 'message' => "Dòng {$lineNumber}: Mỗi sách chỉ được tối đa 4 tác giả."];
        }

        // 4. nam_xuat_ban: optional, integer between 1000 and current year
        $namXuatBan = null;
        $namXuatBanRaw = trim((string) ($row['nam_xuat_ban'] ?? ''));
        if ($namXuatBanRaw !== '') {
            if (! ctype_digit($namXuatBanRaw) || (int) $namXuatBanRaw < 1000 || (int) $namXuatBanRaw > (int) date('Y')) {
                $rowErrors[] = ['column' => 'nam_xuat_ban', 'message' => "Dòng {$lineNumber}: 'nam_xuat_ban' phải là số nguyên từ 1000 đến ".date('Y').'.'];
            } else {
                $namXuatBan = (int) $namXuatBanRaw;
            }
        }

        // 5. nha_xuat_ban: optional, max 150 chars
        $nhaXuatBan = $this->normalizeString($row['nha_xuat_ban'] ?? '');
        if ($nhaXuatBan !== '' && mb_strlen($nhaXuatBan) > 150) {
            $rowErrors[] = ['column' => 'nha_xuat_ban', 'message' => "Dòng {$lineNumber}: 'nha_xuat_ban' vượt quá 150 ký tự."];
        }
        $nhaXuatBan = $nhaXuatBan !== '' ? $nhaXuatBan : null;

        // 6. so_luong: required, integer 0..10000
        $soLuong = 0;
        $soLuongRaw = trim((string) ($row['so_luong'] ?? ''));
        if ($soLuongRaw === '') {
            $rowErrors[] = ['column' => 'so_luong', 'message' => "Dòng {$lineNumber}: 'so_luong' không được để trống."];
        } elseif (! ctype_digit($soLuongRaw) || (int) $soLuongRaw < 0 || (int) $soLuongRaw > 10000) {
            $rowErrors[] = ['column' => 'so_luong', 'message' => "Dòng {$lineNumber}: 'so_luong' phải là số nguyên từ 0 đến 10.000."];
        } else {
            $soLuong = (int) $soLuongRaw;
        }

        // 7. mo_ta: optional, max 5000 chars
        $moTa = trim((string) ($row['mo_ta'] ?? ''));
        if ($moTa !== '' && mb_strlen($moTa) > 5000) {
            $rowErrors[] = ['column' => 'mo_ta', 'message' => "Dòng {$lineNumber}: 'mo_ta' vượt quá 5.000 ký tự."];
        }
        $moTa = $moTa !== '' ? $moTa : null;

        // 8. Duplicate detection:
        // Key combination: ten_sach + author IDs set + nam_xuat_ban + nha_xuat_ban
        if ($tenSach !== '' && ! empty($authorIds)) {
            $sortedAuthorIds = $authorIds;
            sort($sortedAuthorIds);
            $dupKey = mb_strtolower($tenSach).'|'.implode(',', $sortedAuthorIds).'|'.(string) $namXuatBan.'|'.mb_strtolower((string) $nhaXuatBan);

            // Within file check
            if (isset($fileSeenKeys[$dupKey])) {
                $prevLine = $fileSeenKeys[$dupKey];
                $rowErrors[] = [
                    'column' => 'ten_sach',
                    'message' => "Dòng {$lineNumber}: Trùng lặp với sách ở dòng {$prevLine} trong cùng file CSV (trùng tên sách, tập tác giả, năm và NXB).",
                ];
            } else {
                $fileSeenKeys[$dupKey] = $lineNumber;
            }

            // Against DB books
            $matchedDbBook = $existingBooks->first(function ($book) use ($tenSach, $sortedAuthorIds, $namXuatBan, $nhaXuatBan): bool {
                if (mb_strtolower($book->ten_sach) !== mb_strtolower($tenSach)) {
                    return false;
                }
                if ((int) $book->nam_xuat_ban !== (int) $namXuatBan) {
                    return false;
                }
                if (mb_strtolower(trim((string) $book->nha_xuat_ban)) !== mb_strtolower(trim((string) $nhaXuatBan))) {
                    return false;
                }
                $dbAuthors = $book->tacGias->pluck('id')->map('intval')->sort()->values()->all();

                return $dbAuthors === $sortedAuthorIds;
            });

            if ($matchedDbBook) {
                $rowErrors[] = [
                    'column' => 'ten_sach',
                    'message' => "Dòng {$lineNumber}: Sách này đã tồn tại trong thư viện (Mã #{$matchedDbBook->id}: '{$matchedDbBook->ten_sach}'). Hệ thống không cho phép nhập trùng.",
                ];
            }
        }

        return [
            'row_index' => $lineNumber,
            'ten_sach' => $tenSach,
            'the_loai_name' => $theLoaiDisplayName,
            'the_loai_id' => $theLoaiId,
            'authors_names' => $authorNames,
            'author_ids' => $authorIds,
            'nam_xuat_ban' => $namXuatBan,
            'nha_xuat_ban' => $nhaXuatBan,
            'so_luong' => $soLuong,
            'mo_ta' => $moTa,
            'is_valid' => empty($rowErrors),
            'errors' => $rowErrors,
        ];
    }

    /**
     * Build normalized genre catalog.
     *
     * @return array<string, array{id: int, name: string, ambiguous: bool}>
     */
    protected function buildGenreCatalog(): array
    {
        $genres = TheLoai::query()->select(['id', 'ten_the_loai'])->get();
        $catalog = [];

        foreach ($genres as $genre) {
            $norm = mb_strtolower($this->normalizeString($genre->ten_the_loai));
            if (isset($catalog[$norm])) {
                $catalog[$norm]['ambiguous'] = true;
            } else {
                $catalog[$norm] = [
                    'id' => (int) $genre->id,
                    'name' => (string) $genre->ten_the_loai,
                    'ambiguous' => false,
                ];
            }
        }

        return $catalog;
    }

    /**
     * Build normalized author catalog.
     *
     * @return array<string, array{id: int, name: string, ambiguous: bool}>
     */
    protected function buildAuthorCatalog(): array
    {
        $authors = TacGia::query()->select(['id', 'ten_tac_gia'])->get();
        $catalog = [];

        foreach ($authors as $author) {
            $norm = mb_strtolower($this->normalizeString($author->ten_tac_gia));
            if (isset($catalog[$norm])) {
                $catalog[$norm]['ambiguous'] = true;
            } else {
                $catalog[$norm] = [
                    'id' => (int) $author->id,
                    'name' => (string) $author->ten_tac_gia,
                    'ambiguous' => false,
                ];
            }
        }

        return $catalog;
    }

    /**
     * Normalize string, trim whitespace, BOM, and normalize Unicode NFC.
     */
    protected function normalizeString(?string $str): string
    {
        if ($str === null) {
            return '';
        }

        $str = str_replace(["\xEF\xBB\xBF", "\r"], '', $str);
        $str = trim($str);

        if (class_exists(Normalizer::class)) {
            $str = Normalizer::normalize($str, Normalizer::FORM_C) ?: $str;
        }

        return preg_replace('/\s+/u', ' ', $str) ?? $str;
    }

    /**
     * Check if a row from fgetcsv is completely blank.
     *
     * @param  array<mixed>|null  $data
     */
    protected function isEmptyRow(?array $data): bool
    {
        if (! $data) {
            return true;
        }
        foreach ($data as $val) {
            if (trim((string) $val) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * Sanitize string for spreadsheet formula injection.
     */
    public static function sanitizeForSpreadsheet(string $value): string
    {
        if (in_array(substr($value, 0, 1), ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
