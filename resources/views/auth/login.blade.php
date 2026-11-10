@extends('layouts.app')

@section('title', 'Đăng nhập')

@section('content')
<section class="auth-page auth-page-cinematic">
    <div class="cinematic-3d-backdrop" aria-hidden="true">
        <span class="cinematic-grid-dots"></span>
        <span class="cinematic-radial-glow"></span>
        <span class="orbit-ring orbit-ring-1"></span>
        <span class="orbit-ring orbit-ring-2"></span>
        <span class="orbit-ring orbit-ring-3"></span>
    </div>

    <div class="login-centered-container">
        <div class="cinematic-tag"><span class="cinematic-tag-dot" aria-hidden="true"></span><span>Không gian tri thức</span></div>
        <div class="login-bookstage-frame"><x-reading-illustration :compact="false" /></div>
        <div class="login-hero-typography">
            <h2 class="login-hero-title">Mỗi trang sách, một khởi đầu</h2>
            <div class="login-hero-quote login-quote-card preserve-3d" data-parallax-quote>
                <p class="login-quote-main tilt-depth-2">Mở một cuốn sách. Mở thêm một chân trời.</p>
                <p class="login-quote-sub tilt-depth-1">Không gian dành cho sự tò mò, những ý tưởng mới và hành trình đọc của riêng bạn.</p>
            </div>
        </div>

        <div class="auth-box login-enlarged-box">
            <div class="auth-header-text">
                <h1>Đăng nhập tài khoản</h1>
                <p class="auth-subtitle">Nhập thông tin xác thực để truy cập hệ thống quản lý thư viện</p>
            </div>

            <form method="POST" action="{{ route('login') }}" id="login-form" class="auth-form">
                @csrf
                <div class="form-group">
                    <label for="email">Địa chỉ email</label>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-envelope auth-input-leading-icon" aria-hidden="true"></i>
                        <input id="email" type="email" class="form-control with-leading-icon @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" placeholder="Nhập email độc giả..." required autocomplete="email">
                    </div>
                    @error('email') <span class="field-error" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <div class="auth-field-header-row">
                        <label for="password">Mật khẩu</label>
                        <a href="{{ route('password.email_otp.request') }}" class="auth-link-subtle">Quên mật khẩu?</a>
                    </div>
                    <div class="auth-input-wrapper">
                        <i class="bi bi-lock auth-input-leading-icon" aria-hidden="true"></i>
                        <input id="password" type="password" class="form-control with-leading-icon with-trailing-btn @error('password') is-invalid @enderror" name="password" placeholder="Nhập mật khẩu của bạn..." required autocomplete="current-password">
                        <button type="button" class="auth-password-toggle-btn btn-toggle-password" data-target="#password" title="Hiện hoặc ẩn mật khẩu" aria-label="Hiện hoặc ẩn mật khẩu"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password') <span class="field-error" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $message }}</span> @enderror
                </div>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="form-check mb-0">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label" for="remember">Ghi nhớ đăng nhập</label>
                    </div>
                    <a href="{{ route('password.google.request') }}" class="auth-link-subtle">Dùng Google Authenticator</a>
                </div>

                <button type="submit" class="auth-button login-btn-large">Đăng nhập vào hệ thống <i class="bi bi-arrow-right" aria-hidden="true"></i></button>
            </form>

            <div class="auth-verify-link"><a href="{{ route('register.verify') }}">Xác thực tài khoản bằng mã OTP</a></div>
            <div class="auth-footer"><span>Bạn chưa có tài khoản?</span><a href="{{ route('register') }}" class="auth-link-bold">Đăng ký thẻ bạn đọc mới</a></div>
        </div>
    </div>
</section>
@endsection
