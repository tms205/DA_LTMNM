@extends('layouts.app')

@section('title', 'Tủ sách của tôi')

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="section-label">
                <i class="bi bi-person-circle me-1"></i> Tài khoản cá nhân
            </div>
            <h1 class="page-heading h3 mb-1">Tủ sách của tôi</h1>
            <p class="text-muted small mb-0">Theo dõi yêu cầu, hạn trả và lịch sử mượn sách của bạn.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('user.phieu-phats.index') }}" class="btn btn-outline-danger">
                <i class="bi bi-cash-coin me-1"></i> Tra cứu phiếu phạt
            </a>
            <a href="{{ route('user.borrow.index') }}" class="btn btn-primary shadow-sm">
                <i class="bi bi-bookmark-plus me-1"></i> Đăng ký mượn
            </a>
        </div>
    </div>

    <nav class="loan-queue" aria-label="Lọc tủ sách theo tiến độ">
        @foreach (['' => 'Tất cả', 'cho_duyet' => 'Chờ duyệt', 'dang_muon' => 'Đang mượn', 'cho_xac_nhan_tra' => 'Chờ xác nhận trả', 'da_tra' => 'Đã trả'] as $status => $label)
            <a href="{{ route('user.phieu-muons.index', array_filter(['trang_thai' => $status, 'q' => $keyword], fn ($value) => $value !== '')) }}"
               @if ($trangThai === $status) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="card mb-4">
        <div class="card-body p-3 p-md-4">
            <form method="GET" action="{{ route('user.phieu-muons.index') }}" class="row g-2 align-items-center">
                <div class="col-md-7">
                    <div class="input-icon-group">
                        <span class="input-icon"><i class="bi bi-search"></i></span>
                        <input type="search" name="q" value="{{ $keyword }}" class="form-control" placeholder="Tìm theo mã phiếu (#1), tên sách, tác giả..." autocomplete="off">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="trang_thai" class="form-select" aria-label="Trạng thái phiếu">
                        <option value="">Tất cả trạng thái</option>
                        @foreach (\App\Models\PhieuMuon::cacTrangThai() as $status => $label)
                            <option value="{{ $status }}" @selected($trangThai === $status)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-filter me-1"></i> Lọc dữ liệu
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Loans Table Card -->
    <div class="card">
        <div class="card-header py-3 px-3 px-md-4">
            <h2 class="card-header-title">
                <i class="bi bi-clock-history text-primary"></i>
                <span>Danh sách lượt mượn</span>
            </h2>
            <span class="badge badge-subtle-primary rounded-pill">
                {{ $phieuMuons->total() }} lượt
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 80px;">Mã</th>
                            <th>Cuốn sách</th>
                            <th>Ngày mượn</th>
                            <th>Hạn trả</th>
                            <th>Ngày trả</th>
                            <th>Trạng thái</th>
                            <th class="text-end">Chi tiết</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($phieuMuons as $phieuMuon)
                            <tr>
                                <td>
                                    <span class="badge badge-subtle-neutral fw-bold font-monospace">
                                        #{{ $phieuMuon->id }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="book-cover-thumbnail">
                                            <x-book-cover :sach="$phieuMuon->sach" class="w-100" />
                                        </div>
                                        <div>
                                            <a href="{{ route('catalog.show', $phieuMuon->sach) }}" class="fw-semibold text-dark text-decoration-none">
                                                {{ $phieuMuon->sach->ten_sach }}
                                            </a>
                                            <div class="small text-muted">
                                                {{ $phieuMuon->sach->theLoai->ten_the_loai }}
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td><span class="small text-secondary">{{ $phieuMuon->ngay_muon?->format('d/m/Y') ?? '—' }}</span></td>
                                <td>
                                    <span class="small fw-semibold {{ $phieuMuon->trangThaiHienThi() === 'qua_han' ? 'text-danger' : 'text-secondary' }}">
                                        {{ $phieuMuon->ngay_tra_du_kien?->format('d/m/Y') ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    @if ($phieuMuon->ngay_tra_thuc_te)
                                        <span class="small text-success fw-semibold">{{ $phieuMuon->ngay_tra_thuc_te->format('d/m/Y') }}</span>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    <x-loan-status :phieu-muon="$phieuMuon" />
                                    @if ($phieuMuon->phieuPhat)
                                        <div class="mt-1">
                                            @if ($phieuMuon->phieuPhat->isChuaNop())
                                                <span class="badge bg-danger-subtle text-danger" title="Tiền phạt chưa nộp">
                                                    <i class="bi bi-exclamation-circle-fill me-1"></i>Phạt: {{ number_format($phieuMuon->phieuPhat->tong_tien_phat, 0, ',', '.') }} đ
                                                </span>
                                            @else
                                                <span class="badge bg-success-subtle text-success">
                                                    <i class="bi bi-check-circle-fill me-1"></i>Đã nộp phạt
                                                </span>
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap">
                                    @if ($phieuMuon->coTheYeuCauTra())
                                        <form action="{{ route('user.phieu-muons.yeu-cau-tra', $phieuMuon) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm btn-primary" data-confirm="Gửi yêu cầu trả và mang sách đến quầy thư viện?">Yêu cầu trả</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('user.phieu-muons.show', $phieuMuon) }}" class="btn btn-sm btn-outline-primary">
                                        Chi tiết
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="empty-state">
                                        <div class="empty-state-icon"><i class="bi bi-clock-history"></i></div>
                                        <h3 class="h6 fw-bold text-dark">Bạn chưa có lượt mượn nào</h3>
                                        <p class="text-muted small mb-3">Hãy dạo quanh kho sách để tìm những cuốn sách bổ ích cho bạn nhé.</p>
                                        <a href="{{ route('catalog.index') }}" class="btn btn-primary btn-sm">
                                            <i class="bi bi-search me-1"></i> Khám phá kho sách
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if ($phieuMuons->hasPages())
            <div class="p-3 border-top d-flex justify-content-center">
                {{ $phieuMuons->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
