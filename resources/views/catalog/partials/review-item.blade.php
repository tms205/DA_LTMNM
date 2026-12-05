@php
    $canDelete = auth()->check() && (auth()->user()->isAdmin() || auth()->id() === $danhGia->user_id);
@endphp

<article class="review-item" data-review-id="{{ $danhGia->id }}" data-review-owner-id="{{ $danhGia->user_id }}">
    <div class="d-flex align-items-start justify-content-between gap-3">
        <div class="d-flex align-items-start gap-3 min-w-0">
            <x-user-avatar :user="$danhGia->user" :size="40" />
            <div class="min-w-0">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <strong class="text-dark review-author-name">{{ $danhGia->user->name }}</strong>
                    @if ($danhGia->user->isAdmin())
                        <span class="badge badge-subtle-primary rounded-pill">Thủ thư</span>
                    @endif
                    <span class="small text-muted">{{ $danhGia->created_at?->diffForHumans() ?? 'Vừa xong' }}</span>
                </div>
                <div class="review-stars mt-1" aria-label="Đánh giá {{ $danhGia->so_sao }} trên 5 sao">
                    @for ($i = 1; $i <= 5; $i++)
                        <i class="bi {{ $i <= $danhGia->so_sao ? 'bi-star-fill is-filled' : 'bi-star' }}" aria-hidden="true"></i>
                    @endfor
                </div>
            </div>
        </div>

        @if ($canDelete)
            <form action="{{ route('danh-gias.destroy', $danhGia) }}"
                  method="POST"
                  class="flex-shrink-0"
                  data-ajax-form
                  data-delete-review-form>
                @csrf
                @method('DELETE')
                <button type="submit"
                        class="btn btn-outline-danger btn-sm review-delete-btn"
                        aria-label="Xóa đánh giá"
                        title="Xóa đánh giá">
                    <i class="bi bi-trash3" aria-hidden="true"></i>
                </button>
            </form>
        @endif
    </div>

    <p class="review-body mb-0 mt-2 text-break">{{ $danhGia->noi_dung }}</p>
</article>
