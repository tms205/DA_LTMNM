@extends('layouts.app')

@section('title', 'Nhập sách bằng file CSV')

@section('content')
<div class="container-fluid px-0" style="max-width: 1000px;">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb py-2 px-3 bg-white border rounded-2 shadow-sm small">
            <li class="breadcrumb-item"><a href="{{ route('admin.saches.index') }}">Quản lý sách</a></li>
            <li class="breadcrumb-item active">Nhập sách CSV</li>
        </ol>
    </nav>

    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="section-label">
                <i class="bi bi-file-earmark-spreadsheet-fill me-1"></i> Nhập dữ liệu hàng loạt
            </div>
            <h1 class="page-heading h3 mb-1">Nhập danh mục sách từ file CSV</h1>
            <p class="text-muted small mb-0">Hỗ trợ tải lên danh sách nhiều cuốn sách cùng lúc theo đúng cấu trúc chuẩn của hệ thống.</p>
        </div>
        <div>
            <a href="{{ route('admin.saches.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Quay lại danh sách
            </a>
        </div>
    </div>

    <!-- Upload Card -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h2 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-cloud-arrow-up-fill text-primary"></i> 1. Tải lên file CSV
            </h2>
        </div>
        <div class="card-body p-4">
            <form action="{{ route('admin.saches.import.preview') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="mb-4">
                    <label for="csv_file" class="form-label fw-semibold text-dark">
                        Chọn file CSV từ máy tính <span class="text-danger">*</span>
                    </label>
                    <input type="file"
                           id="csv_file"
                           name="csv_file"
                           accept=".csv,text/csv"
                           class="form-control form-control-lg @error('csv_file') is-invalid @enderror"
                           required>
                    <div class="form-text small text-muted mt-2 d-flex flex-wrap gap-3">
                        <span><i class="bi bi-info-circle me-1"></i> Định dạng: <strong>.csv</strong></span>
                        <span><i class="bi bi-hdd me-1"></i> Dung lượng tối đa: <strong>5 MB</strong></span>
                        <span><i class="bi bi-list-ol me-1"></i> Giới hạn: <strong>1.000 bản ghi/lần</strong></span>
                        <span><i class="bi bi-translate me-1"></i> Mã hóa: <strong>UTF-8 (hỗ trợ BOM)</strong></span>
                    </div>
                    @error('csv_file')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex align-items-center gap-2 pt-3 border-top">
                    <button type="submit" class="btn btn-primary px-4 shadow-sm">
                        <i class="bi bi-eye-fill me-1"></i> Kiểm tra &amp; Xem trước dữ liệu
                    </button>
                    <a href="{{ route('admin.saches.index') }}" class="btn btn-outline-secondary">
                        Hủy bỏ
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Sample Files Section -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h2 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-download text-primary"></i> 2. Tải file CSV mẫu chuẩn
            </h2>
            <span class="badge badge-subtle-primary rounded-pill">3 file mẫu thực tế</span>
        </div>
        <div class="card-body p-4">
            <p class="text-muted small mb-3">
                Các file mẫu dưới đây đã được kiểm tra tính hợp lệ và sử dụng trực tiếp danh mục tác giả &amp; thể loại thực tế trong hệ thống:
            </p>
            <div class="row g-3">
                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Cơ bản</span>
                                <h3 class="h6 fw-bold mb-0 text-dark">Mẫu 1 tác giả</h3>
                            </div>
                            <p class="text-secondary small mb-3">
                                Minh họa các đầu sách có một tác giả duy nhất, định dạng chuẩn UTF-8.
                            </p>
                        </div>
                        <a href="{{ route('admin.saches.sample', 'sach_mau_co_ban.csv') }}" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Tải sach_mau_co_ban.csv
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">Nâng cao</span>
                                <h3 class="h6 fw-bold mb-0 text-dark">Mẫu nhiều tác giả</h3>
                            </div>
                            <p class="text-secondary small mb-3">
                                Minh họa sách có 2, 3 và 4 tác giả đồng sáng tác (từ tac_gia_1 đến tac_gia_4).
                            </p>
                        </div>
                        <a href="{{ route('admin.saches.sample', 'sach_mau_nhieu_tac_gia.csv') }}" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Tải sach_mau_nhieu_tac_gia.csv
                        </a>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-3 bg-light rounded-3 border h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-2 py-1">Tổng hợp</span>
                                <h3 class="h6 fw-bold mb-0 text-dark">Mẫu tổng hợp</h3>
                            </div>
                            <p class="text-secondary small mb-3">
                                Minh họa trường chứa dấu phẩy, dấu ngoặc kép, ký tự xuống dòng và BOM UTF-8.
                            </p>
                        </div>
                        <a href="{{ route('admin.saches.sample', 'sach_mau_tong_hop.csv') }}" class="btn btn-sm btn-outline-primary w-100">
                            <i class="bi bi-file-earmark-arrow-down me-1"></i> Tải sach_mau_tong_hop.csv
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Specifications Table Card -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h2 class="h5 fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                <i class="bi bi-table text-primary"></i> 3. Quy chuẩn cấu trúc cột trong file CSV
            </h2>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-modern table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th style="width: 15%;">Tên cột</th>
                            <th style="width: 12%;">Bắt buộc?</th>
                            <th style="width: 20%;">Kiểu &amp; Giới hạn</th>
                            <th>Mô tả &amp; Quy tắc kiểm tra</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><code>ten_sach</code></td>
                            <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Bắt buộc</span></td>
                            <td>Văn bản, tối đa 200 ký tự</td>
                            <td>Tên tiêu đề cuốn sách. Không được để trống.</td>
                        </tr>
                        <tr>
                            <td><code>the_loai</code></td>
                            <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Bắt buộc</span></td>
                            <td>Tên thể loại hiện có</td>
                            <td>Phải khớp chính xác với thể loại có trong thư viện (không phân biệt chữ hoa/thường). Không tự động tạo mới.</td>
                        </tr>
                        <tr>
                            <td><code>tac_gia_1</code></td>
                            <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Bắt buộc</span></td>
                            <td>Tên tác giả hiện có</td>
                            <td>Tác giả chính. Phải tồn tại trong danh mục tác giả hiện tại.</td>
                        </tr>
                        <tr>
                            <td><code>tac_gia_2</code> ... <code>tac_gia_4</code></td>
                            <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Tùy chọn</span></td>
                            <td>Tên tác giả hiện có</td>
                            <td>Đồng tác giả (nếu có). Không được trùng lặp tác giả trong cùng một cuốn sách.</td>
                        </tr>
                        <tr>
                            <td><code>nam_xuat_ban</code></td>
                            <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Tùy chọn</span></td>
                            <td>Số nguyên: 1000 &rarr; {{ now()->year }}</td>
                            <td>Năm xuất bản của ấn bản. Để trống nếu chưa xác định.</td>
                        </tr>
                        <tr>
                            <td><code>nha_xuat_ban</code></td>
                            <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Tùy chọn</span></td>
                            <td>Văn bản, tối đa 150 ký tự</td>
                            <td>Tên nhà xuất bản phát hành ấn bản.</td>
                        </tr>
                        <tr>
                            <td><code>so_luong</code></td>
                            <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Bắt buộc</span></td>
                            <td>Số nguyên: 0 &rarr; 10.000</td>
                            <td>Tổng số bản in nhập kho lưu trữ ban đầu.</td>
                        </tr>
                        <tr>
                            <td><code>mo_ta</code></td>
                            <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">Tùy chọn</span></td>
                            <td>Văn bản, tối đa 5.000 ký tự</td>
                            <td>Tóm tắt nội dung, mục lục hoặc ghi chú ấn bản.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
