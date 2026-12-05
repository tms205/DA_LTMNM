@php
    $selectedTacGiaIds = array_map('intval', (array) old('tac_gia_ids', isset($sach) ? $sach->tacGias->pluck('id')->all() : []));
    $allAuthorsData = $tacGias->map(function ($tg) {
        return [
            'id' => (int) $tg->id,
            'name' => (string) $tg->ten_tac_gia,
            'born' => $tg->nam_sinh ? (string) $tg->nam_sinh : null,
            'country' => $tg->quoc_tich ? (string) $tg->quoc_tich : null,
            'initial' => $tg->initials ?? mb_strtoupper(mb_substr($tg->ten_tac_gia, 0, 1)),
            'image' => $tg->hinh_anh_url,
        ];
    })->values();
@endphp

<div class="external-lookup-card p-3 p-md-4 rounded-3 border mb-4" id="externalBookLookupCard">
    <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-3">
        <div>
            <div class="fw-semibold text-dark d-flex align-items-center gap-2">
                <i class="bi bi-cloud-arrow-down text-primary" aria-hidden="true"></i>
                <span>Tra cứu nhanh từ Open Library API</span>
            </div>
            <div class="small text-muted">Nhập tên sách hoặc ISBN để lấy nhanh tên sách, năm xuất bản, NXB và mô tả gợi ý.</div>
        </div>
        <span class="badge badge-subtle-info rounded-pill align-self-start align-self-md-center">Open Library API</span>
    </div>

    <div class="d-flex flex-column flex-sm-row gap-2">
        <div class="input-icon-group flex-grow-1">
            <span class="input-icon"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input type="search"
                   id="externalBookQuery"
                   class="form-control"
                   placeholder="Nhập tên sách hoặc mã ISBN (VD: Clean Code, 9780132350884)..."
                   autocomplete="off">
        </div>
        <button type="button"
                id="externalBookSearchBtn"
                class="btn btn-outline-primary flex-shrink-0"
                data-lookup-url="{{ route('admin.saches.lookup-api') }}">
            <i class="bi bi-globe2 me-1" aria-hidden="true"></i> Tra cứu API
        </button>
    </div>

    <div id="externalBookStatus" class="small mt-2 d-none" aria-live="polite"></div>
    <div id="externalBookResults" class="external-lookup-results mt-3 d-none"></div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <label for="ten_sach" class="form-label fw-semibold text-dark">
            Tên sách <span class="text-danger">*</span>
        </label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-book"></i></span>
            <input type="text"
                   id="ten_sach"
                   name="ten_sach"
                   value="{{ old('ten_sach', $sach->ten_sach ?? '') }}"
                   class="form-control @error('ten_sach') is-invalid @enderror"
                   maxlength="200"
                   placeholder="Nhập tên đầu sách..."
                   required>
        </div>
        @error('ten_sach')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="the_loai_id" class="form-label fw-semibold text-dark">
            Thể loại <span class="text-danger">*</span>
        </label>
        <select id="the_loai_id" name="the_loai_id" class="form-select @error('the_loai_id') is-invalid @enderror" required>
            <option value="">-- Chọn thể loại --</option>
            @foreach ($theLoais as $theLoai)
                <option value="{{ $theLoai->id }}" @selected((int) old('the_loai_id', $sach->the_loai_id ?? 0) === $theLoai->id)>
                    {{ $theLoai->ten_the_loai }}
                </option>
            @endforeach
        </select>
        @error('the_loai_id')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <label class="form-label fw-semibold text-dark mb-0">
                Tác giả (chọn từ 1 đến tối đa 4 tác giả) <span class="text-danger">*</span>
            </label>
            <span id="authorCountBadge" class="badge bg-light text-dark border">
                Đã chọn: <strong id="authorCountText">{{ count($selectedTacGiaIds) }}</strong>/4
            </span>
        </div>

        <div class="p-3 bg-light rounded-3 border @if($errors->has('tac_gia_ids') || $errors->has('tac_gia_ids.*')) border-danger @endif">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2" id="selectedAuthorsContainer">
                @forelse ($selectedTacGiaIds as $selectedId)
                    @php $selAuthor = $tacGias->firstWhere('id', $selectedId); @endphp
                    @if ($selAuthor)
                        <div class="badge bg-white text-dark border d-inline-flex align-items-center gap-2 p-1 pe-2 rounded-pill shadow-xs author-chip" style="font-size: 0.85rem; font-weight: 500;">
                            @if ($selAuthor->hinh_anh_url)
                                <img src="{{ $selAuthor->hinh_anh_url }}" class="rounded-circle object-fit-cover" width="24" height="24" alt="{{ $selAuthor->ten_tac_gia }}">
                            @else
                                <span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold" style="width: 24px; height: 24px; background: linear-gradient(135deg, #1abb9c, #169f85); font-size: 11px;">
                                    {{ $selAuthor->initials }}
                                </span>
                            @endif
                            <span>{{ $selAuthor->ten_tac_gia }}</span>
                            <button type="button" class="btn-close btn-close-sm remove-author-chip ms-1" data-id="{{ $selAuthor->id }}" aria-label="Bỏ chọn" style="font-size: 0.65rem;"></button>
                        </div>
                    @endif
                @empty
                    <span class="text-muted small fst-italic" id="emptyAuthorPlaceholder">
                        <i class="bi bi-info-circle me-1"></i> Chưa chọn tác giả nào. Bấm nút bên dưới để chọn.
                    </span>
                @endforelse
            </div>

            <!-- Hidden inputs container for form submission -->
            <div id="authorHiddenInputsContainer">
                @foreach ($selectedTacGiaIds as $id)
                    <input type="hidden" name="tac_gia_ids[]" value="{{ $id }}">
                @endforeach
            </div>

            <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                <button type="button"
                        class="btn btn-outline-primary btn-sm px-3 shadow-xs"
                        id="openAuthorPickerBtn"
                        data-bs-toggle="modal"
                        data-bs-target="#authorPickerModal">
                    <i class="bi bi-person-plus-fill me-1"></i> Chọn tác giả...
                </button>
                <div class="small text-muted">
                    <i class="bi bi-info-circle me-1"></i> Tối thiểu 1, tối đa 4 tác giả cho mỗi đầu sách.
                </div>
            </div>
        </div>

        @if (count($selectedTacGiaIds) > 4)
            <div class="alert alert-warning py-2 px-3 small d-flex align-items-center mt-2">
                <i class="bi bi-exclamation-triangle-fill me-2 fs-5 text-warning flex-shrink-0"></i>
                <div>
                    Dữ liệu hiện tại đang có <strong>{{ count($selectedTacGiaIds) }}</strong> tác giả. Quy định mới cho phép tối đa 4 tác giả. Vui lòng bấm "Chọn tác giả" để điều chỉnh lại trước khi lưu.
                </div>
            </div>
        @endif

        @error('tac_gia_ids')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
        @error('tac_gia_ids.*')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="nam_xuat_ban" class="form-label fw-semibold text-dark">Năm xuất bản</label>
        <input type="number"
               id="nam_xuat_ban"
               name="nam_xuat_ban"
               value="{{ old('nam_xuat_ban', $sach->nam_xuat_ban ?? '') }}"
               class="form-control @error('nam_xuat_ban') is-invalid @enderror"
               min="1000"
               max="{{ now()->year }}"
               placeholder="VD: {{ now()->year }}">
        @error('nam_xuat_ban')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="nha_xuat_ban" class="form-label fw-semibold text-dark">Nhà xuất bản</label>
        <input type="text"
               id="nha_xuat_ban"
               name="nha_xuat_ban"
               value="{{ old('nha_xuat_ban', $sach->nha_xuat_ban ?? '') }}"
               class="form-control @error('nha_xuat_ban') is-invalid @enderror"
               maxlength="150"
               placeholder="VD: NXB Trẻ, NXB Giáo dục...">
        @error('nha_xuat_ban')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="so_luong" class="form-label fw-semibold text-dark">
            Tổng số lượng bản in <span class="text-danger">*</span>
        </label>
        <input type="number"
               id="so_luong"
               name="so_luong"
               value="{{ old('so_luong', $sach->so_luong ?? 0) }}"
               class="form-control @error('so_luong') is-invalid @enderror"
               min="0"
               max="10000"
               required>
        @error('so_luong')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="hinh_anh" class="form-label fw-semibold text-dark">Ảnh bìa sách</label>
        <input type="file"
               id="hinh_anh"
               name="hinh_anh"
               class="form-control @error('hinh_anh') is-invalid @enderror"
               accept="image/jpeg,image/png,image/webp">
        <div class="form-text small text-muted">Định dạng hỗ trợ: JPG, PNG hoặc WebP. Dung lượng tối đa: 2 MB.</div>
        @error('hinh_anh')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    @if (isset($sach) && $sach->hinh_anh)
        <div class="col-12">
            <div class="p-3 bg-light rounded-3 border d-inline-flex align-items-center gap-3">
                <div style="width: 60px;">
                    <x-book-cover :sach="$sach" class="rounded" />
                </div>
                <div class="small">
                    <span class="badge badge-subtle-primary mb-1">Ảnh bìa hiện tại</span>
                    <div class="text-muted">Tải lên file mới để thay thế ảnh bìa này.</div>
                </div>
            </div>
        </div>
    @endif

    <div class="col-12">
        <label for="mo_ta" class="form-label fw-semibold text-dark">Mô tả / Tóm tắt nội dung</label>
        <textarea id="mo_ta"
                  name="mo_ta"
                  rows="5"
                  class="form-control @error('mo_ta') is-invalid @enderror"
                  placeholder="Nhập nội dung tóm tắt, mục lục chính của tác phẩm...">{{ old('mo_ta', $sach->mo_ta ?? '') }}</textarea>
        @error('mo_ta')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex align-items-center gap-2 mt-4 pt-3 border-top">
    <button type="submit" class="btn btn-primary px-4 shadow-sm">
        <i class="bi bi-check-lg me-1"></i> {{ $submitLabel }}
    </button>
    <a href="{{ route('admin.saches.index') }}" class="btn btn-outline-secondary">
        Hủy bỏ
    </a>
</div>

<!-- Modal Chọn Tác Giả (Bootstrap 5) -->
<style>
    .author-picker-card {
        border: 1.5px solid #e2e8f0;
        background: #ffffff;
        border-radius: 12px;
        padding: 12px 16px;
        margin-bottom: 10px;
        cursor: pointer;
        transition: all 0.15s ease-in-out;
        display: flex;
        align-items: center;
        gap: 14px;
        user-select: none;
    }
    .author-picker-card:hover {
        border-color: #1abb9c;
        background-color: #f0fdfa;
        box-shadow: 0 4px 12px rgba(26, 187, 156, 0.08);
    }
    .author-picker-card.is-selected {
        border: 2px solid #1abb9c !important;
        background-color: rgba(26, 187, 156, 0.08) !important;
        box-shadow: 0 4px 12px rgba(26, 187, 156, 0.15);
    }
    .author-picker-card.is-disabled {
        opacity: 0.45;
        cursor: not-allowed;
        background-color: #f8fafc;
        border-color: #e2e8f0;
    }
    .author-picker-card.is-disabled:hover {
        background-color: #f8fafc;
        border-color: #e2e8f0;
        box-shadow: none;
    }
    .author-custom-checkbox {
        width: 26px;
        height: 26px;
        min-width: 26px;
        border-radius: 7px;
        border: 2px solid #cbd5e1;
        background: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.15s ease;
        color: transparent;
    }
    .author-picker-card:hover .author-custom-checkbox {
        border-color: #1abb9c;
    }
    .author-picker-card.is-selected .author-custom-checkbox {
        background: linear-gradient(135deg, #1abb9c, #169f85);
        border-color: #169f85;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(26, 187, 156, 0.35);
    }
    .author-picker-card.is-disabled .author-custom-checkbox {
        border-color: #cbd5e1;
        background: #e2e8f0;
    }

    [data-theme="dark"] .author-picker-card {
        background: var(--bg-surface-elevated);
        border-color: var(--border-light);
    }
    [data-theme="dark"] .author-picker-card:hover {
        background: var(--bg-surface-muted);
        border-color: var(--primary-accent);
        box-shadow: 0 4px 12px rgba(94, 212, 195, 0.14);
    }
    [data-theme="dark"] .author-picker-card.is-selected {
        background: var(--primary-accent-soft) !important;
        border-color: var(--primary-accent) !important;
        box-shadow: 0 4px 12px rgba(94, 212, 195, 0.18);
    }
    [data-theme="dark"] .author-picker-card.is-disabled {
        background: var(--bg-surface-subtle);
        border-color: var(--border-subtle);
        opacity: 0.45;
    }
    [data-theme="dark"] .author-custom-checkbox {
        background: var(--bg-surface);
        border-color: var(--border-input);
    }
    [data-theme="dark"] .author-picker-card:hover .author-custom-checkbox {
        border-color: var(--primary-accent);
    }
    [data-theme="dark"] .author-picker-card.is-selected .author-custom-checkbox {
        background: var(--primary-accent);
        border-color: var(--primary-accent);
        color: var(--on-accent);
        box-shadow: 0 2px 6px rgba(94, 212, 195, 0.28);
    }
    [data-theme="dark"] .author-picker-card.is-disabled .author-custom-checkbox {
        background: var(--bg-surface-subtle);
        border-color: var(--border-subtle);
    }
    [data-theme="dark"] #authorPickerModal .author-country-badge {
        background-color: var(--bg-surface-subtle) !important;
        color: var(--text-secondary) !important;
        border-color: var(--border-light) !important;
    }
    [data-theme="dark"] #modalAuthorCounterBadge.bg-primary {
        background-color: var(--primary-accent) !important;
        color: var(--on-accent) !important;
    }
    [data-theme="dark"] #modalAuthorCounterBadge.bg-warning {
        color: var(--on-accent) !important;
    }
    [data-theme="dark"] #modalLimitBanner {
        background-color: var(--status-warning-soft);
        border-color: var(--status-warning-border);
        color: var(--status-warning-text);
    }
    [data-theme="dark"] #authorPickerModal .modal-body {
        background-color: var(--bg-surface);
    }
</style>

<div class="modal fade" id="authorPickerModal" tabindex="-1" aria-labelledby="authorPickerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light py-3 px-4 border-bottom">
                <div>
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2 mb-1" id="authorPickerModalLabel">
                        <i class="bi bi-people-fill text-primary"></i> Chọn tác giả cho đầu sách
                    </h5>
                    <p class="text-muted small mb-0">Nhấp vào từng tác giả để chọn hoặc bỏ chọn (chọn từ 1 đến tối đa 4 tác giả).</p>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <span id="modalAuthorCounterBadge" class="badge rounded-pill bg-primary px-3 py-2 fw-semibold">
                        <span id="modalSelectedCount">0</span>/4 đã chọn
                    </span>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
            </div>

            <div class="modal-body p-3 p-md-4">
                <!-- Search input -->
                <div class="input-icon-group mb-3">
                    <span class="input-icon"><i class="bi bi-search"></i></span>
                    <input type="search"
                           id="modalAuthorSearchInput"
                           class="form-control"
                           placeholder="Nhập tên tác giả, năm sinh hoặc quốc tịch để lọc nhanh..."
                           autocomplete="off">
                </div>

                <!-- Limit Warning Banner -->
                <div id="modalLimitBanner" class="alert alert-warning py-2 px-3 small d-none align-items-center mb-3">
                    <i class="bi bi-exclamation-circle-fill me-2 fs-6 text-warning flex-shrink-0"></i>
                    <div>Bạn đã chọn tối đa <strong>4 tác giả</strong>. Để chọn tác giả khác, vui lòng nhấp bỏ chọn một người trước.</div>
                </div>

                <!-- Author Items List -->
                <div class="overflow-auto pe-1" id="modalAuthorList" style="max-height: 400px;">
                    @foreach ($tacGias as $tg)
                        <div class="author-picker-card"
                             data-author-id="{{ $tg->id }}"
                             data-author-name="{{ mb_strtolower($tg->ten_tac_gia) }}"
                             data-author-country="{{ mb_strtolower($tg->quoc_tich ?? '') }}"
                             data-author-born="{{ $tg->nam_sinh ?? '' }}"
                             role="button"
                             tabindex="0">
                            <div class="author-custom-checkbox flex-shrink-0">
                                <i class="bi bi-check-lg fw-bold" style="font-size: 1.1rem;"></i>
                            </div>
                            <div class="flex-shrink-0">
                                <x-author-avatar :author="$tg" size="44" />
                            </div>
                            <div class="flex-grow-1 min-w-0">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="fw-bold text-dark author-name-label fs-6">{{ $tg->ten_tac_gia }}</span>
                                    @if ($tg->quoc_tich)
                                        <span class="badge bg-light text-muted border small author-country-badge">{{ $tg->quoc_tich }}</span>
                                    @endif
                                </div>
                                <div class="d-flex align-items-center gap-2 text-muted small mt-1">
                                    @if ($tg->nam_sinh)
                                        <span><i class="bi bi-calendar3 me-1"></i>Năm sinh: {{ $tg->nam_sinh }}</span>
                                        <span>·</span>
                                    @endif
                                    <span>Quốc tịch: {{ $tg->quoc_tich ?: 'Việt Nam' }}</span>
                                </div>
                            </div>
                            <div class="author-selected-badge d-none flex-shrink-0">
                                <span class="badge badge-subtle-success rounded-pill px-2 py-1">
                                    <i class="bi bi-check-circle-fill me-1"></i>Đã chọn
                                </span>
                            </div>
                        </div>
                    @endforeach
                </div>
                <div id="modalNoAuthorsFound" class="text-center py-4 text-muted small d-none">
                    <i class="bi bi-search me-1"></i> Không tìm thấy tác giả phù hợp với từ khóa.
                </div>
            </div>

            <div class="modal-footer bg-light py-2 px-4 border-top d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" id="modalCancelBtn">
                    <i class="bi bi-x-lg me-1"></i> Hủy
                </button>
                <button type="button" class="btn btn-primary px-4 shadow-sm" id="modalApplyBtn">
                    <i class="bi bi-check-lg me-1"></i> Áp dụng lựa chọn
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    (function () {
        function initAuthorPicker() {
            const authorsData = @json($allAuthorsData);
            const authorsMap = new Map();
            authorsData.forEach(function (author) {
                authorsMap.set(Number(author.id), author);
            });

            const initialSelected = @json($selectedTacGiaIds);
            let committedAuthorIds = new Set(initialSelected.map(Number));
            let stagingAuthorIds = new Set();
            const maxLimit = 4;

            const chipsContainer = document.getElementById('selectedAuthorsContainer');
            const hiddenInputsContainer = document.getElementById('authorHiddenInputsContainer');
            const countText = document.getElementById('authorCountText');
            const modalEl = document.getElementById('authorPickerModal');
            const searchInput = document.getElementById('modalAuthorSearchInput');
            const modalCounterBadge = document.getElementById('modalSelectedCount');
            const modalBadgeWrapper = document.getElementById('modalAuthorCounterBadge');
            const modalLimitBanner = document.getElementById('modalLimitBanner');
            const authorCards = document.querySelectorAll('.author-picker-card');
            const openPickerBtn = document.getElementById('openAuthorPickerBtn');
            const applyBtn = document.getElementById('modalApplyBtn');

            function renderChipsAndInputs() {
                if (!chipsContainer || !hiddenInputsContainer) return;

                chipsContainer.innerHTML = '';
                hiddenInputsContainer.innerHTML = '';

                if (countText) {
                    countText.textContent = committedAuthorIds.size;
                }

                if (committedAuthorIds.size === 0) {
                    chipsContainer.innerHTML = '<span class="text-muted small fst-italic" id="emptyAuthorPlaceholder"><i class="bi bi-info-circle me-1"></i> Chưa chọn tác giả nào. Bấm nút bên dưới để chọn.</span>';
                    return;
                }

                committedAuthorIds.forEach(function (id) {
                    const author = authorsMap.get(id);
                    if (!author) return;

                    // Hidden input for form submission
                    const hiddenInput = document.createElement('input');
                    hiddenInput.type = 'hidden';
                    hiddenInput.name = 'tac_gia_ids[]';
                    hiddenInput.value = id;
                    hiddenInputsContainer.appendChild(hiddenInput);

                    // Visual Chip
                    const chip = document.createElement('div');
                    chip.className = 'badge bg-white text-dark border d-inline-flex align-items-center gap-2 p-1 pe-2 rounded-pill shadow-xs author-chip';
                    chip.style.fontSize = '0.85rem';
                    chip.style.fontWeight = '500';

                    let avatarHtml = '';
                    if (author.image) {
                        avatarHtml = '<img src="' + author.image + '" class="rounded-circle object-fit-cover" width="24" height="24" alt="' + author.name + '">';
                    } else {
                        avatarHtml = '<span class="rounded-circle d-inline-flex align-items-center justify-content-center text-white fw-bold" style="width: 24px; height: 24px; background: linear-gradient(135deg, #1abb9c, #169f85); font-size: 11px;">' + (author.initial || '?') + '</span>';
                    }

                    chip.innerHTML = avatarHtml + '<span>' + author.name + '</span>' +
                        '<button type="button" class="btn-close btn-close-sm remove-author-chip ms-1" data-id="' + id + '" aria-label="Bỏ chọn" style="font-size: 0.65rem;"></button>';

                    chipsContainer.appendChild(chip);
                });
            }

            // Remove chip from main form
            chipsContainer?.addEventListener('click', function (e) {
                const btn = e.target.closest('.remove-author-chip');
                if (!btn) return;
                const authorId = Number(btn.getAttribute('data-id'));
                committedAuthorIds.delete(authorId);
                renderChipsAndInputs();
            });

            // Initial render
            renderChipsAndInputs();

            function syncModalUI() {
                const count = stagingAuthorIds.size;
                if (modalCounterBadge) {
                    modalCounterBadge.textContent = count;
                }

                if (modalBadgeWrapper) {
                    if (count >= maxLimit) {
                        modalBadgeWrapper.className = 'badge rounded-pill bg-warning text-dark px-3 py-2 fw-semibold';
                        modalBadgeWrapper.innerHTML = '<span>' + count + '</span>/4 (Tối đa)';
                    } else {
                        modalBadgeWrapper.className = 'badge rounded-pill bg-primary px-3 py-2 fw-semibold';
                        modalBadgeWrapper.innerHTML = '<span>' + count + '</span>/4 đã chọn';
                    }
                }

                const isMax = count >= maxLimit;
                if (modalLimitBanner) {
                    if (isMax) {
                        modalLimitBanner.classList.remove('d-none');
                        modalLimitBanner.classList.add('d-flex');
                    } else {
                        modalLimitBanner.classList.add('d-none');
                        modalLimitBanner.classList.remove('d-flex');
                    }
                }

                authorCards.forEach(function (card) {
                    const id = Number(card.getAttribute('data-author-id'));
                    const isSelected = stagingAuthorIds.has(id);
                    const badge = card.querySelector('.author-selected-badge');

                    if (isSelected) {
                        card.classList.add('is-selected');
                        card.classList.remove('is-disabled');
                        if (badge) badge.classList.remove('d-none');
                    } else {
                        card.classList.remove('is-selected');
                        if (badge) badge.classList.add('d-none');
                        if (isMax) {
                            card.classList.add('is-disabled');
                        } else {
                            card.classList.remove('is-disabled');
                        }
                    }
                });

                if (applyBtn) {
                    if (count > 0) {
                        applyBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Áp dụng (' + count + ' tác giả)';
                    } else {
                        applyBtn.innerHTML = '<i class="bi bi-check-lg me-1"></i> Áp dụng lựa chọn';
                    }
                }
            }

            function safelyCloseModal() {
                try {
                    if (window.bootstrap && window.bootstrap.Modal && modalEl) {
                        const inst = window.bootstrap.Modal.getInstance(modalEl);
                        if (inst) {
                            inst.hide();
                            return;
                        }
                    }
                } catch (e) {
                    // Fallback to button click
                }
                const closeBtn = modalEl ? modalEl.querySelector('[data-bs-dismiss="modal"]') : null;
                if (closeBtn) {
                    closeBtn.click();
                } else if (modalEl) {
                    modalEl.classList.remove('show');
                    modalEl.style.display = 'none';
                    document.body.classList.remove('modal-open');
                    document.querySelectorAll('.modal-backdrop').forEach(function (b) { b.remove(); });
                }
            }

            // Sync on modal open
            function handleModalOpen() {
                stagingAuthorIds = new Set(committedAuthorIds);
                syncModalUI();
                if (searchInput) {
                    searchInput.value = '';
                    filterAuthors('');
                    setTimeout(function () {
                        searchInput.focus();
                    }, 150);
                }
            }

            modalEl?.addEventListener('show.bs.modal', handleModalOpen);
            openPickerBtn?.addEventListener('click', function () {
                // In case event delegation is used
                stagingAuthorIds = new Set(committedAuthorIds);
                syncModalUI();
            });

            // Card click toggle
            authorCards.forEach(function (card) {
                card.addEventListener('click', function () {
                    const authorId = Number(card.getAttribute('data-author-id'));
                    if (stagingAuthorIds.has(authorId)) {
                        stagingAuthorIds.delete(authorId);
                    } else {
                        if (stagingAuthorIds.size >= maxLimit) {
                            // Flash warning
                            if (modalLimitBanner) {
                                modalLimitBanner.classList.remove('d-none');
                                modalLimitBanner.classList.add('d-flex');
                            }
                            return;
                        }
                        stagingAuthorIds.add(authorId);
                    }
                    syncModalUI();
                });

                card.addEventListener('keydown', function (e) {
                    if (e.key === ' ' || e.key === 'Enter') {
                        e.preventDefault();
                        card.click();
                    }
                });
            });

            // Search filtering
            function filterAuthors(query) {
                const q = (query || '').toLowerCase().trim();
                let visibleCount = 0;

                authorCards.forEach(function (card) {
                    const name = card.getAttribute('data-author-name') || '';
                    const country = card.getAttribute('data-author-country') || '';
                    const born = card.getAttribute('data-author-born') || '';

                    if (q === '' || name.includes(q) || country.includes(q) || born.includes(q)) {
                        card.classList.remove('d-none');
                        visibleCount++;
                    } else {
                        card.classList.add('d-none');
                    }
                });

                const noFound = document.getElementById('modalNoAuthorsFound');
                if (noFound) {
                    if (visibleCount === 0) {
                        noFound.classList.remove('d-none');
                    } else {
                        noFound.classList.add('d-none');
                    }
                }
            }

            searchInput?.addEventListener('input', function (e) {
                filterAuthors(e.target.value);
            });

            searchInput?.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                }
            });

            // Apply Button Action
            applyBtn?.addEventListener('click', function () {
                committedAuthorIds = new Set(stagingAuthorIds);
                renderChipsAndInputs();
                safelyCloseModal();
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAuthorPicker);
        } else {
            initAuthorPicker();
        }
    })();
</script>
