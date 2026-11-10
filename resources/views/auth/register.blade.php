@extends('layouts.app')

@section('title', 'Đăng ký tài khoản độc giả')

@section('content')
<section class="auth-page register-page">
    <aside class="auth-story">
        <a href="{{ route('catalog.index') }}" class="library-brand" aria-label="Thư viện HUIT - Trang chủ">
            <span class="library-mark"><i class="bi bi-book-half" aria-hidden="true"></i></span>
            <span><strong>HUIT<span class="brand-period">.</span></strong><small>THƯ VIỆN ĐẠI HỌC</small></span>
        </a>
        <div class="auth-story-copy">
            <span class="library-eyebrow">Mỗi trang sách, một khởi đầu</span>
            <h2>Mở một cuốn sách.<br>Mở thêm một<br><em>chân trời.</em></h2>
            <p>Không gian dành cho sự tò mò, những ý tưởng mới và hành trình đọc của riêng bạn.</p>
            <x-reading-illustration :compact="true" />
        </div>
        <div class="auth-story-footer"><span>Thư viện HUIT</span><span>Đọc để đi xa hơn <i class="bi bi-arrow-up-right" aria-hidden="true"></i></span></div>
    </aside>

    <div class="auth-box">
        <div class="auth-brand-badge"><i class="bi bi-book-half auth-logo-icon" aria-hidden="true"></i><span class="auth-brand-name">Thư viện HUIT</span></div>
        <div class="auth-header-text">
            <h1>Đăng ký thẻ bạn đọc</h1>
            <p class="auth-subtitle">Tạo tài khoản để mượn sách và trải nghiệm thư viện số</p>
        </div>

        <form method="POST" action="{{ route('register') }}" class="auth-form">
            @csrf
            <div class="form-group">
                <label for="name">Họ và tên <span class="text-danger">*</span></label>
                <div class="auth-input-wrapper"><i class="bi bi-person auth-input-leading-icon" aria-hidden="true"></i><input id="name" type="text" class="form-control with-leading-icon @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" placeholder="Nhập họ và tên đầy đủ..." required autocomplete="name" autofocus></div>
                @error('name') <span class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
            </div>
            <div class="form-group">
                <label for="email">Email bạn đọc <span class="text-danger">*</span></label>
                <div class="auth-input-wrapper"><i class="bi bi-envelope auth-input-leading-icon" aria-hidden="true"></i><input id="email" type="email" class="form-control with-leading-icon @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="Nhập email (ví dụ: user@example.com)" required autocomplete="email"></div>
                @error('email') <span class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
            </div>
            <div class="auth-form-row">
                <div class="form-group">
                    <label for="ngay_sinh">Ngày sinh</label>
                    <div class="auth-input-wrapper"><i class="bi bi-calendar-date auth-input-leading-icon" aria-hidden="true"></i><input id="ngay_sinh" type="date" class="form-control with-leading-icon @error('ngay_sinh') is-invalid @enderror" name="ngay_sinh" value="{{ old('ngay_sinh') }}" max="{{ date('Y-m-d') }}"></div>
                    @error('ngay_sinh') <span class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label for="so_dien_thoai">Số điện thoại</label>
                    <div class="auth-input-wrapper"><i class="bi bi-telephone auth-input-leading-icon" aria-hidden="true"></i><input id="so_dien_thoai" type="text" class="form-control with-leading-icon @error('so_dien_thoai') is-invalid @enderror" name="so_dien_thoai" value="{{ old('so_dien_thoai') }}" placeholder="0912345678" autocomplete="tel"></div>
                    @error('so_dien_thoai') <span class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
                </div>
            </div>
            <div class="form-group">
                <label for="dia_chi">Địa chỉ thường trú</label>
                <div class="auth-input-wrapper"><i class="bi bi-geo-alt auth-input-leading-icon" aria-hidden="true"></i><input id="dia_chi" type="text" class="form-control with-leading-icon @error('dia_chi') is-invalid @enderror" name="dia_chi" value="{{ old('dia_chi') }}" placeholder="Nhập địa chỉ của bạn..."></div>
                @error('dia_chi') <span class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
            </div>
            <div class="auth-form-row">
                <div class="form-group">
                    <label for="password">Mật khẩu <span class="text-danger">*</span></label>
                    <div class="auth-input-wrapper"><i class="bi bi-lock auth-input-leading-icon" aria-hidden="true"></i><input id="password" type="password" class="form-control with-leading-icon with-trailing-btn @error('password') is-invalid @enderror" name="password" placeholder="Tối thiểu 8 ký tự" required autocomplete="new-password"><button type="button" class="auth-password-toggle-btn btn-toggle-password" data-target="#password" title="Hiện hoặc ẩn mật khẩu" aria-label="Hiện hoặc ẩn mật khẩu"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
                    @error('password') <span class="field-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label for="password-confirm">Xác nhận mật khẩu <span class="text-danger">*</span></label>
                    <div class="auth-input-wrapper"><i class="bi bi-shield-lock auth-input-leading-icon" aria-hidden="true"></i><input id="password-confirm" type="password" class="form-control with-leading-icon with-trailing-btn" name="password_confirmation" placeholder="Nhập lại mật khẩu" required autocomplete="new-password"><button type="button" class="auth-password-toggle-btn btn-toggle-password" data-target="#password-confirm" title="Hiện hoặc ẩn mật khẩu" aria-label="Hiện hoặc ẩn mật khẩu"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
                </div>
            </div>
            <button type="submit" class="auth-button">Hoàn tất đăng ký thẻ bạn đọc <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
        </form>
        <div class="auth-footer"><span>Đã có tài khoản bạn đọc?</span><a href="{{ route('login') }}" class="auth-link-bold">Đăng nhập ngay</a></div>
    </div>
</section>
@endsection
