@extends('layouts.app')

@section('title', 'Xem trước dữ liệu nhập sách CSV')

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb py-2 px-3 bg-white border rounded-2 shadow-sm small">
            <li class="breadcrumb-item"><a href="{{ route('admin.saches.index') }}">Quản lý sách</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.saches.import') }}">Nhập sách CSV</a></li>
            <li class="breadcrumb-item active">Xem trước &amp; Kiểm tra</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="section-label">
                <i class="bi bi-file-earmark-check-fill me-1"></i> Bước 2: Kiểm tra dữ liệu
            </div>
            <h1 class="page-heading h3 mb-1">Kết quả kiểm tra file: {{ $staged['original_name'] }}</h1>
            <p class="text-muted small mb-0">Hệ thống đã phân tích toàn bộ các dòng và đối soát với danh mục hiện tại. Dữ liệu chưa được ghi vào hệ thống.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <form action="{{ route('admin.saches.import.cancel') }}" method="POST" class="d-inline">
                @csrf
                <input type="hidden" name="import_token" value="{{ $token }}">
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-x-lg me-1"></i> Hủy phiên nhập
                </button>
            </form>

            @if ($analysis['can_import'])
                <form action="{{ route('admin.saches.import.execute') }}" method="POST" class="d-inline">
                    @csrf
                    <input type="hidden" name="import_token" value="{{ $token }}">
                    <button type="submit" class="btn btn-primary shadow-sm px-4">
                        <i class="bi bi-check2-circle me-1"></i> Xác nhận nhập {{ $analysis['valid_count'] }} cuốn sách
                    </button>
                </form>
            @endif
        </div>
    </div>

    <!-- Summary Metrics -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Tổng số dòng dữ liệu</div>
                        <div class="h3 fw-bold text-dark mb-0">{{ $analysis['total_rows'] }}</div>
                    </div>
                    <div class="p-3 bg-primary-subtle text-primary rounded-circle">
                        <i class="bi bi-list-check fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Bản ghi hợp lệ</div>
                        <div class="h3 fw-bold text-success mb-0">{{ $analysis['valid_count'] }}</div>
                    </div>
                    <div class="p-3 bg-success-subtle text-success rounded-circle">
                        <i class="bi bi-check-lg fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm p-3 bg-white">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small text-uppercase fw-semibold">Bản ghi lỗi / Không hợp lệ</div>
                        <div class="h3 fw-bold @if($analysis['invalid_count'] > 0) text-danger @else text-muted @endif mb-0">
                            {{ $analysis['invalid_count'] }}
                        </div>
                    </div>
                    <div class="p-3 @if($analysis['invalid_count'] > 0) bg-danger-subtle text-danger @else bg-light text-muted @endif rounded-circle">
                        <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (! $analysis['can_import'])
        <!-- Error Alert & Table -->
        <div class="card mb-4 border-danger shadow-sm">
            <div class="card-header bg-danger text-white py-3 px-4 d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center gap-2 fw-semibold">
                    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                    <span>Phát hiện {{ count($analysis['errors']) }} lỗi dữ liệu cần xử lý</span>
                </div>
                <a href="{{ route('admin.saches.import') }}" class="btn btn-sm btn-light text-danger fw-semibold">
                    <i class="bi bi-arrow-clockwise me-1"></i> Tải lại file khác
                </a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-striped align-middle mb-0">
                        <thead class="bg-danger-subtle text-danger-emphasis">
                            <tr>
                                <th style="width: 10%;">Vị trí dòng</th>
                                <th style="width: 20%;">Cột phát sinh</th>
                                <th>Nội dung thông báo lỗi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($analysis['errors'] as $err)
                                <tr>
                                    <td class="font-monospace fw-bold text-center">#{{ $err['row'] }}</td>
                                    <td><code>{{ $err['column'] }}</code></td>
                                    <td class="text-danger fw-semibold">{{ $err['message'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-3 bg-light border-top text-muted small">
                    <i class="bi bi-info-circle me-1"></i> Quy định toàn vẹn: Toàn bộ các dòng phải hợp lệ thì mới được phép thực hiện nhập sách. Vui lòng chỉnh sửa lại file CSV theo hướng dẫn trên và tải lại.
                </div>
            </div>
        </div>
    @else
        <div class="alert alert-success d-flex align-items-center justify-content-between p-3 mb-4 shadow-sm">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-check-circle-fill fs-4 text-success flex-shrink-0"></i>
                <div>
                    <strong>Tất cả {{ $analysis['valid_count'] }} dòng dữ liệu đều hợp lệ!</strong>
                    <div class="small text-muted">Bạn có thể kiểm tra danh sách sách dưới đây trước khi bấm xác nhận nhập vào hệ thống.</div>
                </div>
            </div>
            <form action="{{ route('admin.saches.import.execute') }}" method="POST" class="m-0">
                @csrf
                <input type="hidden" name="import_token" value="{{ $token }}">
                <button type="submit" class="btn btn-success shadow-sm px-4">
                    <i class="bi bi-check2-all me-1"></i> Bấm để nhập ngay
                </button>
            </form>
        </div>
    @endif

    <!-- Data Preview Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h2 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-table text-primary"></i> Danh sách chi tiết các dòng trong file
            </h2>
            <span class="badge badge-subtle-primary rounded-pill">{{ count($analysis['rows']) }} dòng</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width: 5%;">#</th>
                            <th style="width: 25%;">Tên sách</th>
                            <th style="width: 15%;">Thể loại</th>
                            <th style="width: 25%;">Tác giả</th>
                            <th style="width: 8%;">Năm XB</th>
                            <th style="width: 12%;">Nhà xuất bản</th>
                            <th style="width: 5%;">Số lượng</th>
                            <th style="width: 5%;">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($analysis['rows'] as $r)
                            <tr class="@if(! $r['is_valid']) table-danger @endif">
                                <td class="font-monospace text-muted small text-center">{{ $r['row_index'] }}</td>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $r['ten_sach'] }}</div>
                                    @if ($r['mo_ta'])
                                        <div class="text-muted small text-truncate" style="max-width: 320px;" title="{{ $r['mo_ta'] }}">
                                            {{ $r['mo_ta'] }}
                                        </div>
                                    @endif
                                </td>
                                <td>
                                    @if ($r['the_loai_id'])
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            {{ $r['the_loai_name'] }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger text-white">Chưa rõ ({{ $r['the_loai_name'] }})</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        @foreach ($r['authors_names'] as $aName)
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill">
                                                {{ $aName }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td>
                                    <span class="small font-monospace">{{ $r['nam_xuat_ban'] ?: '—' }}</span>
                                </td>
                                <td>
                                    <span class="small text-muted">{{ $r['nha_xuat_ban'] ?: '—' }}</span>
                                </td>
                                <td class="text-center font-monospace fw-bold">
                                    {{ $r['so_luong'] }}
                                </td>
                                <td class="text-center">
                                    @if ($r['is_valid'])
                                        <span class="badge bg-success-subtle text-success border border-success-subtle">
                                            <i class="bi bi-check-lg"></i> Hợp lệ
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle" title="{{ count($r['errors']) }} lỗi">
                                            <i class="bi bi-x-lg"></i> Lỗi
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center py-4 text-muted">
                                    File không có dòng dữ liệu nào.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
