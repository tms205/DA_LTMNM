@foreach (['success' => 'success', 'error' => 'danger', 'info' => 'info'] as $key => $variant)
    @if (session($key))
        <div class="alert alert-{{ $variant }} alert-dismissible fade show" role="alert">
            {{ session($key) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Đóng"></button>
        </div>
    @endif
@endforeach

@foreach (['loan', 'book_ids', 'book_ids.*', 'user_id', 'sach_id'] as $field)
    @error($field)
        <div class="alert alert-danger" role="alert">{{ $message }}</div>
    @enderror
@endforeach
