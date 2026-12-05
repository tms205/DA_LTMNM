<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DanhGia;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DanhGiaController extends Controller
{
    /**
     * Display a listing of book reviews for moderation.
     */
    public function index(Request $request): View
    {
        $keyword = trim((string) $request->input('keyword'));
        if ($keyword !== '' && class_exists(\Normalizer::class)) {
            $keyword = \Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword;
        }
        $soSao = (string) $request->input('so_sao');

        $query = DanhGia::query()
            ->with(['user', 'sach']);

        if ($keyword !== '') {
            $nfc = class_exists(\Normalizer::class)
                ? (\Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword)
                : $keyword;
            $nfd = class_exists(\Normalizer::class)
                ? (\Normalizer::normalize($keyword, \Normalizer::FORM_D) ?: $keyword)
                : $keyword;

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
                            ->orWhere('email', 'like', "%{$variant}%");
                    })->orWhereHas('sach', function ($sq) use ($variant): void {
                        $sq->where('ten_sach', 'like', "%{$variant}%");
                    })->orWhere('noi_dung', 'like', "%{$variant}%");
                }
            });
        }

        if (in_array($soSao, ['1', '2', '3', '4', '5'], true)) {
            $query->where('so_sao', (int) $soSao);
        }

        $danhGias = $query->latest('id')
            ->paginate(12)
            ->withQueryString();

        $aggregate = DanhGia::query()
            ->selectRaw('COUNT(*) as total_count, AVG(so_sao) as avg_rating, SUM(CASE WHEN so_sao = 5 THEN 1 ELSE 0 END) as five_star_count, SUM(CASE WHEN so_sao <= 2 THEN 1 ELSE 0 END) as low_star_count')
            ->first();

        $total = (int) ($aggregate?->total_count ?? 0);
        $avg = $total > 0 ? round((float) ($aggregate?->avg_rating ?? 0), 1) : 0.0;

        /** @var array{tong_so: int, diem_trung_binh: float, diem_trung_binh_formatted: string, nam_sao: int, thap_sao: int} $stats */
        $stats = [
            'tong_so' => $total,
            'diem_trung_binh' => $avg,
            'diem_trung_binh_formatted' => number_format($avg, 1),
            'nam_sao' => (int) ($aggregate?->five_star_count ?? 0),
            'thap_sao' => (int) ($aggregate?->low_star_count ?? 0),
        ];

        return view('admin.danh-gias.index', compact('danhGias', 'keyword', 'soSao', 'stats'));
    }

    /**
     * Remove the specified review.
     */
    public function destroy(DanhGia $danhGia): RedirectResponse
    {
        $danhGia->delete();

        return redirect()->route('admin.danh-gias.index')
            ->with('success', 'Đã xóa đánh giá thành công.');
    }
}
