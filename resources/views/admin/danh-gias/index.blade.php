@extends('layouts.app')

@section('title', 'Quản lý đánh giá')
@section('breadcrumb', 'Đánh giá')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="section-label">
                <i class="bi bi-chat-square-quote me-1" aria-hidden="true"></i> Kiểm duyệt cộng đồng
            </div>
            <h1 class="page-heading h3 mb-1">Quản lý đánh giá sách</h1>
            <p class="text-muted small mb-0">Theo dõi nhận xét, điểm đánh giá sao từ độc giả và xử lý các bình luận không phù hợp.</p>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="text-muted small mb-1 fw-semibold">Tổng đánh giá</div>
                <div class="stat-value">{{ number_format($stats['tong_so']) }}</div>
                <div class="small text-muted mt-1">Ghi nhận trên toàn bộ sách</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card border-start border-primary border-3">
                <div class="text-primary small mb-1 fw-bold">Điểm trung bình</div>
                <div class="stat-value d-flex align-items-center gap-2">
                    <span>{{ $stats['diem_trung_binh_formatted'] }} / 5.0</span>
                    <i class="bi bi-star-fill text-warning fs-4" aria-hidden="true"></i>
                </div>
                <div class="small text-muted mt-1">Mức hài lòng chung</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card border-start border-success border-3">
                <div class="text-success small mb-1 fw-bold">Đánh giá 5 sao</div>
                <div class="stat-value text-success">{{ number_format($stats['nam_sao']) }}</div>
                <div class="small text-muted mt-1">Phản hồi tích cực nhất</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card border-start border-warning border-3">
                <div class="text-warning-emphasis small mb-1 fw-bold">Đánh giá 1–2 sao</div>
                <div class="stat-value text-warning-emphasis">{{ number_format($stats['thap_sao']) }}</div>
                <div class="small text-muted mt-1">Cần lưu ý kiểm tra</div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('admin.danh-gias.index') }}" class="row g-2 align-items-center">
                <div class="col-md-6 col-lg-7">
                    <div class="input-icon-group">
                        <span class="input-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search"
                               name="keyword"
                               value="{{ $keyword }}"
                               class="form-control"
                               placeholder="Tìm theo độc giả, email, tên sách hoặc nội dung nhận xét..."
                               autocomplete="off">
                    </div>
                </div>
                <div class="col-md-3 col-lg-2">
                    <select name="so_sao" class="form-select" aria-label="Lọc theo số sao">
                        <option value="">Tất cả mức sao</option>
                        @foreach ([5, 4, 3, 2, 1] as $star)
                            <option value="{{ $star }}" @selected($soSao === (string) $star)>{{ $star }} sao</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn btn-primary flex-grow-1" type="submit">
                        <i class="bi bi-filter me-1" aria-hidden="true"></i> Lọc
                    </button>
                    @if ($keyword !== '' || $soSao !== '')
                        <a href="{{ route('admin.danh-gias.index') }}" class="btn btn-outline-secondary" title="Xóa bộ lọc">
                            Xóa lọc
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Reviews Table Card -->
    <div class="card">
        <div class="card-header py-3 px-3 px-md-4">
            <h2 class="card-header-title">
                <i class="bi bi-star-half text-warning" aria-hidden="true"></i>
                <span>Danh sách đánh giá</span>
            </h2>
            <span class="badge badge-subtle-primary rounded-pill">
                {{ $danhGias->total() }} đánh giá
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Độc giả</th>
                            <th>Sách</th>
                            <th>Số sao</th>
                            <th style="min-width: 240px;">Nội dung nhận xét</th>
                            <th>Thời gian</th>
                            <th class="text-end">Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($danhGias as $danhGia)
                            <tr>
                                <td>
                                    @if ($danhGia->user)
                                        <div class="d-flex align-items-center gap-2">
                                            <x-user-avatar :user="$danhGia->user" :size="36" />
                                            <div class="min-w-0">
                                                <div class="d-flex flex-wrap align-items-center gap-1">
                                                    <span class="fw-semibold text-dark">{{ $danhGia->user->name }}</span>
                                                    @if ($danhGia->user->isAdmin())
                                                        <span class="badge badge-subtle-primary rounded-pill">Thủ thư</span>
                                                    @endif
                                                </div>
                                                <div class="small text-muted text-break">{{ $danhGia->user->email }}</div>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted small">Tài khoản không tồn tại</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($danhGia->sach)
                                        <a href="{{ route('catalog.show', $danhGia->sach) }}" class="fw-semibold text-dark text-decoration-none">
                                            {{ $danhGia->sach->ten_sach }}
                                        </a>
                                    @else
                                        <span class="text-muted small">Sách đã xóa</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">
                                    <div class="review-stars d-inline-flex align-items-center gap-1" aria-label="{{ $danhGia->so_sao }} trên 5 sao">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <i class="bi {{ $i <= $danhGia->so_sao ? 'bi-star-fill is-filled' : 'bi-star' }}" aria-hidden="true"></i>
                                        @endfor
                                    </div>
                                    <div>
                                        <span class="badge badge-subtle-warning rounded-pill mt-1">{{ $danhGia->so_sao }}/5</span>
                                    </div>
                                </td>
                                <td>
                                    <p class="mb-0 small text-break">{{ $danhGia->noi_dung }}</p>
                                </td>
                                <td class="text-nowrap">
                                    <div class="small fw-medium text-dark">{{ $danhGia->created_at?->format('d/m/Y H:i') }}</div>
                                    @if ($danhGia->created_at)
                                        <div class="small text-muted">{{ $danhGia->created_at->diffForHumans() }}</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if ($danhGia->sach)
                                            <a href="{{ route('catalog.show', $danhGia->sach) }}#reviews-section"
                                               target="_blank"
                                               rel="noopener noreferrer"
                                               class="btn btn-sm btn-outline-primary"
                                               title="Xem đánh giá trên trang sách">
                                                <i class="bi bi-box-arrow-up-right" aria-hidden="true"></i>
                                            </a>
                                        @endif
                                        <form method="POST" action="{{ route('admin.danh-gias.destroy', $danhGia) }}" class="d-inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-danger"
                                                    data-confirm="Bạn có chắc chắn muốn xóa đánh giá này?"
                                                    title="Xóa đánh giá">
                                                <i class="bi bi-trash3" aria-hidden="true"></i> Xóa
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center py-5">
                                    <div class="empty-state">
                                        <div class="empty-state-icon"><i class="bi bi-chat-square-text" aria-hidden="true"></i></div>
                                        <h3 class="h6 fw-bold text-dark">Chưa có đánh giá nào phù hợp</h3>
                                        <p class="text-muted small mb-0">Khi độc giả chấm sao và bình luận sách, nội dung sẽ hiển thị tại đây.</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($danhGias->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $danhGias->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
