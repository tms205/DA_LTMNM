@extends('layouts.app')

@section('title', 'Cấu hình hệ thống')

@section('content')
<div class="settings-workspace">
    <header class="workspace-heading">
        <span class="library-eyebrow">VẬN HÀNH THƯ VIỆN</span>
        <h1>Cấu hình hệ thống</h1>
        <p>Quản lý trạng thái phục vụ và thời hạn mượn mặc định.</p>
    </header>

    <form method="POST" action="{{ route('admin.library-settings.update') }}" class="d-grid gap-3">
        @csrf
        @method('PUT')
        <section class="workspace-panel">
            <div class="workspace-panel-heading">
                <span class="panel-icon"><i class="bi bi-tools" aria-hidden="true"></i></span>
                <div><h2>Chế độ bảo trì</h2><p>Tạm khóa truy cập và thao tác của độc giả. Quản trị viên vẫn có thể đăng nhập và làm việc.</p></div>
                <span class="badge {{ $settings->maintenance_enabled ? 'badge-subtle-warning' : 'badge-subtle-success' }}">{{ $settings->maintenance_enabled ? 'Đang bảo trì' : 'Đang hoạt động' }}</span>
            </div>
            <input type="hidden" name="maintenance_enabled" value="0">
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" role="switch" name="maintenance_enabled" id="maintenance_enabled" value="1" @checked(old('maintenance_enabled', $settings->maintenance_enabled))>
                <label class="form-check-label fw-semibold" for="maintenance_enabled">Bật chế độ bảo trì</label>
            </div>
            <label class="form-label" for="maintenance_message">Thông báo cho độc giả</label>
            <textarea class="form-control @error('maintenance_message') is-invalid @enderror" id="maintenance_message" name="maintenance_message" maxlength="300" rows="3" placeholder="Ví dụ: Thư viện đang kiểm kê kho sách.">{{ old('maintenance_message', $settings->maintenance_message) }}</textarea>
            @error('maintenance_message') <p class="invalid-feedback">{{ $message }}</p> @enderror
        </section>
        <section class="workspace-panel">
            <div class="workspace-panel-heading">
                <span class="panel-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                <div><h2>Thời hạn mượn trực tuyến</h2><p>Số ngày tính từ lúc thủ thư duyệt một yêu cầu mới.</p></div>
            </div>
            <label class="form-label" for="borrow_duration_days">Số ngày mượn</label>
            <div class="input-group duration-input">
                <input class="form-control @error('borrow_duration_days') is-invalid @enderror" type="number" min="1" max="365" required name="borrow_duration_days" id="borrow_duration_days" value="{{ old('borrow_duration_days', $settings->borrow_duration_days) }}">
                <span class="input-group-text">ngày</span>
                @error('borrow_duration_days') <p class="invalid-feedback">{{ $message }}</p> @enderror
            </div>
        </section>
        <div><button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1" aria-hidden="true"></i> Lưu cấu hình</button></div>
    </form>
</div>
@endsection
