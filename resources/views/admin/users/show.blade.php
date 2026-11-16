@extends('layouts.app')

@section('title', 'Hồ sơ lý lịch: ' . $user->name)
@section('breadcrumb', 'Độc giả / ' . $user->name)

@section('content')
<div class="container-fluid px-0">
    <!-- Header -->
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <div class="text-secondary small mb-1" style="font-size: 0.825rem;">Hồ sơ lý lịch độc giả</div>
            <div class="d-flex align-items-center gap-2">
                <h1 class="page-heading h3 mb-0 fw-bold text-dark">{{ $user->name }}</h1>
                <span class="text-secondary fw-normal fs-4">#{{ $user->id }}</span>
            </div>
            <div class="text-secondary small mt-1" style="font-size: 0.825rem;">
                Tham gia thư viện ngày {{ $user->created_at->format('d/m/Y') }}
            </div>
        </div>
        <div class="d-flex gap-2 align-items-center">
            <a href="{{ route('admin.users.index') }}" class="btn-clean-secondary">
                Quay lại
            </a>
            @if ($lyLich['co_the_muon'])
                <a href="{{ route('admin.phieu-muons.create', ['user_id' => $user->id]) }}" class="btn-clean-primary">
                    Lập phiếu mượn cho độc giả này
                </a>
            @else
                <button class="btn-clean-secondary" disabled title="{{ $lyLich['ly_do_khong_the_muon'] }}">
                    Không thể mượn sách lúc này
                </button>
            @endif
        </div>
    </div>

    <!-- Main Content 2-Column Grid -->
    <div class="row g-4">
        <!-- Left Column: Credit & History Tables -->
        <div class="col-lg-8">
            <!-- Card 1: Credit Assessment Card -->
            <div class="clean-card p-4 mb-4">
                <div class="mb-3">
                    @if($lyLich['co_the_muon'])
                        <span class="pill-status pill-status-success" style="font-size: 0.8125rem; padding: 4px 14px;">
                            <span class="dot"></span> {{ $lyLich['ten_muc_do'] }} · Đủ điều kiện mượn sách
                        </span>
                    @else
                        <span class="pill-status pill-status-danger" style="font-size: 0.8125rem; padding: 4px 14px;">
                            <span class="dot"></span> {{ $lyLich['ten_muc_do'] }} · Chặn mượn sách
                        </span>
                    @endif
                </div>
                <p class="text-secondary mb-4" style="font-size: 0.875rem;">
                    {{ $lyLich['mo_ta'] }}
                </p>
                @if (!$lyLich['co_the_muon'])
                    <div class="alert alert-danger py-2.5 px-3 rounded-2 small mb-4">
                        <strong>Lý do hạn chế:</strong> {{ $lyLich['ly_do_khong_the_muon'] }}
                    </div>
                @endif

                <!-- 5 Metrics with Vertical Dividers -->
                <div class="row g-0 text-start border-top pt-3" style="border-color: #edece9 !important;">
                    <div class="col px-3 border-end" style="border-color: #edece9 !important;">
                        <div class="small text-secondary mb-1" style="font-size: 0.775rem;">Tổng mượn</div>
                        <div class="h3 fw-bold text-dark mb-0">{{ $lyLich['thong_ke']['tongMuon'] }}</div>
                    </div>
                    <div class="col px-3 border-end" style="border-color: #edece9 !important;">
                        <div class="small text-secondary mb-1" style="font-size: 0.775rem;">Đang giữ</div>
                        <div class="h3 fw-bold text-dark mb-0">{{ $lyLich['thong_ke']['dangGiu'] }}</div>
                    </div>
                    <div class="col px-3 border-end" style="border-color: #edece9 !important;">
                        <div class="small text-secondary mb-1" style="font-size: 0.775rem;">Quá hạn</div>
                        <div class="h3 fw-bold @if($lyLich['thong_ke']['quaHan'] > 0) text-danger @else text-dark @endif mb-0">{{ $lyLich['thong_ke']['quaHan'] }}</div>
                    </div>
                    <div class="col px-3 border-end" style="border-color: #edece9 !important;">
                        <div class="small text-secondary mb-1" style="font-size: 0.775rem;">Số lần bị phạt</div>
                        <div class="h3 fw-bold @if($lyLich['thong_ke']['tongLanViPham'] > 0) text-danger @else text-dark @endif mb-0">{{ $lyLich['thong_ke']['tongLanViPham'] }}</div>
                    </div>
                    <div class="col px-3">
                        <div class="small text-secondary mb-1" style="font-size: 0.775rem;">Tiền phạt còn nợ</div>
                        <div class="h3 fw-bold @if($lyLich['thong_ke']['tienPhatNo'] > 0) text-danger @else text-dark @endif mb-0">{{ number_format($lyLich['thong_ke']['tienPhatNo'], 0, ',', '.') }} đ</div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Tabs & Table Card -->
            <div class="clean-card overflow-hidden">
                <div class="clean-tabs bg-white">
                    <ul class="nav" id="userRecordTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="loans-tab" data-bs-toggle="tab" data-bs-target="#loans-tab-pane" type="button" role="tab">
                                Lịch sử mượn sách ({{ $user->phieuMuons->count() }})
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="fines-tab" data-bs-toggle="tab" data-bs-target="#fines-tab-pane" type="button" role="tab">
                                Phiếu phạt vi phạm ({{ $user->phieuPhats->count() }})
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content" id="userRecordTabsContent">
                    <!-- Tab 1: Borrowing History -->
                    <div class="tab-pane fade show active" id="loans-tab-pane" role="tabpanel" tabindex="0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" style="background: transparent;">
                                <thead>
                                    <tr style="background: #fbfbfa; border-bottom: 1px solid #edece9;">
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none; width: 85px;">Mã</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Cuốn sách</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Ngày mượn</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Hạn trả</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Ngày trả</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Trạng thái</th>
                                        <th style="padding: 12px 18px; border: none; width: 75px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($user->phieuMuons as $pm)
                                        <tr style="border-bottom: 1px solid #f3f4f6;">
                                            <td style="padding: 14px 18px; font-size: 0.85rem;" class="font-monospace text-dark fw-bold">
                                                PM-{{ $pm->id }}
                                            </td>
                                            <td style="padding: 14px 18px;">
                                                <a href="{{ route('admin.saches.show', $pm->sach) }}" class="fw-bold text-dark text-decoration-none d-block" style="font-size: 0.875rem;">
                                                    {{ $pm->sach->ten_sach ?? 'Không xác định' }}
                                                </a>
                                            </td>
                                            <td style="padding: 14px 18px; font-size: 0.85rem;" class="text-secondary">
                                                {{ $pm->ngay_muon?->format('d/m/Y') ?? '—' }}
                                            </td>
                                            <td style="padding: 14px 18px; font-size: 0.85rem;" class="text-secondary">
                                                {{ $pm->ngay_tra_du_kien?->format('d/m/Y') ?? '—' }}
                                            </td>
                                            <td style="padding: 14px 18px; font-size: 0.85rem;" class="text-secondary">
                                                {{ $pm->ngay_tra_thuc_te?->format('d/m/Y') ?: '—' }}
                                            </td>
                                            <td style="padding: 14px 18px;">
                                                @if($pm->trangThaiHienThi() === 'dang_muon')
                                                    <span class="pill-status pill-status-info"><span class="dot"></span> Đang mượn</span>
                                                @elseif($pm->trangThaiHienThi() === 'da_tra')
                                                    <span class="pill-status pill-status-success"><span class="dot"></span> Đã trả</span>
                                                @elseif($pm->trangThaiHienThi() === 'qua_han')
                                                    <span class="pill-status pill-status-danger"><span class="dot"></span> Quá hạn</span>
                                                @else
                                                    <x-loan-status :phieu-muon="$pm" />
                                                @endif
                                            </td>
                                            <td style="padding: 14px 18px;" class="text-end">
                                                <a href="{{ route('admin.phieu-muons.show', $pm) }}" class="btn-clean-secondary btn-clean-sm" title="Xem chi tiết">
                                                    Xem
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">
                                                Độc giả chưa từng mượn cuốn sách nào.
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
                            <table class="table align-middle mb-0" style="background: transparent;">
                                <thead>
                                    <tr style="background: #fbfbfa; border-bottom: 1px solid #edece9;">
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Mã phạt</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Sách vi phạm</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Số ngày trễ</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Tiền phạt</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Trạng thái</th>
                                        <th style="padding: 12px 18px; font-weight: 600; color: #4b5563; font-size: 0.8rem; border: none;">Ngày nộp</th>
                                        <th style="padding: 12px 18px; border: none; width: 75px;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($user->phieuPhats as $pp)
                                        <tr style="border-bottom: 1px solid #f3f4f6;">
                                            <td style="padding: 14px 18px; font-size: 0.85rem;" class="font-monospace text-danger fw-bold">#PP-{{ $pp->id }}</td>
                                            <td style="padding: 14px 18px;" class="fw-semibold text-dark">{{ $pp->phieuMuon->sach->ten_sach ?? '' }}</td>
                                            <td style="padding: 14px 18px;"><span class="pill-status pill-status-danger">{{ $pp->so_ngay_qua_han }} ngày</span></td>
                                            <td style="padding: 14px 18px;" class="fw-bold text-danger">{{ number_format($pp->tong_tien_phat, 0, ',', '.') }} đ</td>
                                            <td style="padding: 14px 18px;">
                                                @if ($pp->isDaNop())
                                                    <span class="pill-status pill-status-success"><span class="dot"></span> Đã nộp phạt</span>
                                                @else
                                                    <span class="pill-status pill-status-danger"><span class="dot"></span> Chưa nộp</span>
                                                @endif
                                            </td>
                                            <td style="padding: 14px 18px;" class="text-secondary">{{ $pp->ngay_nop ? $pp->ngay_nop->format('d/m/Y') : '—' }}</td>
                                            <td style="padding: 14px 18px;" class="text-end">
                                                <a href="{{ route('admin.phieu-phats.show', $pp) }}" class="btn-clean-secondary btn-clean-sm">
                                                    Xem
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center py-5 text-muted">
                                                Độc giả chưa từng có phiếu phạt nào!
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

        <!-- Right Column: Personal info & Notes -->
        <div class="col-lg-4">
            <!-- Personal Info Card -->
            <div class="clean-card p-4 mb-4">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="clean-avatar" style="width: 44px; height: 44px; font-size: 1.15rem;">
                        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                    </div>
                    <div>
                        <h6 class="fw-bold text-dark mb-0" style="font-size: 1.05rem;">{{ $user->name }}</h6>
                        <span class="text-secondary small">Độc giả thư viện</span>
                    </div>
                </div>

                <div class="d-flex flex-column gap-3">
                    <div>
                        <div class="text-secondary small mb-0.5" style="font-size: 0.775rem;">Email</div>
                        <div class="text-dark fw-medium text-break" style="font-size: 0.9rem;">{{ $user->email }}</div>
                    </div>
                    <div>
                        <div class="text-secondary small mb-0.5" style="font-size: 0.775rem;">Số điện thoại</div>
                        <div class="text-dark fw-medium font-monospace" style="font-size: 0.9rem;">{{ $user->so_dien_thoai ?: 'Chưa cập nhật' }}</div>
                    </div>
                    <div>
                        <div class="text-secondary small mb-0.5" style="font-size: 0.775rem;">Địa chỉ</div>
                        <div class="text-dark fw-medium text-break" style="font-size: 0.875rem;">{{ $user->dia_chi ?: 'Chưa cập nhật' }}</div>
                    </div>
                    <div>
                        <div class="text-secondary small mb-0.5" style="font-size: 0.775rem;">Ngày sinh</div>
                        <div class="text-dark fw-medium" style="font-size: 0.875rem;">{{ $user->ngay_sinh ? $user->ngay_sinh->format('d/m/Y') : 'Chưa cập nhật' }}</div>
                    </div>
                    <div>
                        <div class="text-secondary small mb-1" style="font-size: 0.775rem;">Bảo mật 2 lớp</div>
                        <div>
                            @if ($user->hasGoogle2Fa())
                                <span class="pill-status pill-status-success">
                                    <span class="dot"></span> Đã bật - Google
                                </span>
                            @else
                                <span class="pill-status pill-status-neutral">
                                    <span class="dot"></span> Chưa bật
                                </span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- Librarian Notes & Permissions Card -->
            <div class="clean-card p-4">
                <h6 class="fw-bold text-dark mb-1">Ghi chú &amp; quyền hạn</h6>
                <div class="text-secondary small mb-3" style="font-size: 0.8rem;">Ghi chú nội bộ (độc giả không nhìn thấy)</div>

                <form method="POST" action="{{ route('admin.users.update-note', $user) }}">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <textarea name="ghi_chu_thu_thu" 
                                  id="ghi_chu_thu_thu" 
                                  rows="4" 
                                  class="form-control" 
                                  style="border-radius: 8px; border-color: #e5e7eb; font-size: 0.875rem; padding: 12px;"
                                  placeholder="Ví dụ: Độc giả tích cực, thường xuyên đọc sách nghiên cứu.">{{ old('ghi_chu_thu_thu', $user->ghi_chu_thu_thu) }}</textarea>
                    </div>

                    <div class="mb-3">
                        <div class="form-check form-switch d-flex align-items-start gap-2 ps-0 mb-1">
                            <input class="form-check-input ms-0 me-2 mt-1" 
                                   type="checkbox" 
                                   role="switch" 
                                   name="khoa_muon_sach" 
                                   value="1" 
                                   id="switchKhoaMuon" 
                                   style="width: 2.25rem; height: 1.25rem; cursor: pointer;"
                                   @checked(old('khoa_muon_sach', $user->khoa_muon_sach))
                                   onchange="document.getElementById('khungLyDoKhoa').style.display = this.checked ? 'block' : 'none';">
                            <div>
                                <label class="form-check-label fw-bold text-dark d-block mb-0" for="switchKhoaMuon" style="cursor: pointer; font-size: 0.875rem;">
                                    Khóa quyền mượn sách
                                </label>
                                <div class="text-secondary small" style="font-size: 0.775rem;">
                                    Khi bật, hệ thống từ chối mọi yêu cầu tạo phiếu mượn mới của độc giả này.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3" id="khungLyDoKhoa" style="display: {{ old('khoa_muon_sach', $user->khoa_muon_sach) ? 'block' : 'none' }};">
                        <label for="ly_do_khoa" class="form-label small fw-semibold text-dark">Lý do khóa quyền mượn:</label>
                        <input type="text" 
                               name="ly_do_khoa" 
                               id="ly_do_khoa" 
                               class="form-control" 
                               style="border-radius: 8px; font-size: 0.85rem;"
                               value="{{ old('ly_do_khoa', $user->ly_do_khoa) }}" 
                               placeholder="Ví dụ: Chưa hoàn trả sách đã mượn nhiều tháng">
                    </div>

                    <button type="submit" class="btn-clean-primary w-100" style="padding: 10px;">
                        Lưu ghi chú &amp; quyền hạn
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
