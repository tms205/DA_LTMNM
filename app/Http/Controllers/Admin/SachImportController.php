<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BookCsvImportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class SachImportController extends Controller
{
    public const ALLOWED_SAMPLES = [
        'sach_mau_co_ban.csv' => 'Mẫu cơ bản (1 tác giả)',
        'sach_mau_nhieu_tac_gia.csv' => 'Mẫu nâng cao (2 - 4 tác giả)',
        'sach_mau_tong_hop.csv' => 'Mẫu tổng hợp (đa thể loại, dấu phẩy, xuống dòng)',
    ];

    public function __construct(
        protected BookCsvImportService $importService
    ) {}

    /**
     * Display the CSV import form.
     */
    public function showImportForm(): View
    {
        return view('admin.saches.import', [
            'samples' => self::ALLOWED_SAMPLES,
        ]);
    }

    /**
     * Download a sample CSV template file.
     */
    public function downloadSample(string $filename): BinaryFileResponse|RedirectResponse
    {
        if (! array_key_exists($filename, self::ALLOWED_SAMPLES)) {
            abort(404, 'File mẫu không tồn tại.');
        }

        $path = storage_path("app/samples/{$filename}");
        if (! file_exists($path)) {
            abort(404, 'Không tìm thấy file mẫu trên máy chủ.');
        }

        return response()->download($path, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Upload and preview CSV file contents.
     */
    public function preview(Request $request): View|RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'max:5120'],
        ], [
            'csv_file.required' => 'Vui lòng chọn một file CSV để tải lên.',
            'csv_file.max' => 'Dung lượng file tối đa là 5 MB.',
        ]);

        $file = $request->file('csv_file');
        $ext = strtolower((string) $file?->getClientOriginalExtension());
        if ($ext !== 'csv') {
            return back()->withInput()->with('error', 'Chỉ chấp nhận file có định dạng .csv.');
        }

        try {
            $staged = $this->importService->stageUploadedFile($file, $request->user()->id);
            $analysis = $this->importService->parseAndValidate($staged['absolute_path']);

            // Store import token in session with 30-minute validity
            $request->session()->put('csv_import_staging', [
                'token' => $staged['token'],
                'filename' => $staged['original_name'],
                'created_at' => now()->timestamp,
            ]);

            return view('admin.saches.preview', [
                'analysis' => $analysis,
                'staged' => $staged,
                'token' => $staged['token'],
            ]);
        } catch (Throwable $e) {
            return back()->withInput()->with('error', 'Lỗi khi xử lý file CSV: '.$e->getMessage());
        }
    }

    /**
     * Confirm and execute the batch import.
     */
    public function execute(Request $request): RedirectResponse
    {
        $token = $request->string('import_token')->trim()->toString();
        $staging = $request->session()->get('csv_import_staging');

        if (! $staging || $staging['token'] !== $token) {
            return redirect()->route('admin.saches.import')
                ->with('error', 'Phiên import đã hết hạn hoặc không hợp lệ. Vui lòng tải lại file CSV.');
        }

        // 30 minute TTL check
        if (now()->timestamp - (int) ($staging['created_at'] ?? 0) > 1800) {
            $this->importService->deleteStagedFile($token, $request->user()->id);
            $request->session()->forget('csv_import_staging');

            return redirect()->route('admin.saches.import')
                ->with('error', 'Phiên import đã hết hạn (quá 30 phút). Vui lòng thử lại.');
        }

        $filePath = $this->importService->getStagedFilePath($token, $request->user()->id);
        if (! $filePath) {
            $request->session()->forget('csv_import_staging');

            return redirect()->route('admin.saches.import')
                ->with('error', 'Không tìm thấy dữ liệu tạm thời trên máy chủ. Vui lòng tải lại file.');
        }

        try {
            $result = $this->importService->executeImport($filePath);

            // Clean up staged file and session token
            $this->importService->deleteStagedFile($token, $request->user()->id);
            $request->session()->forget('csv_import_staging');

            return redirect()->route('admin.saches.index')
                ->with('success', "Nhập sách thành công! Đã thêm {$result['imported_count']} đầu sách mới vào danh mục thư viện.");
        } catch (Throwable $e) {
            return back()->with('error', 'Lỗi trong quá trình nhập sách: '.$e->getMessage());
        }
    }

    /**
     * Cancel an import and delete the staged file.
     */
    public function cancel(Request $request): RedirectResponse
    {
        $token = $request->string('import_token')->trim()->toString();
        if ($token !== '') {
            $this->importService->deleteStagedFile($token, $request->user()->id);
        }
        $request->session()->forget('csv_import_staging');

        return redirect()->route('admin.saches.index')
            ->with('info', 'Đã hủy phiên nhập sách CSV.');
    }
}
