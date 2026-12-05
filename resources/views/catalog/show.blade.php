@extends('layouts.app')

@section('title', $sach->ten_sach)

@section('content')
<div class="{{ Auth::check() ? 'container-fluid px-0' : 'container py-4' }}">
    <!-- Breadcrumb Navigation -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb mb-0 py-2 px-3 bg-white border rounded-2 shadow-sm small">
            <li class="breadcrumb-item">
                <a href="{{ route('catalog.index') }}" class="text-decoration-none d-flex align-items-center gap-1">
                    <i class="bi bi-house-door"></i> Kho sách
                </a>
            </li>
            <li class="breadcrumb-item active text-truncate" aria-current="page" style="max-width: 400px;">
                {{ $sach->ten_sach }}
            </li>
        </ol>
    </nav>

    <!-- Main Showcase Card (Gentelella x_panel) -->
    <div class="card overflow-hidden">
        <div class="row g-0">
            <!-- Book Cover Column -->
            <div class="col-md-5 col-lg-4 bg-light d-flex flex-column align-items-center justify-content-center p-4 p-lg-5 border-end">
                <div class="position-relative w-100" style="max-width: 280px;">
                    <div class="book-preview rounded-2 overflow-hidden border" data-book-preview>
                        <div data-book-flat><x-book-cover :sach="$sach" class="w-100" /></div>
                        <div id="book-3d-viewer" data-cover-url="{{ $sach->hinh_anh_url ?? '' }}"
                             data-title="{{ $sach->ten_sach }}" data-author="{{ $sach->tacGias->pluck('ten_tac_gia')->join(', ') }}"
                             data-tone="{{ ($sach->id % 3) + 1 }}" hidden></div>
                    </div>
                    <div class="book-preview-actions mt-2" hidden>
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-book-toggle aria-controls="book-3d-viewer" aria-pressed="false">Xem 3D</button>
                        <div class="stage-buttons" role="group" aria-label="Điều khiển bìa sách" hidden>
                            <button type="button" data-book-action="out" aria-label="Thu nhỏ sách"><i class="bi bi-dash" aria-hidden="true"></i></button>
                            <button type="button" data-book-action="in" aria-label="Phóng to sách"><i class="bi bi-plus" aria-hidden="true"></i></button>
                            <button type="button" data-book-action="reset" aria-label="Đặt lại góc nhìn sách"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button>
                        </div>
                    </div>
                    <p class="text-muted small mt-2 mb-0" data-book-message role="status" hidden></p>
                    
                    <div class="mt-4 p-3 bg-white rounded-2 border text-center shadow-sm">
                        <div class="small text-muted mb-1">Tình trạng sách trong kho</div>
                        @if ($sach->so_luong_con_lai > 0)
                            <div class="badge badge-subtle-success rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                                <span class="status-dot bg-success"></span>
                                <span>Còn <strong>{{ $sach->so_luong_con_lai }}</strong> / {{ $sach->so_luong }} cuốn khả dụng</span>
                            </div>
                        @else
                            <div class="badge badge-subtle-danger rounded-pill px-3 py-2 fw-semibold d-inline-flex align-items-center gap-2">
                                <span class="status-dot bg-danger"></span>
                                <span>Tạm thời hết sách (0 / {{ $sach->so_luong }})</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Book Information Column -->
            <div class="col-md-7 col-lg-8">
                <div class="card-body p-4 p-lg-5 d-flex flex-column h-100">
                    <div class="mb-3">
                        <span class="badge badge-subtle-primary rounded-pill px-3 py-1 fw-semibold small">
                            <i class="bi bi-tag-fill me-1"></i> {{ $sach->theLoai->ten_the_loai }}
                        </span>
                    </div>

                    <h1 class="page-heading h3 mb-3 text-dark">{{ $sach->ten_sach }}</h1>

                    <div class="d-flex align-items-center gap-2 mb-4">
                        <span class="text-muted small">Tác giả:</span>
                        <div class="d-flex flex-wrap gap-2">
                            @forelse ($sach->tacGias as $tacGia)
                                <span class="badge badge-subtle-neutral rounded-pill px-3 py-1 text-dark fw-semibold">
                                    <i class="bi bi-person-fill text-primary me-1"></i> {{ $tacGia->ten_tac_gia }}
                                </span>
                            @empty
                                <span class="text-muted small">Chưa rõ tác giả</span>
                            @endforelse
                        </div>
                    </div>

                    <!-- Metadata Grid -->
                    <div class="row g-3 mb-4">
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-2 border h-100">
                                <div class="small text-muted mb-1 d-flex align-items-center gap-1">
                                    <i class="bi bi-calendar-event text-primary"></i> Năm XB
                                </div>
                                <div class="fw-bold text-dark">{{ $sach->nam_xuat_ban ?: 'Chưa rõ' }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-2 border h-100">
                                <div class="small text-muted mb-1 d-flex align-items-center gap-1">
                                    <i class="bi bi-building text-info"></i> Nhà XB
                                </div>
                                <div class="fw-bold text-dark text-truncate" title="{{ $sach->nha_xuat_ban ?: 'Chưa rõ' }}">{{ $sach->nha_xuat_ban ?: 'Chưa rõ' }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-2 border h-100">
                                <div class="small text-muted mb-1 d-flex align-items-center gap-1">
                                    <i class="bi bi-collection text-warning"></i> Tổng số bản
                                </div>
                                <div class="fw-bold text-dark">{{ $sach->so_luong }} cuốn</div>
                            </div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="p-3 bg-light rounded-2 border h-100">
                                <div class="small text-muted mb-1 d-flex align-items-center gap-1">
                                    <i class="bi bi-check-circle text-success"></i> Có thể mượn
                                </div>
                                <div class="fw-bold {{ $sach->so_luong_con_lai > 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $sach->so_luong_con_lai }} cuốn
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Summary / Description -->
                    <div class="mb-4 flex-grow-1">
                        <h2 class="h6 fw-bold text-uppercase text-muted letter-spacing-1 mb-2">
                            <i class="bi bi-file-text me-1 text-primary"></i> Giới thiệu nội dung
                        </h2>
                        <div class="p-3 bg-light rounded-2 border text-secondary" style="line-height: 1.6;">
                            {{ $sach->mo_ta ?: 'Tác phẩm hiện chưa có nội dung giới thiệu tóm tắt trong hệ thống thư viện.' }}
                        </div>
                    </div>

                    <!-- Action Bar -->
                    <div class="pt-3 border-top d-flex flex-wrap gap-2">
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-primary">
                                <i class="bi bi-box-arrow-in-right me-1"></i> Đăng nhập để mượn sách
                            </a>
                        @else
                            @if (Auth::user()->isAdmin())
                                <a href="{{ route('admin.phieu-muons.create', ['sach_id' => $sach->id]) }}" class="btn btn-primary">
                                    <i class="bi bi-plus-circle me-1"></i> Lập phiếu mượn sách này
                                </a>
                                <a href="{{ route('admin.saches.edit', $sach) }}" class="btn btn-outline-secondary">
                                    <i class="bi bi-pencil me-1"></i> Chỉnh sửa thông tin
                                </a>
                            @else
                                @if ($sach->so_luong_con_lai > 0)
                                    <form action="{{ route('user.phieu-muons.store') }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="book_ids[]" value="{{ $sach->id }}">
                                        <button type="submit" class="btn btn-primary"><i class="bi bi-bookmark-plus me-1" aria-hidden="true"></i> Gửi yêu cầu mượn</button>
                                    </form>
                                @endif
                                <a href="{{ route('user.phieu-muons.index') }}" class="btn btn-outline-primary">
                                    <i class="bi bi-clock-history me-1"></i> Tủ sách của tôi
                                </a>
                            @endif
                        @endguest
                        <a href="{{ route('catalog.index') }}" class="btn btn-link text-muted ms-auto">
                            <i class="bi bi-arrow-left me-1"></i> Quay lại danh mục
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Book Reviews & Ratings (AJAX) -->
    <section class="card mt-4 book-reviews-card" id="danh-gia-sach" aria-labelledby="reviews-section-title">
        <div class="card-header py-3 px-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
            <div>
                <div class="section-label mb-1">
                    <i class="bi bi-chat-square-quote me-1" aria-hidden="true"></i> CẢM NHẬN ĐỘC GIẢ
                </div>
                <h2 id="reviews-section-title" class="h5 fw-bold text-dark mb-0">Đánh giá &amp; Nhận xét</h2>
            </div>
            <div class="review-summary-pill d-inline-flex align-items-center gap-2 px-3 py-2 rounded-3 border">
                <span class="fw-bold fs-5 text-dark" id="review-average-score">{{ number_format($ratingAverage, 1) }}</span>
                <span class="review-stars" id="review-average-stars" aria-hidden="true">
                    @for ($i = 1; $i <= 5; $i++)
                        <i class="bi {{ $i <= round($ratingAverage) ? 'bi-star-fill is-filled' : 'bi-star' }}"></i>
                    @endfor
                </span>
                <span class="small text-muted" id="review-total-count">{{ $ratingCount }} đánh giá</span>
            </div>
        </div>

        <div class="card-body p-4">
            @auth
                <form id="book-review-form"
                      action="{{ route('danh-gias.store', $sach) }}"
                      method="POST"
                      class="review-composer p-3 p-md-4 rounded-3 border mb-4"
                      data-ajax-form
                      data-current-user-id="{{ auth()->id() }}">
                    @csrf
                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 mb-3">
                        <label class="fw-semibold text-dark mb-0">
                            {{ $userReview ? 'Cập nhật đánh giá của bạn' : 'Viết đánh giá của bạn' }}
                        </label>
                        <div class="star-rating-picker" role="radiogroup" aria-label="Chọn số sao từ 1 đến 5">
                            @php
                                $selectedStars = (int) old('so_sao', $userReview?->so_sao ?? 5);
                            @endphp
                            @for ($star = 5; $star >= 1; $star--)
                                <input type="radio"
                                       id="review-star-{{ $star }}"
                                       name="so_sao"
                                       value="{{ $star }}"
                                       @checked($selectedStars === $star)>
                                <label for="review-star-{{ $star }}" title="{{ $star }} sao" aria-label="{{ $star }} sao">
                                    <i class="bi bi-star-fill" aria-hidden="true"></i>
                                </label>
                            @endfor
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="review-content" class="visually-hidden">Nội dung nhận xét</label>
                        <textarea id="review-content"
                                  name="noi_dung"
                                  rows="3"
                                  class="form-control @error('noi_dung') is-invalid @enderror"
                                  placeholder="Chia sẻ cảm nhận của bạn về nội dung, cách trình bày hoặc chất lượng cuốn sách này...">{{ old('noi_dung', $userReview?->noi_dung ?? '') }}</textarea>
                        <div id="review-form-error" class="invalid-feedback @if($errors->has('so_sao') || $errors->has('noi_dung')) d-block @else d-none @endif">
                            {{ $errors->first('so_sao') ?: $errors->first('noi_dung') }}
                        </div>
                    </div>

                    <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2">
                        <div id="review-form-feedback" class="small d-none" aria-live="polite"></div>
                        <button type="submit" id="review-submit-btn" class="btn btn-primary ms-sm-auto">
                            <i class="bi bi-send me-1" aria-hidden="true"></i>
                            <span>{{ $userReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}</span>
                        </button>
                    </div>
                </form>
            @else
                <div class="review-guest-banner p-3 rounded-3 border mb-4 d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-3">
                    <div class="small text-secondary">
                        <i class="bi bi-info-circle text-primary me-1" aria-hidden="true"></i>
                        Đăng nhập bằng tài khoản bạn đọc để gửi bình luận và chấm sao cho cuốn sách này.
                    </div>
                    <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm flex-shrink-0">
                        <i class="bi bi-box-arrow-in-right me-1" aria-hidden="true"></i> Đăng nhập
                    </a>
                </div>
            @endauth

            <div id="review-list" class="d-flex flex-column gap-3" aria-live="polite">
                @foreach ($sach->danhGias as $danhGia)
                    @include('catalog.partials.review-item', ['danhGia' => $danhGia])
                @endforeach
            </div>

            <div id="review-empty-state" class="text-center py-4 text-muted @if($ratingCount > 0) d-none @endif">
                <i class="bi bi-chat-dots fs-2 d-block mb-2" aria-hidden="true"></i>
                <p class="mb-0 small">Chưa có đánh giá nào cho cuốn sách này. Hãy là người đầu tiên chia sẻ cảm nhận!</p>
            </div>
        </div>
    </section>
</div>
@endsection
