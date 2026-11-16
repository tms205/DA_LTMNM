@extends('layouts.app')

@section('title', 'Quản lý độc giả & Lý lịch mượn sách')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="section-label">
                <i class="bi bi-people-fill me-1"></i> Quản trị người dùng
            </div>
            <h1 class="page-heading h3 mb-1">Hồ sơ độc giả &amp; Đánh giá lý lịch</h1>
            <p class="text-muted small mb-0">Theo dõi mức độ uy tín, tiền sử mượn trả và kiểm tra lý lịch trong sạch trước khi cấp sách mượn.</p>
        </div>
        <a href="{{ route('admin.phieu-muons.create') }}" class="btn btn-primary shadow-sm">
            <i class="bi bi-journal-plus me-1"></i> Lập phiếu mượn sách
        </a>
    </div>

    <!-- Metric Stat Cards (Interactive Filter Tiles) -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('admin.users.index') }}" class="text-decoration-none">
                <div class="stat-card @if(!$mucDo) border-primary shadow-sm @endif">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon-wrapper stat-icon-sm stat-icon-primary">
                            <i class="bi bi-people-fill"></i>
                        </div>
                        @if(!$mucDo)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill" style="font-size: 0.68rem;">Đang xem</span>
                        @endif
                    </div>
                    <div class="stat-value">{{ $stats['tong_so'] }}</div>
                    <div class="stat-label text-truncate">Tổng độc giả</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('admin.users.index', ['muc_do' => 'uy_tin']) }}" class="text-decoration-none">
                <div class="stat-card border-start border-success border-3 @if($mucDo === 'uy_tin') border-success shadow-sm @endif">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon-wrapper stat-icon-sm stat-icon-success">
                            <i class="bi bi-star-fill"></i>
                        </div>
                        @if($mucDo === 'uy_tin')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill" style="font-size: 0.68rem;">Đang lọc</span>
                        @endif
                    </div>
                    <div class="stat-value text-success">{{ $stats['uy_tin'] }}</div>
                    <div class="stat-label text-truncate">Uy tín cao</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('admin.users.index', ['muc_do' => 'binh_thuong']) }}" class="text-decoration-none">
                <div class="stat-card border-start border-info border-3 @if($mucDo === 'binh_thuong') border-info shadow-sm @endif">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon-wrapper stat-icon-sm stat-icon-info">
                            <i class="bi bi-shield-check"></i>
                        </div>
                        @if($mucDo === 'binh_thuong')
                            <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill" style="font-size: 0.68rem;">Đang lọc</span>
                        @endif
                    </div>
                    <div class="stat-value text-info">{{ $stats['binh_thuong'] }}</div>
                    <div class="stat-label text-truncate">Bình thường</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('admin.users.index', ['muc_do' => 'canh_bao']) }}" class="text-decoration-none">
                <div class="stat-card border-start border-warning border-3 @if($mucDo === 'canh_bao') border-warning shadow-sm @endif">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon-wrapper stat-icon-sm stat-icon-warning">
                            <i class="bi bi-exclamation-triangle-fill"></i>
                        </div>
                        @if($mucDo === 'canh_bao')
                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill" style="font-size: 0.68rem;">Đang lọc</span>
                        @endif
                    </div>
                    <div class="stat-value text-warning-emphasis">{{ $stats['canh_bao'] }}</div>
                    <div class="stat-label text-truncate">Cần chú ý</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('admin.users.index', ['muc_do' => 'vi_pham']) }}" class="text-decoration-none">
                <div class="stat-card border-start border-danger border-3 @if($mucDo === 'vi_pham') border-danger shadow-sm @endif">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon-wrapper stat-icon-sm stat-icon-danger">
                            <i class="bi bi-exclamation-octagon-fill"></i>
                        </div>
                        @if($mucDo === 'vi_pham')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill" style="font-size: 0.68rem;">Đang lọc</span>
                        @endif
                    </div>
                    <div class="stat-value text-danger">{{ $stats['vi_pham'] }}</div>
                    <div class="stat-label text-truncate">Vi phạm</div>
                </div>
            </a>
        </div>
        <div class="col-6 col-md-4 col-xl-2">
            <a href="{{ route('admin.users.index', ['muc_do' => 'cam_muon']) }}" class="text-decoration-none">
                <div class="stat-card border-start border-dark border-3 @if($mucDo === 'cam_muon') border-dark shadow-sm @endif">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <div class="stat-icon-wrapper stat-icon-sm stat-icon-neutral">
                            <i class="bi bi-slash-circle-fill"></i>
                        </div>
                        @if($mucDo === 'cam_muon')
                            <span class="badge bg-dark-subtle text-dark border border-dark-subtle rounded-pill" style="font-size: 0.68rem;">Đang lọc</span>
                        @endif
                    </div>
                    <div class="stat-value text-dark">{{ $stats['cam_muon'] }}</div>
                    <div class="stat-label text-truncate">Khóa mượn</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card mb-4 border shadow-sm">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-2 align-items-center">
                <div class="col-md-6 col-lg-7">
                    <div class="input-icon-group">
                        <span class="input-icon"><i class="bi bi-search text-muted"></i></span>
                        <input type="search" name="keyword" value="{{ $keyword }}" class="form-control" placeholder="Tìm theo tên độc giả, email, số điện thoại hoặc địa chỉ..." autocomplete="off">
                    </div>
                </div>
                <div class="col-md-4 col-lg-3">
                    <select name="muc_do" class="form-select">
                        <option value="">Tất cả mức độ lý lịch</option>
                        <option value="uy_tin" @selected($mucDo === 'uy_tin')>Uy tín cao (Trong sạch)</option>
                        <option value="binh_thuong" @selected($mucDo === 'binh_thuong')>Bình thường (Đủ điều kiện)</option>
                        <option value="canh_bao" @selected($mucDo === 'canh_bao')>Cần chú ý (Nhắc nhở nhẹ)</option>
                        <option value="vi_pham" @selected($mucDo === 'vi_pham')>Vi phạm (Quá hạn/Nợ phạt)</option>
                        <option value="cam_muon" @selected($mucDo === 'cam_muon')>Bị khóa quyền mượn</option>
                    </select>
                </div>
                <div class="col-md-2 col-lg-2 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">
                        <i class="bi bi-filter me-1"></i> Lọc
                    </button>
                    @if($keyword || $mucDo)
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary" title="Đặt lại bộ lọc">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Readers Table Card -->
    <div class="card border shadow-sm">
        <div class="card-header py-3 px-3 px-md-4 bg-white border-bottom d-flex align-items-center justify-content-between">
            <h2 class="card-header-title h6 mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-person-lines-fill text-primary fs-5"></i>
                <span class="fw-bold">Danh sách độc giả</span>
            </h2>
            <span class="badge badge-subtle-primary rounded-pill px-3 py-1.5 fw-semibold">
                {{ $users->total() }} độc giả
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern table-hover align-middle mb-0 admin-users-table">
                    <thead class="table-light">
                        <tr>
                            <th class="admin-user-id-column text-center">Mã</th>
                            <th class="admin-user-identity">Độc giả</th>
                            <th class="admin-user-contact">Liên hệ &amp; Địa chỉ</th>
                            <th class="admin-user-loans">Tình trạng mượn</th>
                            <th class="admin-user-rating">Đánh giá lý lịch</th>
                            <th class="admin-user-note-cell">Lưu ý thủ thư</th>
                            <th class="admin-user-profile-column text-end">Hồ sơ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            @php
                                $lyLich = $user->danhGiaLyLich();
                                $avatarColorList = ['#0d9488', '#0284c7', '#6366f1', '#8b5cf6', '#d97706', '#059669'];
                                $avatarColor = $avatarColorList[$user->id % count($avatarColorList)];
                            @endphp
                            <tr>
                                <td class="admin-user-id-column text-center">
                                    <span class="badge badge-subtle-neutral fw-bold font-monospace px-2 py-1">
                                        #{{ $user->id }}
                                    </span>
                                </td>
                                <td class="admin-user-identity">
                                    <div class="d-flex align-items-center gap-2.5">
                                        <div class="user-avatar text-white fw-bold shadow-xs flex-shrink-0" style="width: 2.25rem; height: 2.25rem; font-size: 0.85rem; background: {{ $avatarColor }}; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                                        </div>
                                        <div class="admin-user-identity-details min-w-0">
                                            <a href="{{ route('admin.users.show', $user) }}" class="fw-bold text-dark text-decoration-none d-block text-truncate" title="{{ $user->name }}">
                                                {{ $user->name }}
                                            </a>
                                            <div class="small text-muted admin-user-email text-break" style="font-size: 0.775rem;">
                                                {{ $user->email }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td class="admin-user-contact">
                                    <div class="small text-dark font-monospace d-flex align-items-center gap-1">
                                        <i class="bi bi-telephone text-primary me-1"></i>
                                        <span>{{ $user->so_dien_thoai ?: '—' }}</span>
                                    </div>
                                    <div class="small text-muted mt-1 admin-user-address text-break d-flex align-items-start gap-1" style="font-size: 0.785rem;">
                                        <i class="bi bi-geo-alt me-1 flex-shrink-0 mt-0.5 text-secondary"></i>
                                        <span>{{ $user->dia_chi ?: 'Chưa cập nhật địa chỉ' }}</span>
                                    </div>
                                </td>
                                <td class="admin-user-loans">
                                    <div class="small">
                                        <span class="text-secondary">Đang giữ:</span> <strong>{{ $user->dang_muon_count ?? 0 }}</strong> cuốn
                                        @if (($user->qua_han_count ?? 0) > 0)
                                            <div class="mt-1">
                                                <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                                                    <i class="bi bi-clock-history me-1"></i>{{ $user->qua_han_count }} quá hạn
                                                </span>
                                            </div>
                                        @endif
                                    </div>
                                    @if (($user->tien_phat_no ?? 0) > 0)
                                        <div class="small text-danger fw-bold mt-1 d-flex align-items-center gap-1" style="font-size: 0.78rem;">
                                            <i class="bi bi-cash-coin"></i> Nợ: {{ number_format($user->tien_phat_no, 0, ',', '.') }} đ
                                        </div>
                                    @endif
                                </td>
                                <td class="admin-user-rating">
                                    <div class="d-flex flex-column align-items-start gap-1">
                                        <span class="badge badge-subtle-{{ $lyLich['badge_class'] }} d-inline-flex align-items-center gap-1 px-2.5 py-1 rounded-pill fw-semibold shadow-xs" style="font-size: 0.78rem;">
                                            <i class="bi {{ $lyLich['icon'] }}"></i> {{ $lyLich['ten_muc_do'] }}
                                        </span>
                                        <div>
                                            @if ($lyLich['co_the_muon'])
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0.5" style="font-size: 0.72rem;">
                                                    <i class="bi bi-check-circle-fill me-1"></i>Đủ điều kiện mượn
                                                </span>
                                            @else
                                                <span class="badge bg-danger text-white rounded-pill px-2 py-0.5 fw-bold shadow-xs" style="font-size: 0.72rem;">
                                                    <i class="bi bi-x-circle-fill me-1"></i>Chặn mượn sách
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="admin-user-note-cell">
                                    @if ($user->ghi_chu_thu_thu)
                                        <div class="p-2 rounded-2 text-dark small admin-user-note text-break" style="font-size: 0.785rem; background-color: rgba(254, 243, 199, 0.45); border: 1px solid rgba(251, 191, 36, 0.35);">
                                            <div class="d-flex align-items-start gap-1">
                                                <i class="bi bi-chat-left-quote text-warning me-1 flex-shrink-0 mt-0.5"></i>
                                                <span>{{ $user->ghi_chu_thu_thu }}</span>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted small fst-italic">— Không có</span>
                                    @endif
                                </td>
                                <td class="admin-user-profile-column text-end text-nowrap">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-xs" title="Xem hồ sơ lý lịch chi tiết">
                                        <i class="bi bi-file-earmark-person me-1"></i> Chi tiết
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="empty-state">
                                        <div class="empty-state-icon text-muted mb-2"><i class="bi bi-person-x fs-1"></i></div>
                                        <h3 class="h6 fw-bold text-dark">Không tìm thấy độc giả phù hợp</h3>
                                        <p class="text-muted small mb-0">Thử tìm kiếm với từ khóa khác hoặc điều chỉnh mức độ lý lịch.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($users->hasPages())
            <div class="p-3 border-top d-flex justify-content-center bg-light">
                {{ $users->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
