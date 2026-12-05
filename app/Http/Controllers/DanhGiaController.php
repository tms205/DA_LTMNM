<?php

namespace App\Http\Controllers;

use App\Http\Requests\DanhGiaRequest;
use App\Models\DanhGia;
use App\Models\Sach;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DanhGiaController extends Controller
{
    public function store(DanhGiaRequest $request, Sach $sach): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        $existing = DanhGia::query()
            ->where('user_id', $user->id)
            ->where('sach_id', $sach->id)
            ->first();

        $isUpdate = $existing !== null;

        $danhGia = DanhGia::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'sach_id' => $sach->id,
            ],
            [
                'so_sao' => (int) $validated['so_sao'],
                'noi_dung' => trim((string) $validated['noi_dung']),
            ],
        );

        $danhGia->load('user');
        $stats = $this->ratingStats($sach->id);
        $message = $isUpdate ? 'Đã cập nhật đánh giá của bạn.' : 'Cảm ơn bạn đã gửi đánh giá!';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'danh_gia_id' => $danhGia->id,
                'is_update' => $isUpdate,
                'html' => view('catalog.partials.review-item', ['danhGia' => $danhGia])->render(),
                'stats' => $stats,
            ], $isUpdate ? 200 : 201);
        }

        return back()->with('success', $message);
    }

    public function destroy(Request $request, DanhGia $danhGia): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->isAdmin() || $danhGia->user_id === $user->id), 403);

        $sachId = $danhGia->sach_id;
        $deletedId = $danhGia->id;
        $danhGia->delete();

        $stats = $this->ratingStats($sachId);
        $message = 'Đã xóa đánh giá thành công.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'deleted_id' => $deletedId,
                'stats' => $stats,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * @return array{count: int, average: float, average_formatted: string}
     */
    protected function ratingStats(int $sachId): array
    {
        $aggregate = DanhGia::query()
            ->where('sach_id', $sachId)
            ->selectRaw('COUNT(*) as total_count, AVG(so_sao) as avg_rating')
            ->first();

        $count = (int) ($aggregate?->total_count ?? 0);
        $average = $count > 0 ? round((float) ($aggregate?->avg_rating ?? 0), 1) : 0.0;

        return [
            'count' => $count,
            'average' => $average,
            'average_formatted' => number_format($average, 1),
        ];
    }
}
