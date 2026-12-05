<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of readers with reliability credit status.
     */
    public function index(Request $request): View
    {

        $keyword = trim((string) $request->input('keyword'));
        if ($keyword !== '' && class_exists(\Normalizer::class)) {
            $keyword = \Normalizer::normalize($keyword, \Normalizer::FORM_C) ?: $keyword;
        }
        $mucDo = (string) $request->input('muc_do');

        $query = User::query()
            ->where('role', 'user')
            ->withCount([
                'phieuMuons as dang_muon_count' => fn ($q) => $q->dangGiu(),
                'phieuMuons as qua_han_count' => fn ($q) => $q->dangGiu()->whereDate('ngay_tra_du_kien', '<', today()),
                'phieuPhats as phat_chua_nop_count' => fn ($q) => $q->chuaNop(),
            ])
            ->withSum([
                'phieuPhats as tien_phat_no' => fn ($q) => $q->chuaNop(),
            ], 'tong_tien_phat');

        $allUsers = $query->latest('id')->get();

        if ($keyword !== '') {
            $allUsers = $allUsers
                ->filter(fn (User $u): bool => $this->matchesKeyword($u, $keyword))
                ->values();
        }

        // Calculate statistics across all readers
        $stats = [
            'tong_so' => $allUsers->count(),
            'uy_tin' => 0,
            'binh_thuong' => 0,
            'canh_bao' => 0,
            'vi_pham' => 0,
            'cam_muon' => 0,
        ];

        foreach ($allUsers as $u) {
            $eval = $u->danhGiaLyLich();
            $level = $eval['muc_do'];
            if (isset($stats[$level])) {
                $stats[$level]++;
            }
        }

        // Filter collection if muc_do filter is selected
        if (in_array($mucDo, ['uy_tin', 'binh_thuong', 'canh_bao', 'vi_pham', 'cam_muon'], true)) {
            $filteredUsers = $allUsers->filter(fn ($u) => $u->danhGiaLyLich()['muc_do'] === $mucDo);
        } else {
            $filteredUsers = $allUsers;
        }

        // Manual pagination on the collection to preserve computed credit status
        $perPage = 12;
        $currentPage = (int) $request->input('page', 1);
        $pagedData = $filteredUsers->slice(($currentPage - 1) * $perPage, $perPage)->all();
        $users = new LengthAwarePaginator(
            $pagedData,
            $filteredUsers->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.users.index', compact('users', 'keyword', 'mucDo', 'stats'));
    }

    /**
     * Display reader profile and background check details.
     */
    public function show(User $user): View
    {
        abort_unless($user->isUser(), 404);

        $user->load([
            'phieuMuons' => fn ($q) => $q->with('sach')->latest('id'),
            'phieuPhats' => fn ($q) => $q->with(['phieuMuon.sach', 'nguoiThu'])->latest('id'),
        ]);

        $lyLich = $user->danhGiaLyLich();

        return view('admin.users.show', compact('user', 'lyLich'));
    }

    /**
     * Update librarian note and borrowing permission for reader.
     */
    public function updateNote(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->isUser(), 404);

        $request->validate([
            'ghi_chu_thu_thu' => ['nullable', 'string', 'max:1000'],
            'khoa_muon_sach' => ['nullable', 'boolean'],
            'ly_do_khoa' => ['nullable', 'string', 'max:255'],
        ]);

        $user->update([
            'ghi_chu_thu_thu' => $request->input('ghi_chu_thu_thu'),
            'khoa_muon_sach' => $request->boolean('khoa_muon_sach'),
            'ly_do_khoa' => $request->boolean('khoa_muon_sach') ? $request->input('ly_do_khoa') : null,
        ]);

        $statusMsg = $user->khoa_muon_sach
            ? "Đã cập nhật ghi chú và KHÓA quyền mượn sách của độc giả {$user->name}."
            : "Đã cập nhật ghi chú hồ sơ độc giả {$user->name} thành công.";

        return back()->with('success', $statusMsg);
    }

    private function matchesKeyword(User $user, string $keyword): bool
    {
        $keywordNfc = $this->normalizeForSearch($keyword);
        $keywordAscii = $this->stripVietnameseAccents($keyword);
        $allowAccentless = $keywordNfc === $keywordAscii
            || str_replace('đ', 'd', $keywordNfc) === $keywordAscii;

        $fields = [
            (string) $user->name,
            (string) $user->email,
            (string) $user->so_dien_thoai,
            (string) $user->dia_chi,
        ];

        $normalizedFields = array_map(fn (string $v): string => $this->normalizeForSearch($v), $fields);
        $asciiFields = array_map(fn (string $v): string => $this->stripVietnameseAccents($v), $fields);

        foreach ($normalizedFields as $index => $fieldNfc) {
            if (str_contains($fieldNfc, $keywordNfc)) {
                return true;
            }

            if ($allowAccentless && str_contains($asciiFields[$index], $keywordAscii)) {
                return true;
            }
        }

        $words = array_values(array_filter(preg_split('/\s+/u', $keywordNfc) ?: []));
        if (count($words) <= 1) {
            return false;
        }

        $combinedNfc = implode(' ', $normalizedFields);
        $combinedAscii = implode(' ', $asciiFields);

        foreach ($words as $word) {
            $wordAscii = $this->stripVietnameseAccents($word);
            $wordAccentless = $word === $wordAscii
                || str_replace('đ', 'd', $word) === $wordAscii;

            if (str_contains($combinedNfc, $word)) {
                continue;
            }

            if ($wordAccentless && str_contains($combinedAscii, $wordAscii)) {
                continue;
            }

            return false;
        }

        return true;
    }

    private function normalizeForSearch(string $value): string
    {
        $normalized = class_exists(\Normalizer::class)
            ? (\Normalizer::normalize($value, \Normalizer::FORM_C) ?: $value)
            : $value;

        return mb_strtolower(trim($normalized), 'UTF-8');
    }

    private function stripVietnameseAccents(string $value): string
    {
        $decomposed = class_exists(\Normalizer::class)
            ? (\Normalizer::normalize($value, \Normalizer::FORM_D) ?: $value)
            : $value;

        $stripped = preg_replace('/\p{Mn}+/u', '', $decomposed) ?? $decomposed;
        $stripped = str_replace(['đ', 'Đ'], ['d', 'd'], $stripped);

        return mb_strtolower(trim($stripped), 'UTF-8');
    }
}
