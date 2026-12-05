<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PhieuPhat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PhieuPhatController extends Controller
{
    /**
     * Display a listing of penalty tickets.
     */
    public function index(Request $request): View
    {
        // Auto sync overdue active loans that need a penalty ticket

        $keyword = trim((string) $request->input('keyword'));
        if ($keyword !== '' && class_exists(\Normalizer::class)) {
            $keyword = \Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword;
        }
        $trangThai = (string) $request->input('trang_thai');

        $query = PhieuPhat::query()
            ->with(['user', 'phieuMuon.sach', 'nguoiThu']);

        if ($keyword !== '') {
            $nfc = class_exists(\Normalizer::class) ? (\Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword) : $keyword;
            $nfd = class_exists(\Normalizer::class) ? (\Normalizer::normalize($keyword, \Normalizer::FORM_D) ?: $keyword) : $keyword;

            $baseTerms = array_unique(array_filter([$keyword, $nfc, $nfd]));
            $variants = [];
            foreach ($baseTerms as $term) {
                $variants[] = $term;
                $variants[] = str_replace(['đ', 'Đ'], ['d', 'D'], $term);
                $variants[] = str_replace(['d', 'D'], ['đ', 'Đ'], $term);
            }
            $variants = array_values(array_unique(array_filter($variants)));

            $query->where(function ($q) use ($variants): void {
                foreach ($variants as $variant) {
                    $q->orWhereHas('user', function ($uq) use ($variant): void {
                        $uq->where('name', 'like', "%{$variant}%")
                            ->orWhere('email', 'like', "%{$variant}%")
                            ->orWhere('so_dien_thoai', 'like', "%{$variant}%");
                    })->orWhereHas('phieuMuon.sach', function ($sq) use ($variant): void {
                        $sq->where('ten_sach', 'like', "%{$variant}%");
                    })->orWhere('ly_do', 'like', "%{$variant}%");
                }
            });
        }

        if (in_array($trangThai, [PhieuPhat::TRANG_THAI_CHUA_NOP, PhieuPhat::TRANG_THAI_DA_NOP], true)) {
            $query->where('trang_thai', $trangThai);
        }

        $phieuPhats = $query->latest('id')
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'tong_so' => PhieuPhat::query()->count(),
            'chua_nop_so' => PhieuPhat::query()->chuaNop()->count(),
            'chua_nop_tien' => (int) PhieuPhat::query()->chuaNop()->sum('tong_tien_phat'),
            'da_nop_tien' => (int) PhieuPhat::query()->daNop()->sum('tong_tien_phat'),
        ];

        return view('admin.phieu-phats.index', compact('phieuPhats', 'keyword', 'trangThai', 'stats'));
    }

    /**
     * Display the specified penalty ticket.
     */
    public function show(PhieuPhat $phieuPhat): View
    {
        $phieuPhat->load(['user', 'phieuMuon.sach', 'nguoiThu']);

        return view('admin.phieu-phats.show', compact('phieuPhat'));
    }

    /**
     * Confirm fine payment.
     */
    public function xacNhanNopPhat(Request $request, PhieuPhat $phieuPhat): RedirectResponse
    {
        if ($phieuPhat->isDaNop()) {
            return back()->with('info', 'Phiếu phạt này đã được xác nhận nộp tiền trước đó.');
        }

        $request->validate([
            'ghi_chu' => ['nullable', 'string', 'max:500'],
        ]);

        $phieuPhat->xacNhanNop(
            nguoiThu: $request->user(),
            ghiChu: $request->input('ghi_chu')
        );

        $soTienFmt = number_format($phieuPhat->tong_tien_phat, 0, ',', '.').' VNĐ';

        return back()->with('success', "Đã xác nhận thu nộp phạt {$soTienFmt} từ độc giả {$phieuPhat->user->name} thành công.");
    }

    /**
     * Remove the specified penalty ticket.
     */
    public function destroy(PhieuPhat $phieuPhat): RedirectResponse
    {
        $phieuPhat->delete();

        return redirect()->route('admin.phieu-phats.index')
            ->with('success', 'Đã xóa phiếu phạt thành công.');
    }
}
