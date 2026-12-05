<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class ExternalBookLookupService
{
    private const SEARCH_ENDPOINT = 'https://openlibrary.org/search.json';

    /**
     * Search Open Library API by book title or ISBN.
     *
     * @return array{
     *     ok: bool,
     *     items: list<array{
     *         ten_sach: string,
     *         tac_gia: string,
     *         nam_xuat_ban: ?int,
     *         nha_xuat_ban: ?string,
     *         isbn: ?string,
     *         mo_ta: string,
     *         cover_url: ?string
     *     }>,
     *     message: ?string
     * }
     */
    public function search(string $query, int $limit = 5): array
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return [
                'ok' => true,
                'items' => [],
                'message' => null,
            ];
        }

        $normalizedIsbn = $this->extractNormalizedIsbn($trimmed);
        $params = [
            'limit' => max(1, min($limit, 10)),
            'fields' => 'key,title,author_name,first_publish_year,publisher,isbn,cover_i,first_sentence,subject',
        ];
        if ($normalizedIsbn !== null) {
            $params['isbn'] = $normalizedIsbn;
        } else {
            $params['q'] = $trimmed;
        }

        try {
            $response = Http::timeout(8)
                ->acceptJson()
                ->withHeaders([
                    'User-Agent' => 'HUIT-Library-App/1.0',
                ])
                ->get(self::SEARCH_ENDPOINT, $params);
        } catch (Throwable) {
            return [
                'ok' => false,
                'items' => [],
                'message' => 'Không thể kết nối Open Library API lúc này. Vui lòng thử lại sau hoặc nhập thông tin thủ công.',
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'items' => [],
                'message' => 'Không thể kết nối Open Library API lúc này. Vui lòng thử lại sau hoặc nhập thông tin thủ công.',
            ];
        }

        $docs = $response->json('docs');
        if (! is_array($docs)) {
            return [
                'ok' => true,
                'items' => [],
                'message' => null,
            ];
        }

        $items = [];
        $currentYear = (int) now()->year;

        foreach ($docs as $doc) {
            if (! is_array($doc)) {
                continue;
            }

            $title = mb_substr(trim((string) ($doc['title'] ?? '')), 0, 200);
            if ($title === '') {
                continue;
            }

            $authors = is_array($doc['author_name'] ?? null)
                ? array_slice(array_values(array_filter(array_map(
                    static fn (mixed $name): string => trim((string) $name),
                    $doc['author_name'],
                ))), 0, 4)
                : [];
            $tacGia = implode(', ', $authors);

            $rawYear = $doc['first_publish_year'] ?? null;
            $namXuatBan = is_numeric($rawYear) && (int) $rawYear >= 1000 && (int) $rawYear <= $currentYear
                ? (int) $rawYear
                : null;

            $nhaXuatBan = $this->firstNonEmptyString($doc['publisher'] ?? null, 150);
            $docIsbns = is_array($doc['isbn'] ?? null) ? $doc['isbn'] : [];
            $isbn = ($normalizedIsbn !== null && in_array($normalizedIsbn, $docIsbns, true))
                ? $normalizedIsbn
                : $this->firstNonEmptyString($doc['isbn'] ?? null, 32);

            $coverId = $doc['cover_i'] ?? null;
            $coverUrl = is_numeric($coverId) && (int) $coverId > 0
                ? 'https://covers.openlibrary.org/b/id/'.(int) $coverId.'-M.jpg'
                : null;

            $moTa = $this->buildDescription($doc, $tacGia, $isbn);

            $items[] = [
                'ten_sach' => $title,
                'tac_gia' => $tacGia,
                'nam_xuat_ban' => $namXuatBan,
                'nha_xuat_ban' => $nhaXuatBan,
                'isbn' => $isbn,
                'mo_ta' => $moTa,
                'cover_url' => $coverUrl,
            ];
        }

        return [
            'ok' => true,
            'items' => $items,
            'message' => null,
        ];
    }

    protected function firstNonEmptyString(mixed $value, int $maxLength): ?string
    {
        if (is_string($value)) {
            $trimmed = mb_substr(trim($value), 0, $maxLength);

            return $trimmed !== '' ? $trimmed : null;
        }

        if (! is_array($value)) {
            return null;
        }

        foreach ($value as $item) {
            if (is_string($item)) {
                $trimmed = mb_substr(trim($item), 0, $maxLength);
                if ($trimmed !== '') {
                    return $trimmed;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $doc
     */
    protected function buildDescription(array $doc, string $tacGia, ?string $isbn): string
    {
        $firstSentence = $this->firstNonEmptyString($doc['first_sentence'] ?? null, 600);
        if ($firstSentence !== null) {
            return $firstSentence;
        }

        $parts = [];

        if (is_array($doc['subject'] ?? null)) {
            $subjects = array_slice(array_values(array_filter(array_map(
                static fn (mixed $subject): string => trim((string) $subject),
                $doc['subject'],
            ))), 0, 5);

            if ($subjects !== []) {
                $parts[] = 'Chủ đề: '.implode(', ', $subjects).'.';
            }
        }

        if ($tacGia !== '') {
            $parts[] = 'Tác giả (Open Library): '.$tacGia.'.';
        }

        if ($isbn !== null) {
            $parts[] = 'ISBN: '.$isbn.'.';
        }

        return implode(' ', $parts);
    }

    protected function extractNormalizedIsbn(string $query): ?string
    {
        $cleaned = preg_replace('/[\s-]+/', '', $query) ?? '';
        if (preg_match('/^(?:97[89]\d{10}|\d{9}[\dX])$/i', $cleaned) === 1) {
            return strtoupper($cleaned);
        }

        return null;
    }
}
