<div class="discovery-grid">
    @forelse ($saches as $sach)
        <article class="discovery-card">
            <a class="discovery-cover" href="{{ route('catalog.show', $sach) }}" tabindex="-1" aria-hidden="true">
                <x-book-cover :sach="$sach" />
            </a>
            <div class="discovery-card-body">
                <span class="discovery-category">{{ $sach->theLoai->ten_the_loai }}</span>
                <h3><a href="{{ route('catalog.show', $sach) }}">{{ $sach->ten_sach }}</a></h3>
                <p>{{ $sach->tacGias->pluck('ten_tac_gia')->join(', ') ?: 'Chưa rõ tác giả' }}</p>
                <div class="discovery-card-footer">
                    <span class="badge {{ $sach->so_luong_con_lai > 0 ? 'badge-subtle-success' : 'badge-subtle-danger' }}">
                        {{ $sach->so_luong_con_lai > 0 ? 'Còn '.$sach->so_luong_con_lai.' bản' : 'Hết sách' }}
                    </span>
                    @if ($selectingBooks)
                        @if ($sach->so_luong_con_lai > 0)
                            <label class="select-book">
                                <input class="form-check-input" type="checkbox" name="book_ids[]" value="{{ $sach->id }}" form="borrow-selection" data-book-title="{{ $sach->ten_sach }}">
                                <span>Chọn<span class="visually-hidden"> {{ $sach->ten_sach }}</span></span>
                            </label>
                        @endif
                    @else
                        <a href="{{ route('catalog.show', $sach) }}" class="book-detail-link" aria-label="Xem {{ $sach->ten_sach }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>
                    @endif
                </div>
            </div>
        </article>
    @empty
        <div class="workspace-panel catalog-empty">
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-journal-x" aria-hidden="true"></i></div>
                <h3 class="h5">Không tìm thấy sách phù hợp</h3>
                <p class="text-muted">Thử một từ khóa khác hoặc xem tất cả thể loại.</p>
                <a href="{{ route($selectingBooks ? 'user.borrow.index' : 'catalog.index') }}" class="btn btn-outline-primary btn-sm" data-reset-catalog>Đặt lại tìm kiếm</a>
            </div>
        </div>
    @endforelse
</div>

@if ($saches->hasPages())
    <div class="mt-4">{{ $saches->links() }}</div>
@endif