@extends('layouts.app')

@section('title', auth()->user()->isAdmin() ? 'Tổng quan thư viện' : 'Trang chủ')
@section('breadcrumb', 'Tổng quan')

@section('content')
@if (auth()->user()->isAdmin())
    {{-- ========================================================
         ADMIN DASHBOARD (CLONED FROM AdminDashboard / OperationsDashboard)
         ======================================================== --}}
    <header class="dashboard-heading cinematic-workspace">
        <div>
            <span class="eyebrow">TỔNG QUAN THƯ VIỆN</span>
            <h1>Tổng quan thư viện</h1>
            <p>Theo dõi thư viện và kết nối mọi hoạt động trong một không gian.</p>
            <a href="{{ route('home') }}" class="btn btn-outline">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Làm mới
            </a>
        </div>
        <x-reading-illustration :compact="true" />
    </header>

    {{-- 4 Thẻ chỉ số tổng quan (KPIs) --}}
    <section class="overview-metrics" aria-label="Các chỉ số thư viện">
        <a href="{{ route('admin.saches.index') }}" class="overview-metric">
            <div class="metric-top">
                <span>Đầu sách trong thư viện</span>
                <i class="bi bi-book-half" aria-hidden="true"></i>
            </div>
            <strong class="metric-number metric-count" data-count="{{ $thongKe['sach'] }}">{{ number_format($thongKe['sach'], 0, ',', '.') }}</strong>
            <span class="metric-bottom">
                <span>Khám phá kho sách</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </span>
        </a>

        <a href="{{ route('admin.users.index') }}" class="overview-metric">
            <div class="metric-top">
                <span>Hồ sơ độc giả</span>
                <i class="bi bi-people" aria-hidden="true"></i>
            </div>
            <strong class="metric-number metric-count" data-count="{{ $thongKe['doc_gia'] }}">{{ number_format($thongKe['doc_gia'], 0, ',', '.') }}</strong>
            <span class="metric-bottom">
                <span>Quản lý độc giả</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </span>
        </a>

        <a href="{{ route('admin.phieu-muons.index', ['trang_thai' => 'dang_muon']) }}" class="overview-metric">
            <div class="metric-top">
                <span>Sách đang lưu hành</span>
                <i class="bi bi-book" aria-hidden="true"></i>
            </div>
            <strong class="metric-number metric-count" data-count="{{ $thongKe['dang_luu_hanh'] }}">{{ number_format($thongKe['dang_luu_hanh'], 0, ',', '.') }}</strong>
            <span class="metric-bottom">
                <span>Đang mượn &amp; chờ trả</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </span>
        </a>

        <a href="{{ route('admin.phieu-muons.index', ['trang_thai' => 'cho_duyet']) }}" class="overview-metric metric-accent">
            <div class="metric-top">
                <span>Yêu cầu chờ duyệt</span>
                <i class="bi bi-clock" aria-hidden="true"></i>
            </div>
            <strong class="metric-number metric-count" data-count="{{ $thongKe['cho_duyet'] }}">{{ number_format($thongKe['cho_duyet'], 0, ',', '.') }}</strong>
            <span class="metric-bottom">
                <span>Xử lý yêu cầu</span>
                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
            </span>
        </a>
    </section>

    {{-- Banner quản lý phạt (Bảo toàn đầy đủ nghiệp vụ quản lý phạt) --}}
    @if (($thongKe['phieu_phat'] ?? 0) > 0)
        <div class="dashboard-panel mb-4 p-3 p-md-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="attention-icon" style="background: var(--status-danger-soft); color: var(--status-danger-text);">
                        <i class="bi bi-cash-coin fs-5" aria-hidden="true"></i>
                    </span>
                    <div>
                        <strong style="color: var(--text-primary); font-size: 13.5px;">Quản lý phiếu phạt vi phạm</strong>
                        <small style="color: var(--text-muted); display: block;">{{ $thongKe['phieu_phat'] }} phiếu ghi nhận trong hệ thống</small>
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-4">
                    <div>
                        <small class="text-danger d-block">Tiền phạt chưa thu:</small>
                        <strong class="text-danger fs-6">{{ number_format($thongKe['tien_phat_chua_thu'], 0, ',', '.') }} đ</strong>
                    </div>
                    <div>
                        <small class="text-success d-block">Tiền phạt đã thu:</small>
                        <strong class="text-success fs-6">{{ number_format($thongKe['tien_phat_da_thu'], 0, ',', '.') }} đ</strong>
                    </div>
                    <a href="{{ route('admin.phieu-phats.index') }}" class="btn btn-outline btn-sm">
                        Chi tiết phạt <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>
            </div>
        </div>
    @endif

    {{-- BỐ CỤC 2 CỘT CHÍNH THEO BẢN MẪU --}}
    <div class="dashboard-columns">
        {{-- ========================================================
             CỘT TRÁI (LEFT COLUMN): Phân bổ phiếu mượn & Điều hướng
             ======================================================== --}}
        <div class="dashboard-sidebar-column">
            {{-- 1. PHÂN BỔ PHIẾU MƯỢN (DONUT CHART) --}}
            <section class="dashboard-panel distribution-panel" aria-label="Phân bổ phiếu mượn">
                <div class="panel-heading">
                    <div>
                        <h2>Phân bổ phiếu mượn</h2>
                        <p>Tỷ lệ lưu hành các phiếu theo trạng thái.</p>
                    </div>
                </div>

                <x-distribution-donut :counts="$donutCounts" :total="$totalDonut" />
            </section>

            {{-- 2. ĐIỀU HƯỚNG / THAO TÁC THƯỜNG DÙNG --}}
            <section class="dashboard-panel quick-panel" aria-label="Thao tác thường dùng">
                <div class="panel-heading">
                    <div>
                        <span class="eyebrow">ĐIỀU HƯỚNG</span>
                        <h2>Thao tác thường dùng</h2>
                    </div>
                </div>

                <a class="quick-link" href="{{ route('admin.saches.index') }}">
                    <i class="bi bi-book" aria-hidden="true"></i>
                    <span>
                        <strong>Quản lý kho sách</strong>
                        <small>Cập nhật danh mục &amp; tồn kho</small>
                    </span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>

                <a class="quick-link" href="{{ route('admin.users.index') }}">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <span>
                        <strong>Danh bạ độc giả</strong>
                        <small>Hồ sơ &amp; trạng thái tài khoản</small>
                    </span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>

                <a class="quick-link" href="{{ route('admin.phieu-muons.index') }}">
                    <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                    <span>
                        <strong>Quản lý mượn trả</strong>
                        <small>Duyệt yêu cầu &amp; xác nhận trả</small>
                    </span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>

                <a class="quick-link" href="{{ route('admin.library-settings.edit') }}">
                    <i class="bi bi-sliders" aria-hidden="true"></i>
                    <span>
                        <strong>Cấu hình hệ thống</strong>
                        <small>Quản lý thời hạn &amp; chế độ bảo trì</small>
                    </span>
                    <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                </a>
            </section>
        </div>

        {{-- ========================================================
             CỘT PHẢI (RIGHT COLUMN): Hoạt động mượn trả & Cần lưu ý
             ======================================================== --}}
        <div class="dashboard-main-column">
            {{-- 1. HOẠT ĐỘNG MƯỢN TRẢ (BẢNG GIAO DỊCH GẦN NHẤT) --}}
            <section class="dashboard-panel" aria-label="Hoạt động mượn trả">
                <div class="panel-heading">
                    <div>
                        <h2>Hoạt động mượn trả</h2>
                        <p>Các phiếu gần nhất theo mã giao dịch.</p>
                    </div>
                    <a href="{{ route('admin.phieu-muons.index') }}">
                        Xem tất cả <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i>
                    </a>
                </div>

                @if ($phieuMuons->isEmpty())
                    <div class="empty-state p-4 text-center">
                        <div class="empty-state-icon mb-2 text-muted">
                            <i class="bi bi-clipboard-x fs-2" aria-hidden="true"></i>
                        </div>
                        <h3 class="h6 fw-semibold">Chưa có phiếu mượn trả</h3>
                        <p class="text-muted small mb-0">Yêu cầu mượn sách từ độc giả sẽ xuất hiện tại đây.</p>
                    </div>
                @else
                    <div class="dashboard-table-wrap">
                        <table class="dashboard-table">
                            <thead>
                                <tr>
                                    <th>Sách / Độc giả</th>
                                    <th>Ngày mượn</th>
                                    <th>Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($phieuMuons as $r)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.phieu-muons.show', $r) }}" class="text-decoration-none">
                                                <strong>{{ $r->sach->ten_sach }}</strong>
                                                <small>{{ $r->user->name }} · {{ $r->sach->theLoai?->ten_the_loai }} · #{{ $r->id }}</small>
                                            </a>
                                        </td>
                                        <td>{{ $r->ngay_muon?->format('d/m/Y') ?? '—' }}</td>
                                        <td>
                                            <x-loan-status :phieu-muon="$r" />
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            {{-- 2. CẦN LƯU Ý (DANH SÁCH QUÁ HẠN) --}}
            <section class="dashboard-panel" aria-label="Cần lưu ý">
                <div class="panel-heading">
                    <div>
                        <h2>Cần lưu ý</h2>
                        <p>Những cuốn sách đã qua thời hạn hoàn trả.</p>
                    </div>
                    <span class="badge-clean badge-warning">
                        {{ $thongKe['qua_han'] }} quá hạn
                    </span>
                </div>

                @if ($overdueLoans->isNotEmpty())
                    <div class="attention-list">
                        @foreach ($overdueLoans as $r)
                            <a href="{{ route('admin.phieu-muons.index', ['trang_thai' => 'qua_han']) }}">
                                <span class="attention-icon">
                                    <i class="bi bi-clock" aria-hidden="true"></i>
                                </span>
                                <span>
                                    <strong>{{ $r->sach->ten_sach }}</strong>
                                    <small>{{ $r->user->name }} · {{ $r->sach->theLoai?->ten_the_loai }} · Hạn {{ $r->ngay_tra_du_kien?->format('d/m/Y') }}</small>
                                </span>
                                <span class="text-danger">{{ $r->soNgayQuaHanHienTai() }} ngày</span>
                                <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="attention-empty">
                        Chưa ghi nhận sách quá hạn trong các phiếu hiện tại.
                    </div>
                @endif
            </section>
        </div>
    </div>

@else
    {{-- ========================================================
         READER DASHBOARD (CLONED FROM UserDashboard / UserLayout)
         ======================================================== --}}
    <div class="discovery-page">
        {{-- Discovery Hero --}}
        <section class="discovery-hero">
            <div class="discovery-copy">
                <span class="eyebrow">CHÀO {{ mb_strtoupper(auth()->user()->name) }} · CHÀO MỘT NGÀY MỚI</span>
                <h1>Cuốn sách tiếp theo.<br><em>Một thế giới mới.</em></h1>
                <p>Dành một chút thời gian cho điều bạn muốn biết.<br>Tìm cuốn sách đồng hành cùng bạn hôm nay.</p>
                <a class="btn btn-primary" href="{{ route('catalog.index') }}">
                    Khám phá thư viện <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
            <x-reading-illustration :compact="false" />
        </section>

        {{-- Reading Strip "Tủ sách của tôi" --}}
        <section class="reading-strip">
            <div>
                <i class="bi bi-bookmark-check-fill fs-4" style="color: var(--primary-accent);" aria-hidden="true"></i>
                <span>
                    <strong>Tủ sách của {{ auth()->user()->name }}</strong>
                    <small>
                        @if ($userActiveCount > 0)
                            Bạn có {{ $userActiveCount }} cuốn đang mượn hoặc chờ xác nhận trả.
                        @else
                            Hành trình đọc mới bắt đầu từ một cuốn sách.
                        @endif
                    </small>
                </span>
            </div>
            <a href="{{ route('user.phieu-muons.index') }}">
                Xem tủ sách <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
            </a>
        </section>

        {{-- Alert nợ phạt quá hạn (nếu có) --}}
        @if (($thongKe['tien_phat_chua_nop'] ?? 0) > 0)
            <div class="dashboard-panel my-3 p-3 border-danger" style="background-color: var(--status-danger-soft);">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <i class="bi bi-exclamation-triangle-fill fs-3 text-danger" aria-hidden="true"></i>
                        <div>
                            <strong class="text-danger d-block">Bạn có khoản tiền phạt quá hạn cần thanh toán!</strong>
                            <span class="text-secondary small">Số tiền phạt trả sách trễ hạn chưa nộp: <strong class="text-danger fs-6">{{ number_format($thongKe['tien_phat_chua_nop'], 0, ',', '.') }} VNĐ</strong></span>
                        </div>
                    </div>
                    <a href="{{ route('user.phieu-phats.index') }}" class="btn btn-danger btn-sm text-nowrap">
                        <i class="bi bi-cash-coin me-1" aria-hidden="true"></i> Xem chi tiết phiếu phạt
                    </a>
                </div>
            </div>
        @endif

        {{-- Sách đang mượn / sắp đến hạn --}}
        @if ($userActiveLoans->isNotEmpty())
            <section class="reader-loan-grid" aria-label="Sách đang mượn">
                @foreach ($userActiveLoans->take(3) as $r)
                    <a href="{{ route('user.phieu-muons.show', $r) }}" class="reader-loan">
                        <i class="bi bi-book fs-4" style="color: var(--primary-accent);" aria-hidden="true"></i>
                        <div>
                            <strong>{{ $r->sach->ten_sach }}</strong>
                            <small class="{{ $r->isQuaHan() ? 'text-danger' : '' }}">
                                <i class="bi bi-clock" aria-hidden="true"></i>
                                <span>{{ $r->sach->theLoai?->ten_the_loai }} · </span>
                                {{ $r->isQuaHan() ? 'Quá hạn '.$r->soNgayQuaHanHienTai().' ngày' : 'Hạn trả: '.($r->ngay_tra_du_kien?->format('d/m/Y') ?? 'Chưa có') }}
                            </small>
                        </div>
                        <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                    </a>
                @endforeach
            </section>
        @endif

        {{-- Section "Mới đến thư viện" --}}
        <section class="discovery-section" aria-label="Mới đến thư viện">
            <div class="section-heading">
                <div>
                    <span class="eyebrow">TRÊN KỆ SÁCH</span>
                    <h2>Mới đến thư viện</h2>
                </div>
                <a href="{{ route('catalog.index') }}">
                    Tất cả đầu sách <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>

            @if ($newBooks->isEmpty())
                <div class="empty-state p-5 text-center">
                    <i class="bi bi-book fs-1 text-muted" aria-hidden="true"></i>
                    <h3 class="h6 mt-3">Chưa có đầu sách nào</h3>
                    <p class="text-muted small">Các đầu sách sẽ xuất hiện tại đây khi được thư viện cập nhật.</p>
                </div>
            @else
                <div class="discovery-books">
                    @foreach ($newBooks as $book)
                        <article class="clean-book-card">
                            <div class="book-card-cover">
                                <a href="{{ route('catalog.show', $book) }}" class="cover-open" aria-label="Xem chi tiết {{ $book->ten_sach }}">
                                    <x-book-cover :sach="$book" />
                                </a>
                            </div>
                            <div class="card-content">
                                <span class="card-stock {{ $book->so_luong_con_lai > 0 ? 'in-stock' : '' }}">
                                    {{ $book->so_luong_con_lai > 0 ? 'Sẵn có · '.$book->so_luong_con_lai.' cuốn' : 'Tạm hết sách' }}
                                </span>
                                <h3 class="card-title">
                                    <a href="{{ route('catalog.show', $book) }}">{{ $book->ten_sach }}</a>
                                </h3>
                                <p class="card-author">
                                    {{ $book->theLoai?->ten_the_loai ? $book->theLoai->ten_the_loai.' · ' : '' }}{{ $book->tacGias->pluck('ten_tac_gia')->join(', ') ?: 'Chưa cập nhật tác giả' }}
                                </p>
                                <div class="card-actions">
                                    @if ($book->so_luong_con_lai > 0)
                                        <a href="{{ route('user.borrow.index', ['q' => $book->ten_sach]) }}" class="btn-card-borrow">
                                            Đăng ký mượn <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <x-library-location-map />
    </div>
@endif
@endsection
