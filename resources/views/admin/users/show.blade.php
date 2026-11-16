@extends('layouts.app')

@section('title', 'Hồ sơ độc giả: ' . $user->name)

@section('content')
<div class="container-fluid px-0">
    <!-- Breadcrumb & Page Actions -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb" class="mb-2">
                <ol class="breadcrumb py-1 px-3 bg-white border rounded-pill shadow-xs small mb-0 d-inline-flex align-items-center">
                    <li class="breadcrumb-item">
                        <a href="{{ route('admin.users.index') }}" class="text-decoration-none d-flex align-items-center gap-1">
                            <i class="bi bi-people"></i> Quản lý độc giả
                        </a>
                    </li>
                    <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page">{{ $user->name }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="page-heading h3 mb-0">Hồ sơ lý lịch: {{ $user->name }}</h1>
                <span class="badge badge-subtle-primary font-monospace px-2.5 py-1 rounded-pill">#{{ $user->id }}</span>
            </div>
            <p class="text-muted small mb-0 mt-1">
                <i class="bi bi-calendar-check me-1"></i> Tham gia thư viện ngày: <strong>{{ $user->created_at->format('d/m/Y') }}</strong>
            </p>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Quay lại
            </a>
            @if ($lyLich['co_the_muon'])
                <a href="{{ route('admin.phieu-muons.create', ['user_id' => $user->id]) }}" class="btn btn-primary shadow-sm">
                    <i class="bi bi-journal-plus me-1"></i> Lập phiếu mượn cho độc giả này
                </a>
            @else
                <button class="btn btn-secondary" disabled title="{{ $lyLich['ly_do_khong_the_muon'] }}">
                    <i class="bi bi-slash-circle me-1"></i> Không thể mượn sách lúc này
                </button>
            @endif
        </div>
    </div>

    <!-- Reliability Credit Banner (Hồ sơ tín nhiệm & Lý lịch độc giả) -->
    <div class="card mb-4 border shadow-sm border-start border-{{ $lyLich['badge_class'] }} border-4 overflow-hidden">
        <div class="card-body p-4">
            <div class="row align-items-center gy-4">
                <!-- Status & Explanation Column -->
                <div class="col-xl-6 col-lg-5">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge badge-subtle-{{ $lyLich['badge_class'] }} fs-6 px-3 py-2 fw-semibold rounded-pill shadow-xs d-inline-flex align-items-center gap-1.5">
                            <i class="bi {{ $lyLich['icon'] }}"></i> {{ $lyLich['ten_muc_do'] }}
                        </span>
                        @if ($lyLich['co_the_muon'])
                            <span class="badge bg-success-subtle text-success border border-success-subtle px-2.5 py-1.5 rounded-pill fw-semibold small d-inline-flex align-items-center gap-1">
                                <i class="bi bi-check-circle-fill"></i> Đủ điều kiện mượn sách
                            </span>
                        @else
                            <span class="badge bg-danger text-white px-2.5 py-1.5 rounded-pill fw-bold shadow-xs small d-inline-flex align-items-center gap-1">
                                <i class="bi bi-x-circle-fill"></i> Chặn mượn sách
                            </span>
                        @endif
                    </div>
                    <p class="text-secondary mb-0 mt-2" style="font-size: 0.925rem; line-height: 1.5;">
                        {{ $lyLich['mo_ta'] }}
                    </p>
                    @if (!$lyLich['co_the_muon'])
                        <div class="alert alert-danger border-0 py-2.5 px-3 rounded-3 small mb-0 mt-3 d-flex align-items-start gap-2">
                            <i class="bi bi-exclamation-octagon-fill text-danger fs-5 flex-shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Lý do hạn chế:</strong> {{ $lyLich['ly_do_khong_the_muon'] }}
                            </div>
                        </div>
                    @endif
                </div>

                <!-- KPI Tiles Column -->
                <div class="col-xl-6 col-lg-7">
                    <div class="row g-2 text-center">
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3 border h-100 transition-all hover-elevation">
                                <div class="text-primary mb-1"><i class="bi bi-journal-bookmark-fill fs-5"></i></div>
                                <div class="small text-muted fw-semibold" style="font-size: 0.75rem;">Tổng mượn</div>
                                <div class="h4 fw-bold text-dark mb-0">{{ $lyLich['thong_ke']['tongMuon'] }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3 border h-100 transition-all hover-elevation">
                                <div class="text-success mb-1"><i class="bi bi-book-half fs-5"></i></div>
                                <div class="small text-muted fw-semibold" style="font-size: 0.75rem;">Đang giữ</div>
                                <div class="h4 fw-bold text-success mb-0">{{ $lyLich['thong_ke']['dangGiu'] }}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-3 border h-100 transition-all hover-elevation">
                                <div class="text-danger mb-1"><i class="bi bi-clock-history fs-5"></i></div>
                                <div class="small text-muted fw-semibold" style="font-size: 0.75rem;">Quá hạn</div>
                                <div class="h4 fw-bold @if($lyLich['thong_ke']['quaHan'] > 0) text-danger @else text-muted @endif mb-0">
                                    {{ $lyLich['thong_ke']['quaHan'] }}
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 bg-light rounded-3 border h-100 d-flex align-items-center justify-content-between px-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="stat-icon-sm stat-icon-danger rounded-circle p-2 bg-danger-subtle text-danger">
                                        <i class="bi bi-exclamation-triangle-fill"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="small text-muted" style="font-size: 0.725rem;">Số lần bị phạt</div>
                                        <div class="fw-bold text-danger">{{ $lyLich['thong_ke']['tongLanViPham'] }} lần</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2.5 bg-light rounded-3 border h-100 d-flex align-items-center justify-content-between px-3">
                                <div class="d-flex align-items-center gap-2">
                                    <div class="stat-icon-sm stat-icon-danger rounded-circle p-2 bg-danger-subtle text-danger">
                                        <i class="bi bi-cash-coin"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="small text-muted" style="font-size: 0.725rem;">Tiền phạt còn nợ</div>
                                        <div class="fw-bold text-danger">{{ number_format($lyLich['thong_ke']['tienPhatNo'], 0, ',', '.') }} đ</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content 2-Column Grid -->
    <div class="row g-4">
        <!-- Left Column: Personal info & Librarian notes form -->
        <div class="col-lg-4">
            <!-- Personal Info Card -->
            <div class="card border shadow-sm mb-4">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex align-items-center justify-content-between">
                    <span class="fw-bold text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-person-badge text-primary"></i> Thông tin độc giả
                    </span>
                    <span class="badge bg-light text-secondary border font-monospace">ID: #{{ $user->id }}</span>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-3 mb-4">
                        @php
                            $avatarColorList = ['#0d9488', '#0284c7', '#6366f1', '#8b5cf6', '#d97706', '#059669'];
                            $avatarColor = $avatarColorList[$user->id % count($avatarColorList)];
                        @endphp
                        <div class="user-avatar text-white fw-bold shadow-sm flex-shrink-0" style="width: 3.5rem; height: 3.5rem; font-size: 1.4rem; background: {{ $avatarColor }}; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">{{ $user->name }}</h5>
                            <span class="badge badge-subtle-primary small mt-1">Độc giả thư viện</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-3 small text-secondary">
                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle bg-light border p-1 text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                <i class="bi bi-envelope"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.725rem;">Hộp thư điện tử</div>
                                <div class="fw-semibold text-dark text-break">{{ $user->email }}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle bg-light border p-1 text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                <i class="bi bi-telephone"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.725rem;">Số điện thoại</div>
                                <div class="fw-semibold text-dark font-monospace">{{ $user->so_dien_thoai ?: 'Chưa cập nhật SĐT' }}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle bg-light border p-1 text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                <i class="bi bi-geo-alt"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.725rem;">Địa chỉ liên hệ</div>
                                <div class="fw-semibold text-dark text-break">{{ $user->dia_chi ?: 'Chưa cập nhật địa chỉ' }}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle bg-light border p-1 text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                <i class="bi bi-calendar3"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.725rem;">Ngày sinh</div>
                                <div class="fw-semibold text-dark">{{ $user->ngay_sinh ? $user->ngay_sinh->format('d/m/Y') : 'Chưa cập nhật ngày sinh' }}</div>
                            </div>
                        </div>

                        <div class="d-flex align-items-start gap-2.5">
                            <div class="rounded-circle bg-light border p-1 text-primary d-flex align-items-center justify-content-center" style="width: 28px; height: 28px;">
                                <i class="bi bi-shield-lock"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted" style="font-size: 0.725rem;">Bảo mật 2 lớp (2FA)</div>
                                <div class="mt-0.5">
                                    @if ($user->hasGoogle2Fa())
                                        <span class="badge badge-subtle-success small">Đã bật 2FA Google</span>
                                    @else
                                        <span class="badge badge-subtle-neutral small">Chưa kích hoạt</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Librarian Notes & Permission Settings Card -->
            <div class="card border shadow-sm">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <span class="fw-bold text-dark d-flex align-items-center gap-2">
                        <i class="bi bi-clipboard2-check text-warning"></i> Chú ý &amp; Quyền hạn thủ thư
                    </span>
                </div>
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('admin.users.update-note', $user) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="ghi_chu_thu_thu" class="form-label small fw-semibold text-dark">
                                Ghi chú lưu ý về độc giả này:
                            </label>
                            <textarea name="ghi_chu_thu_thu" 
                                      id="ghi_chu_thu_thu" 
                                      rows="4" 
                                      class="form-control small" 
                                      placeholder="Ví dụ: Độc giả tích cực, thường xuyên đọc sách nghiên cứu; từng làm rách bìa cuốn sách...">{{ old('ghi_chu_thu_thu', $user->ghi_chu_thu_thu) }}</textarea>
                            <div class="form-text small text-muted">Ghi chú nội bộ giữa các thủ thư, độc giả không nhìn thấy.</div>
                        </div>

                        <hr class="my-3">

                        <div class="mb-3 p-3 rounded-2 bg-light border">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" 
                                       type="checkbox" 
                                       role="switch" 
                                       name="khoa_muon_sach" 
                                       value="1" 
                                       id="switchKhoaMuon" 
                                       @checked(old('khoa_muon_sach', $user->khoa_muon_sach))
                                       onchange="document.getElementById('khungLyDoKhoa').style.display = this.checked ? 'block' : 'none';">
                                <label class="form-check-label fw-semibold text-danger" for="switchKhoaMuon">
                                    Khóa quyền mượn sách của độc giả
                                </label>
                            </div>
                            <div class="small text-muted mt-1 ps-4" style="font-size: 0.75rem;">
                                Khi bật, hệ thống sẽ từ chối mọi yêu cầu tạo phiếu mượn mới của độc giả này.
                            </div>
                        </div>

                        <div class="mb-3" id="khungLyDoKhoa" style="display: {{ old('khoa_muon_sach', $user->khoa_muon_sach) ? 'block' : 'none' }};">
                            <label for="ly_do_khoa" class="form-label small fw-semibold text-dark">Lý do khóa quyền mượn:</label>
                            <input type="text" 
                                   name="ly_do_khoa" 
                                   id="ly_do_khoa" 
                                   class="form-control small" 
                                   value="{{ old('ly_do_khoa', $user->ly_do_khoa) }}" 
                                   placeholder="Ví dụ: Chưa hoàn trả sách đã mượn nhiều tháng">
                        </div>

                        <button type="submit" class="btn btn-primary w-100 shadow-sm">
                            <i class="bi bi-save me-1"></i> Lưu ghi chú &amp; Quyền hạn
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Loan History & Penalty Tickets Tabs -->
        <div class="col-lg-8">
            <div class="card border shadow-sm">
                <div class="card-header bg-white pt-3 pb-0 px-4 border-bottom">
                    <ul class="nav nav-tabs card-header-tabs" id="userRecordTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active fw-semibold d-flex align-items-center gap-1.5" id="loans-tab" data-bs-toggle="tab" data-bs-target="#loans-tab-pane" type="button" role="tab">
                                <i class="bi bi-clock-history text-primary"></i> Lịch sử mượn sách
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill ms-1">{{ $user->phieuMuons->count() }}</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link fw-semibold text-danger d-flex align-items-center gap-1.5" id="fines-tab" data-bs-toggle="tab" data-bs-target="#fines-tab-pane" type="button" role="tab">
                                <i class="bi bi-cash-coin"></i> Phiếu phạt vi phạm
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill ms-1">{{ $user->phieuPhats->count() }}</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="card-body p-0">
                    <div class="tab-content" id="userRecordTabsContent">
                        <!-- Tab 1: Borrowing History -->
                        <div class="tab-pane fade show active" id="loans-tab-pane" role="tabpanel" tabindex="0">
                            <div class="table-responsive">
                                <table class="table table-modern table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 70px;">Mã</th>
                                            <th>Cuốn sách</th>
                                            <th>Ngày mượn</th>
                                            <th>Hạn trả</th>
                                            <th>Ngày trả</th>
                                            <th>Trạng thái</th>
                                            <th class="text-end">Chi tiết</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($user->phieuMuons as $pm)
                                            <tr>
                                                <td><span class="font-monospace fw-bold text-dark">#PM-{{ $pm->id }}</span></td>
                                                <td>
                                                    <a href="{{ route('admin.saches.show', $pm->sach) }}" class="fw-semibold text-dark text-decoration-none hover-primary">
                                                        {{ $pm->sach->ten_sach ?? 'Không xác định' }}
                                                    </a>
                                                </td>
                                                <td>{{ $pm->ngay_muon?->format('d/m/Y') ?? '—' }}</td>
                                                <td>
                                                    <span class="{{ $pm->trangThaiHienThi() === 'qua_han' ? 'text-danger fw-bold' : '' }}">
                                                        {{ $pm->ngay_tra_du_kien?->format('d/m/Y') ?? '—' }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if ($pm->ngay_tra_thuc_te)
                                                        <span class="text-success fw-semibold">{{ $pm->ngay_tra_thuc_te->format('d/m/Y') }}</span>
                                                    @else
                                                        <span class="text-muted">—</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <x-loan-status :phieu-muon="$pm" />
                                                </td>
                                                <td class="text-end">
                                                    <a href="{{ route('admin.phieu-muons.show', $pm) }}" class="btn btn-sm btn-outline-secondary py-1 px-2.5 rounded-pill" title="Xem chi tiết phiếu mượn">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-5 text-muted">
                                                    <div class="empty-state">
                                                        <i class="bi bi-journal-x fs-1 text-muted d-block mb-2"></i>
                                                        <div class="fw-semibold">Độc giả chưa từng mượn cuốn sách nào.</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Tab 2: Penalty Tickets -->
                        <div class="tab-pane fade" id="fines-tab-pane" role="tabpanel" tabindex="0">
                            <div class="table-responsive">
                                <table class="table table-modern table-hover align-middle mb-0 small">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 80px;">Mã phạt</th>
                                            <th>Sách mượn vi phạm</th>
                                            <th>Số ngày trễ</th>
                                            <th>Tiền phạt</th>
                                            <th>Trạng thái</th>
                                            <th>Ngày nộp</th>
                                            <th class="text-end">Chi tiết</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($user->phieuPhats as $pp)
                                            <tr>
                                                <td><span class="font-monospace fw-bold text-danger">#PP-{{ $pp->id }}</span></td>
                                                <td>
                                                    <span class="fw-semibold text-dark">{{ $pp->phieuMuon->sach->ten_sach ?? '' }}</span>
                                                </td>
                                                <td>
                                                    <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-0.5">{{ $pp->so_ngay_qua_han }} ngày</span>
                                                </td>
                                                <td class="fw-bold text-danger">
                                                    {{ number_format($pp->tong_tien_phat, 0, ',', '.') }} đ
                                                </td>
                                                <td>
                                                    @if ($pp->isDaNop())
                                                        <span class="badge badge-subtle-success rounded-pill px-2.5 py-1">Đã nộp phạt</span>
                                                    @else
                                                        <span class="badge badge-subtle-danger rounded-pill px-2.5 py-1">Chưa nộp tiền</span>
                                                    @endif
                                                </td>
                                                <td>{{ $pp->ngay_nop ? $pp->ngay_nop->format('d/m/Y') : '—' }}</td>
                                                <td class="text-end">
                                                    <a href="{{ route('admin.phieu-phats.show', $pp) }}" class="btn btn-sm btn-outline-secondary py-1 px-2.5 rounded-pill" title="Xem chi tiết phiếu phạt">
                                                        <i class="bi bi-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="7" class="text-center py-5 text-muted">
                                                    <div class="empty-state">
                                                        <i class="bi bi-shield-check text-success fs-1 d-block mb-2"></i>
                                                        <div class="fw-semibold text-dark">Độc giả chưa từng có phiếu phạt nào!</div>
                                                        <div class="small text-muted">Lịch sử mượn trả của độc giả hoàn toàn trong sạch.</div>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
