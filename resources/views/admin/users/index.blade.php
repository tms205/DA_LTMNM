@extends('layouts.app')

@section('title', 'Hồ sơ độc giả')
@section('breadcrumb', 'Độc giả')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <h1 class="page-heading h3 mb-1 fw-bold text-dark">Hồ sơ độc giả</h1>
            <p class="text-secondary small mb-0">Theo dõi mức độ uy tín, tiền sử mượn trả và kiểm tra lý lịch trước khi cấp sách mượn.</p>
        </div>
        <a href="{{ route('admin.phieu-muons.create') }}" class="btn-clean-primary shadow-xs">
            Lập phiếu mượn sách
        </a>
    </div>

    <!-- Filter Pills (Quick Status Selectors) -->
    <div class="d-flex align-items-center gap-2 flex-wrap mb-3">
        <a href="{{ route('admin.users.index') }}" class="pill-filter-btn @if(!$mucDo) active @endif">
            <span>Tất cả</span> <span>{{ $stats['tong_so'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['muc_do' => 'uy_tin']) }}" class="pill-filter-btn @if($mucDo === 'uy_tin') active @endif">
            <span>Uy tín cao</span> <span>{{ $stats['uy_tin'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['muc_do' => 'binh_thuong']) }}" class="pill-filter-btn @if($mucDo === 'binh_thuong') active @endif">
            <span>Bình thường</span> <span>{{ $stats['binh_thuong'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['muc_do' => 'canh_bao']) }}" class="pill-filter-btn @if($mucDo === 'canh_bao') active @endif">
            <span>Cần chú ý</span> <span>{{ $stats['canh_bao'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['muc_do' => 'vi_pham']) }}" class="pill-filter-btn @if($mucDo === 'vi_pham') active @endif">
            <span>Vi phạm</span> <span>{{ $stats['vi_pham'] }}</span>
        </a>
        <a href="{{ route('admin.users.index', ['muc_do' => 'cam_muon']) }}" class="pill-filter-btn @if($mucDo === 'cam_muon') active @endif">
            <span>Khóa mượn</span> <span>{{ $stats['cam_muon'] }}</span>
        </a>
    </div>

    <!-- Search Bar Card -->
    <div class="clean-card p-3 mb-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex align-items-center gap-2">
            @if($mucDo)
                <input type="hidden" name="muc_do" value="{{ $mucDo }}">
            @endif
            <div class="position-relative flex-grow-1">
                <input type="search" 
                       name="keyword" 
                       value="{{ $keyword }}" 
                       class="form-control" 
                       placeholder="Tìm theo tên, email, số điện thoại hoặc địa chỉ" 
                       autocomplete="off"
                       style="border-radius: 8px; border-color: #e5e7eb; padding: 10px 16px; font-size: 0.9rem;">
            </div>
            <button class="btn-clean-primary" type="submit" style="padding: 10px 24px;">
                Tìm kiếm
            </button>
            @if($keyword)
                <a href="{{ route('admin.users.index', array_filter(['muc_do' => $mucDo])) }}" class="btn-clean-secondary" title="Xóa tìm kiếm">
                    <i class="bi bi-x-lg"></i>
                </a>
            @endif
        </form>
    </div>

    <!-- Readers Table Card -->
    <div class="clean-card overflow-hidden">
        <div class="table-responsive">
            <table class="table align-middle mb-0 admin-users-table" style="background: transparent;">
                <thead>
                    <tr style="background: #fbfbfa; border-bottom: 1px solid #edece9;">
                        <th class="admin-user-id-column d-none">Mã</th>
                        <th class="admin-user-identity" style="padding: 14px 20px; font-weight: 600; color: #4b5563; font-size: 0.825rem; border: none;">Độc giả</th>
                        <th class="admin-user-contact" style="padding: 14px 20px; font-weight: 600; color: #4b5563; font-size: 0.825rem; border: none;">Liên hệ</th>
                        <th class="admin-user-loans" style="padding: 14px 20px; font-weight: 600; color: #4b5563; font-size: 0.825rem; border: none;">Đang giữ</th>
                        <th class="admin-user-rating" style="padding: 14px 20px; font-weight: 600; color: #4b5563; font-size: 0.825rem; border: none;">Đánh giá</th>
                        <th class="admin-user-note-cell" style="padding: 14px 20px; font-weight: 600; color: #4b5563; font-size: 0.825rem; border: none;">Lưu ý thủ thư</th>
                        <th class="admin-user-profile-column text-end" style="padding: 14px 20px; border: none;"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        @php
                            $lyLich = $user->danhGiaLyLich();
                        @endphp
                        <tr style="border-bottom: 1px solid #f3f4f6;">
                            <td class="admin-user-id-column d-none">#{{ $user->id }}</td>
                            <td class="admin-user-identity" style="padding: 18px 20px;">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="clean-avatar">
                                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                    </div>
                                    <div class="admin-user-identity-details min-w-0">
                                        <a href="{{ route('admin.users.show', $user) }}" class="fw-bold text-dark text-decoration-none d-block" style="font-size: 0.95rem;">
                                            {{ $user->name }}
                                        </a>
                                        <div class="small text-muted admin-user-email text-break" style="font-size: 0.775rem;">
                                            {{ $user->email }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="admin-user-contact" style="padding: 18px 20px;">
                                <div class="text-dark fw-medium font-monospace" style="font-size: 0.9rem;">
                                    {{ $user->so_dien_thoai ?: '—' }}
                                </div>
                                <div class="small text-muted admin-user-address text-break mt-0.5" style="font-size: 0.775rem;">
                                    {{ $user->dia_chi ?: 'Chưa cập nhật địa chỉ' }}
                                </div>
                            </td>
                            <td class="admin-user-loans" style="padding: 18px 20px;">
                                <div class="fw-bold text-dark" style="font-size: 1.05rem; line-height: 1.1;">
                                    {{ $user->dang_muon_count ?? 0 }}
                                </div>
                                <div class="small text-secondary" style="font-size: 0.775rem;">
                                    cuốn
                                </div>
                            </td>
                            <td class="admin-user-rating" style="padding: 18px 20px;">
                                @if($lyLich['muc_do'] === 'uy_tin')
                                    <span class="pill-status pill-status-success">
                                        <span class="dot"></span> Uy tín cao
                                    </span>
                                @elseif($lyLich['muc_do'] === 'binh_thuong')
                                    <span class="pill-status pill-status-success">
                                        <span class="dot"></span> Bình thường
                                    </span>
                                @elseif($lyLich['muc_do'] === 'canh_bao')
                                    <span class="pill-status pill-status-warning">
                                        <span class="dot"></span> Cần chú ý
                                    </span>
                                @elseif($lyLich['muc_do'] === 'cam_muon')
                                    <span class="pill-status pill-status-danger">
                                        <span class="dot"></span> Cấm mượn · {{ $lyLich['ten_muc_do'] }}
                                    </span>
                                @else
                                    <span class="pill-status pill-status-danger">
                                        <span class="dot"></span> {{ $lyLich['ten_muc_do'] }}
                                    </span>
                                @endif
                            </td>
                            <td class="admin-user-note-cell" style="padding: 18px 20px;">
                                @if ($user->ghi_chu_thu_thu)
                                    <div class="p-2.5 rounded-2 border small admin-user-note text-break" style="font-size: 0.785rem; background: #ffffff; border-color: #93c5fd !important; color: #1e3a8a; line-height: 1.45;">
                                        {{ $user->ghi_chu_thu_thu }}
                                    </div>
                                @else
                                    <span class="text-muted small">—</span>
                                @endif
                            </td>
                            <td class="admin-user-profile-column text-end" style="padding: 18px 20px;">
                                <a href="{{ route('admin.users.show', $user) }}" class="btn-clean-secondary btn-clean-sm" title="Xem hồ sơ chi tiết">
                                    Chi tiết
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="empty-state py-4">
                                    <i class="bi bi-person-x fs-1 text-muted d-block mb-2"></i>
                                    <h3 class="h6 fw-bold text-dark">Không tìm thấy độc giả phù hợp</h3>
                                    <p class="text-muted small mb-0">Thử tìm kiếm với từ khóa khác hoặc xóa bộ lọc mức độ lý lịch.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="p-3 border-top d-flex justify-content-center" style="background: #fafaf9; border-color: #edece9 !important;">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
