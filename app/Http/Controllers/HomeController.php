<?php

namespace App\Http\Controllers;

use App\Models\PhieuMuon;
use App\Models\PhieuPhat;
use App\Models\Sach;
use App\Models\TacGia;
use App\Models\TheLoai;
use App\Models\User;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Show the application dashboard.
     *
     * @return Renderable
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            $statusCounts = PhieuMuon::query()
                ->selectRaw('trang_thai, count(*) as count')
                ->groupBy('trang_thai')
                ->pluck('count', 'trang_thai')
                ->all();

            $thongKe = [
                'sach' => Sach::query()->count(),
                'tac_gia' => TacGia::query()->count(),
                'the_loai' => TheLoai::query()->count(),
                'doc_gia' => User::query()->where('role', 'user')->count(),
                'dang_muon' => (int) ($statusCounts[PhieuMuon::DangMuon] ?? 0),
                'dang_luu_hanh' => PhieuMuon::query()->dangGiu()->count(),
                'cho_duyet' => (int) ($statusCounts[PhieuMuon::ChoDuyet] ?? 0),
                'cho_xac_nhan_tra' => (int) ($statusCounts[PhieuMuon::ChoXacNhanTra] ?? 0),
                'da_tra' => (int) ($statusCounts[PhieuMuon::DaTra] ?? 0),
                'tu_choi' => (int) ($statusCounts[PhieuMuon::TuChoi] ?? 0),
                'qua_han' => PhieuMuon::query()
                    ->dangGiu()
                    ->whereDate('ngay_tra_du_kien', '<', today())
                    ->count(),
                'phieu_phat' => PhieuPhat::query()->count(),
                'tien_phat_chua_thu' => (int) PhieuPhat::query()->chuaNop()->sum('tong_tien_phat'),
                'tien_phat_da_thu' => (int) PhieuPhat::query()->daNop()->sum('tong_tien_phat'),
            ];

            $phieuMuons = PhieuMuon::query()
                ->with(['user', 'sach.theLoai'])
                ->latest('id')
                ->limit(6)
                ->get();

            $overdueLoans = PhieuMuon::query()
                ->with(['user', 'sach.theLoai'])
                ->dangGiu()
                ->whereDate('ngay_tra_du_kien', '<', today())
                ->orderBy('ngay_tra_du_kien', 'asc')
                ->limit(4)
                ->get();

            $donutCounts = [
                ['status' => 'cho_duyet', 'label' => 'Chờ duyệt', 'color' => '#f59e0b', 'count' => (int) ($statusCounts[PhieuMuon::ChoDuyet] ?? 0)],
                ['status' => 'dang_muon', 'label' => 'Đang mượn', 'color' => '#3b82f6', 'count' => (int) ($statusCounts[PhieuMuon::DangMuon] ?? 0) + (int) ($statusCounts[PhieuMuon::QuaHan] ?? 0)],
                ['status' => 'cho_xac_nhan_tra', 'label' => 'Chờ trả', 'color' => '#a855f7', 'count' => (int) ($statusCounts[PhieuMuon::ChoXacNhanTra] ?? 0)],
                ['status' => 'da_tra', 'label' => 'Đã trả', 'color' => '#10b981', 'count' => (int) ($statusCounts[PhieuMuon::DaTra] ?? 0)],
                ['status' => 'tu_choi', 'label' => 'Từ chối', 'color' => '#ef4444', 'count' => (int) ($statusCounts[PhieuMuon::TuChoi] ?? 0)],
            ];
            $totalDonut = array_sum(array_column($donutCounts, 'count'));

            return view('home', compact('thongKe', 'phieuMuons', 'overdueLoans', 'donutCounts', 'totalDonut'));
        }

        $thongKe = [
            'tong' => $user->phieuMuons()->count(),
            'dang_muon' => $user->phieuMuons()->dangGiu()->count(),
            'cho_duyet' => $user->phieuMuons()->where('trang_thai', PhieuMuon::ChoDuyet)->count(),
            'cho_xac_nhan_tra' => $user->phieuMuons()->where('trang_thai', PhieuMuon::ChoXacNhanTra)->count(),
            'da_tra' => $user->phieuMuons()->where('trang_thai', 'da_tra')->count(),
            'qua_han' => $user->phieuMuons()
                ->dangGiu()
                ->whereDate('ngay_tra_du_kien', '<', today())
                ->count(),
            'tien_phat_chua_nop' => (int) $user->phieuPhats()->chuaNop()->sum('tong_tien_phat'),
        ];

        $phieuMuons = $user->phieuMuons()
            ->with('sach.theLoai')
            ->latest('id')
            ->limit(6)
            ->get();

        $userActiveLoans = $user->phieuMuons()
            ->with(['sach.theLoai', 'sach.tacGias'])
            ->whereIn('trang_thai', PhieuMuon::HoldingStatuses)
            ->orderBy('ngay_tra_du_kien', 'asc')
            ->limit(6)
            ->get();

        $userActiveCount = $user->phieuMuons()->dangGiu()->count();

        $newBooks = Sach::query()
            ->with(['theLoai', 'tacGias'])
            ->latest('id')
            ->limit(8)
            ->get();

        return view('home', compact('thongKe', 'phieuMuons', 'userActiveLoans', 'userActiveCount', 'newBooks'));
    }
}
