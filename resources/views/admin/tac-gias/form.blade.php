<div class="row g-3">
    <div class="col-md-8">
        <label for="ten_tac_gia" class="form-label fw-semibold text-dark">
            Tên tác giả <span class="text-danger">*</span>
        </label>
        <div class="input-icon-group">
            <span class="input-icon"><i class="bi bi-person"></i></span>
            <input type="text"
                   id="ten_tac_gia"
                   name="ten_tac_gia"
                   value="{{ old('ten_tac_gia', $tacGia->ten_tac_gia ?? '') }}"
                   class="form-control @error('ten_tac_gia') is-invalid @enderror"
                   maxlength="150"
                   placeholder="Nhập họ và tên tác giả..."
                   required>
        </div>
        @error('ten_tac_gia')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-4">
        <label for="nam_sinh" class="form-label fw-semibold text-dark">Năm sinh</label>
        <input type="number"
               id="nam_sinh"
               name="nam_sinh"
               value="{{ old('nam_sinh', $tacGia->nam_sinh ?? '') }}"
               class="form-control @error('nam_sinh') is-invalid @enderror"
               min="1000"
               max="{{ now()->year }}"
               placeholder="VD: 1980">
        @error('nam_sinh')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="quoc_tich" class="form-label fw-semibold text-dark">Quốc tịch</label>
        <input type="text"
               id="quoc_tich"
               name="quoc_tich"
               value="{{ old('quoc_tich', $tacGia->quoc_tich ?? 'Việt Nam') }}"
               class="form-control @error('quoc_tich') is-invalid @enderror"
               maxlength="100"
               placeholder="VD: Việt Nam, Anh, Nhật Bản...">
        @error('quoc_tich')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="hinh_anh" class="form-label fw-semibold text-dark">Ảnh đại diện tác giả</label>
        <div class="d-flex flex-column flex-sm-row align-items-start gap-3 p-3 bg-light rounded-3 border">
            <div id="author-avatar-preview-container" class="flex-shrink-0">
                @if (isset($tacGia) && $tacGia->hinh_anh)
                    <img id="author-avatar-preview" src="{{ $tacGia->hinh_anh_url }}" alt="{{ $tacGia->ten_tac_gia }}" class="rounded-circle object-fit-cover border shadow-xs" width="72" height="72">
                @else
                    <div id="author-avatar-placeholder" class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-xs" style="width: 72px; height: 72px; background: linear-gradient(135deg, #1abb9c, #169f85); font-size: 1.5rem;">
                        {{ isset($tacGia) ? $tacGia->initials : '?' }}
                    </div>
                    <img id="author-avatar-preview" src="" alt="Xem trước" class="rounded-circle object-fit-cover border shadow-xs d-none" width="72" height="72">
                @endif
            </div>
            <div class="flex-grow-1">
                <input type="file"
                       id="hinh_anh"
                       name="hinh_anh"
                       accept="image/jpeg,image/png,image/webp,image/jpg"
                       class="form-control @error('hinh_anh') is-invalid @enderror">
                <div class="form-text small text-muted mt-1">
                    <i class="bi bi-info-circle me-1"></i> Định dạng: JPG, JPEG, PNG, WebP. Dung lượng tối đa: 2 MB.
                </div>
                @error('hinh_anh')
                    <div class="invalid-feedback d-block">{{ $message }}</div>
                @enderror

                @if (isset($tacGia) && $tacGia->hinh_anh)
                    <div class="form-check mt-2 pt-2 border-top">
                        <input class="form-check-input" type="checkbox" name="xoa_hinh_anh" id="xoa_hinh_anh" value="1" {{ old('xoa_hinh_anh') ? 'checked' : '' }}>
                        <label class="form-check-label text-danger small fw-semibold" for="xoa_hinh_anh">
                            <i class="bi bi-trash3 me-1"></i> Gỡ bỏ ảnh hiện tại (sử dụng avatar mặc định)
                        </label>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="col-12">
        <label for="tieu_su" class="form-label fw-semibold text-dark">Tiểu sử &amp; Sự nghiệp</label>
        <textarea id="tieu_su"
                  name="tieu_su"
                  rows="5"
                  class="form-control @error('tieu_su') is-invalid @enderror"
                  placeholder="Tóm tắt cuộc đời, phong cách sáng tác, các giải thưởng đạt được...">{{ old('tieu_su', $tacGia->tieu_su ?? '') }}</textarea>
        @error('tieu_su')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>

<div class="d-flex align-items-center gap-2 mt-4 pt-3 border-top">
    <button type="submit" class="btn btn-primary px-4 shadow-sm">
        <i class="bi bi-check-lg me-1"></i> {{ $submitLabel }}
    </button>
    <a href="{{ route('admin.tac-gias.index') }}" class="btn btn-outline-secondary">
        Hủy bỏ
    </a>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('hinh_anh');
        const preview = document.getElementById('author-avatar-preview');
        const placeholder = document.getElementById('author-avatar-placeholder');

        input?.addEventListener('change', function (e) {
            const file = e.target.files && e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function (evt) {
                    if (preview) {
                        preview.src = evt.target.result;
                        preview.classList.remove('d-none');
                    }
                    if (placeholder) {
                        placeholder.classList.add('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    });
</script>
