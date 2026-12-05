<!doctype html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Thư viện') | Thư viện HUIT</title>

    <!-- Theme Initialization (Runs before render to prevent FOUC / white flash) -->
    <script>
        (function () {
            const stored = localStorage.getItem('app-theme') || 'system';
            const isDark = (stored === 'dark') || (stored === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.setAttribute('data-theme', isDark ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme-preference', stored);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=be-vietnam-pro:400,500,600,700,800|noto-serif:400,500,600,700" rel="stylesheet">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>
    <a href="#main-content" class="skip-link">Đến nội dung chính</a>

    @php
        $isAuthRoute = request()->routeIs('login', 'register', 'register.*', 'password.*', 'verification.*');
    @endphp

    @if ($isAuthRoute)
        <div class="auth-layout">
            <div class="auth-top-actions">
                @include('layouts.theme-toggle')
            </div>
            <main id="main-content" class="auth-main" tabindex="-1">
                @include('layouts.flash')
                @yield('content')
            </main>
        </div>
    @elseif (auth()->user()?->isAdmin())
        <div class="workspace">
            <aside id="admin-navigation" class="workspace-sidebar" aria-label="Điều hướng quản trị">
                <div class="workspace-brand">
                    <a class="library-brand library-brand-inverse" href="{{ route('home') }}" aria-label="Thư viện HUIT - Trang chủ">
                        <span class="library-mark"><i class="bi bi-book-half" aria-hidden="true"></i></span>
                        <span class="sidebar-brand-text">
                            <strong>HUIT<span class="brand-period">.</span></strong>
                            <small>THƯ VIỆN ĐẠI HỌC</small>
                        </span>
                    </a>
                    <button type="button" class="icon-button mobile-only" id="btn-sidebar-close" aria-label="Đóng menu">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="workspace-role">
                    <span class="role-dot" aria-hidden="true"></span>
                    <span>Không gian quản trị</span>
                </div>

                <nav class="workspace-nav" aria-label="Các mục quản trị">
                    <div class="nav-section">
                        <span class="nav-section-label">THƯ VIỆN</span>
                        <a href="{{ route('home') }}" class="workspace-nav-link @if(request()->routeIs('home')) active @endif" title="Tổng quan">
                            <i class="bi bi-grid-1x2" aria-hidden="true"></i>
                            <span>Tổng quan</span>
                        </a>
                        <a href="{{ route('admin.saches.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.saches.*')) active @endif" title="Quản lý sách">
                            <i class="bi bi-book" aria-hidden="true"></i>
                            <span>Quản lý sách</span>
                        </a>
                        <a href="{{ route('admin.tac-gias.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.tac-gias.*')) active @endif" title="Tác giả">
                            <i class="bi bi-feather" aria-hidden="true"></i>
                            <span>Tác giả</span>
                        </a>
                        <a href="{{ route('admin.the-loais.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.the-loais.*')) active @endif" title="Thể loại">
                            <i class="bi bi-tags" aria-hidden="true"></i>
                            <span>Thể loại</span>
                        </a>
                        <a href="{{ route('admin.users.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.users.*')) active @endif" title="Độc giả">
                            <i class="bi bi-people" aria-hidden="true"></i>
                            <span>Độc giả</span>
                        </a>
                        <a href="{{ route('admin.danh-gias.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.danh-gias.*')) active @endif" title="Đánh giá sách">
                            <i class="bi bi-star-half" aria-hidden="true"></i>
                            <span>Đánh giá sách</span>
                        </a>
                    </div>

                    <div class="nav-section">
                        <span class="nav-section-label">LƯU THÔNG</span>
                        <a href="{{ route('admin.phieu-muons.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.phieu-muons.*')) active @endif" title="Mượn & trả sách">
                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                            <span>Mượn &amp; trả sách</span>
                        </a>
                        <a href="{{ route('admin.phieu-phats.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.phieu-phats.*')) active @endif" title="Phiếu phạt">
                            <i class="bi bi-receipt" aria-hidden="true"></i>
                            <span>Phiếu phạt</span>
                        </a>
                        <a href="{{ route('admin.loan-reminders.index') }}" class="workspace-nav-link @if(request()->routeIs('admin.loan-reminders.*')) active @endif" title="Nhắc hạn qua email">
                            <i class="bi bi-envelope" aria-hidden="true"></i>
                            <span>Nhắc hạn qua email</span>
                        </a>
                    </div>

                    <div class="nav-section">
                        <span class="nav-section-label">QUẢN TRỊ</span>
                        <a href="{{ route('admin.library-settings.edit') }}" class="workspace-nav-link @if(request()->routeIs('admin.library-settings.*')) active @endif" title="Cấu hình hệ thống">
                            <i class="bi bi-sliders" aria-hidden="true"></i>
                            <span>Cấu hình hệ thống</span>
                        </a>
                        <a href="{{ route('admin.library-location.edit') }}" class="workspace-nav-link @if(request()->routeIs('admin.library-location.*')) active @endif" title="Địa chỉ">
                            <i class="bi bi-geo-alt" aria-hidden="true"></i>
                            <span>Địa chỉ</span>
                        </a>
                    </div>

                    <div class="nav-section">
                        <span class="nav-section-label">TÀI KHOẢN</span>
                        <a href="{{ route('profile.edit') }}" class="workspace-nav-link @if(request()->routeIs('profile.*')) active @endif" title="Hồ sơ & bảo mật">
                            <i class="bi bi-person-gear" aria-hidden="true"></i>
                            <span>Hồ sơ &amp; bảo mật</span>
                        </a>
                    </div>
                </nav>

                <div class="workspace-sidebar-bottom">
                    <div class="workspace-user">
                        <x-user-avatar :user="auth()->user()" :size="36" class="avatar" />
                        <div>
                            <strong>{{ auth()->user()->name }}</strong>
                            <small>{{ auth()->user()->email }}</small>
                        </div>
                        <form method="POST" action="{{ route('logout') }}" class="d-inline">
                            @csrf
                            <button type="submit" class="icon-button" aria-label="Đăng xuất" title="Đăng xuất">
                                <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </aside>

            <div class="workspace-body">
                <header class="workspace-topbar">
                    <div class="topbar-leading">
                        <button type="button" class="icon-button desktop-only" id="btn-sidebar-toggle" aria-label="Thu gọn hoặc mở rộng thanh điều hướng" title="Thu gọn/mở rộng">
                            <i class="bi bi-layout-sidebar-inset" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="icon-button mobile-only" id="btn-sidebar-mobile" aria-label="Mở menu điều hướng" aria-controls="admin-navigation" aria-expanded="false">
                            <i class="bi bi-list" aria-hidden="true"></i>
                        </button>
                        <span class="workspace-breadcrumb">
                            Thư viện <span>/</span>
                            <strong>@hasSection('breadcrumb') @yield('breadcrumb') @else @yield('title', 'Tổng quan') @endif</strong>
                        </span>
                    </div>
                    <div class="topbar-actions">
                        <a href="{{ route('catalog.index') }}" class="topbar-catalog">
                            Tra cứu sách <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                        </a>
                        @include('layouts.notification-bell')
                        @include('layouts.theme-toggle')
                        @include('layouts.account-menu')
                    </div>
                </header>

                <main id="main-content" class="workspace-content" tabindex="-1">
                    @include('layouts.flash')
                    @yield('content')
                </main>

                <footer class="workspace-footer">
                    <span>Thư viện HUIT · Không gian quản trị</span>
                    <span>Không gian cho tri thức</span>
                </footer>
            </div>
            <div id="sidebar-backdrop" class="sidebar-backdrop" tabindex="-1" aria-hidden="true"></div>
        </div>
    @else
        <div class="reader-layout">
            <header class="reader-header">
                <div class="reader-header-inner">
                    <a href="{{ auth()->check() ? route('home') : route('catalog.index') }}" class="library-brand" aria-label="Thư viện HUIT - Trang chủ">
                        <span class="library-mark"><i class="bi bi-book-half" aria-hidden="true"></i></span>
                        <span>
                            <strong>HUIT<span class="brand-period">.</span></strong>
                            <small>THƯ VIỆN ĐẠI HỌC</small>
                        </span>
                    </a>
                    <nav id="reader-navigation" class="reader-navigation" aria-label="Điều hướng thư viện">
                        @auth
                            <a href="{{ route('home') }}" class="reader-nav-link @if(request()->routeIs('home')) active @endif">Trang chủ</a>
                        @endauth
                        <a href="{{ route('catalog.index') }}" class="reader-nav-link @if(request()->routeIs('catalog.*')) active @endif">Khám phá sách</a>
                        @auth
                            <a href="{{ route('user.borrow.index') }}" class="reader-nav-link @if(request()->routeIs('user.borrow.*')) active @endif">Đăng ký mượn</a>
                            <a href="{{ route('user.phieu-muons.index') }}" class="reader-nav-link @if(request()->routeIs('user.phieu-muons.*')) active @endif">Tủ sách của tôi</a>
                        @endauth
                    </nav>
                    <div class="reader-actions">
                        @auth
                            @include('layouts.notification-bell')
                            @include('layouts.theme-toggle')
                            @include('layouts.account-menu')
                        @else
                            @include('layouts.theme-toggle')
                            <a href="{{ route('login') }}" class="btn btn-outline btn-sm">Đăng nhập</a>
                            <a href="{{ route('register') }}" class="btn btn-primary btn-sm d-none d-sm-inline-flex">Đăng ký</a>
                        @endauth
                        <button class="icon-button mobile-only" type="button" data-bs-toggle="collapse" data-bs-target="#reader-mobile-nav" aria-controls="reader-mobile-nav" aria-expanded="false" aria-label="Mở menu">
                            <i class="bi bi-list fs-5" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <!-- Mobile Navigation Collapse -->
                <div class="collapse border-top mobile-only" id="reader-mobile-nav" style="background: var(--bg-surface);">
                    <div class="p-3 d-flex flex-column gap-2">
                        @auth
                            <a href="{{ route('home') }}" class="reader-nav-link py-2 @if(request()->routeIs('home')) active @endif">Trang chủ</a>
                        @endauth
                        <a href="{{ route('catalog.index') }}" class="reader-nav-link py-2 @if(request()->routeIs('catalog.*')) active @endif">Khám phá sách</a>
                        @auth
                            <a href="{{ route('user.borrow.index') }}" class="reader-nav-link py-2 @if(request()->routeIs('user.borrow.*')) active @endif">Đăng ký mượn</a>
                            <a href="{{ route('user.phieu-muons.index') }}" class="reader-nav-link py-2 @if(request()->routeIs('user.phieu-muons.*')) active @endif">Tủ sách của tôi</a>
                        @else
                            <a href="{{ route('login') }}" class="reader-nav-link py-2">Đăng nhập</a>
                            <a href="{{ route('register') }}" class="reader-nav-link py-2">Đăng ký thẻ bạn đọc</a>
                        @endauth
                    </div>
                </div>
            </header>

            @if (!request()->routeIs('login', 'register', 'password.*', 'register.*'))
                <div class="reader-search-strip">
                    <span>Một cuốn sách hay đang chờ bạn.</span>
                    <div class="reader-search-box">
                        <form action="{{ route('catalog.index') }}" method="GET">
                            <input type="search" name="q" placeholder="Tìm tên sách, tác giả, nhà xuất bản..." value="{{ request('q') }}" aria-label="Tìm kiếm sách">
                            <button type="submit" class="btn btn-primary btn-sm">Tìm kiếm</button>
                        </form>
                    </div>
                </div>
            @endif

            <main id="main-content" class="reader-main" tabindex="-1">
                @include('layouts.flash')
                @yield('content')
            </main>

            <footer class="reader-footer">
                <a href="{{ route('catalog.index') }}" class="library-brand">
                    <span class="library-mark"><i class="bi bi-book-half" aria-hidden="true"></i></span>
                    <span>
                        <strong>HUIT<span class="brand-period">.</span></strong>
                        <small>THƯ VIỆN ĐẠI HỌC</small>
                    </span>
                </a>
                <p>Mỗi trang sách, một góc nhìn mới.</p>
                <span>&copy; {{ date('Y') }} Thư viện HUIT · Không gian cho tri thức</span>
            </footer>
        </div>
    @endif

    @stack('scripts')
</body>
</html>
