<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\PhieuMuon;
use App\Services\LoanWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PhieuMuonController extends Controller
{
    public function index(Request $request): View
    {
        $keyword = $request->string('q')->trim()->toString();
        if (class_exists(\Normalizer::class)) {
            $keyword = \Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword;
        }
        $trangThai = $request->string('trang_thai')->toString();

        $phieuMuons = PhieuMuon::query()
            ->cuaNguoiDung($request->user())
            ->with(['sach.theLoai', 'phieuPhat'])
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $cleanId = ltrim($keyword, '#');
                $isNumeric = ctype_digit($cleanId);

                $nfc = class_exists(\Normalizer::class) ? (\Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword) : $keyword;
                $nfd = class_exists(\Normalizer::class) ? (\Normalizer::normalize($keyword, \Normalizer::FORM_D) ?: $keyword) : $keyword;

                $baseTerms = array_unique(array_filter([$keyword, $nfc, $nfd]));
                $variants = [];
                foreach ($baseTerms as $bt) {
                    $variants[] = $bt;
                    $variants[] = str_replace(['đ', 'Đ'], ['d', 'D'], $bt);
                    $variants[] = str_replace(['d', 'D'], ['đ', 'Đ'], $bt);
                }
                $variants = array_values(array_unique(array_filter($variants)));

                $query->where(function ($query) use ($variants, $isNumeric, $cleanId): void {
                    if ($isNumeric) {
                        $query->orWhere('id', (int) $cleanId);
                    }

                    foreach ($variants as $variant) {
                        $query->orWhereHas('sach', function ($query) use ($variant): void {
                            $query->where('ten_sach', 'like', "%{$variant}%")
                                ->orWhereHas('tacGias', fn ($q) => $q->where('ten_tac_gia', 'like', "%{$variant}%"));
                        });
                    }
                });
            })
            ->locTrangThai($trangThai)
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('user.phieu-muons.index', compact('phieuMuons', 'keyword', 'trangThai'));
    }

    public function store(Request $request, LoanWorkflow $workflow): RedirectResponse
    {
        $data = $request->validate([
            'book_ids' => ['required', 'array', 'list', 'min:1', 'max:10'],
            'book_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ], [
            'book_ids.required' => 'Hãy chọn ít nhất một cuốn sách.',
            'book_ids.max' => 'Chỉ có thể đăng ký tối đa 10 đầu sách mỗi lần.',
            'book_ids.*.distinct' => 'Mỗi đầu sách chỉ được chọn một lần.',
        ]);

        $workflow->requestLoans($request->user(), array_map('intval', $data['book_ids']));

        return redirect()->route('user.phieu-muons.index', ['trang_thai' => PhieuMuon::ChoDuyet])
            ->with('success', 'Đã gửi yêu cầu mượn. Bạn sẽ nhận thông báo khi thủ thư xử lý.');
    }

    public function show(Request $request, PhieuMuon $phieuMuon): View
    {
        abort_unless($phieuMuon->user_id === $request->user()->id, 404);

        $phieuMuon->load(['sach.theLoai', 'sach.tacGias', 'phieuPhat.nguoiThu']);

        return view('user.phieu-muons.show', compact('phieuMuon'));
    }

    public function requestReturn(Request $request, PhieuMuon $phieuMuon, LoanWorkflow $workflow): RedirectResponse
    {
        $workflow->requestReturn($request->user(), $phieuMuon);

        return back()->with('success', 'Đã gửi yêu cầu trả. Vui lòng mang sách đến quầy để thủ thư xác nhận.');
    }
}
