<!doctype html>
<html lang="vi" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thư viện đang bảo trì | Thư viện HUIT</title>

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
</head>
<body class="maintenance-screen">
    <main class="maintenance-card">
        <div class="maintenance-icon" aria-hidden="true">
            <i class="bi bi-tools"></i>
        </div>
        <div class="maintenance-status-pill">
            <span class="dot" aria-hidden="true"></span>
            <span>THƯ VIỆN HUIT · TẠM NGƯNG PHỤC VỤ</span>
        </div>
        <h1 class="maintenance-title">Thư viện đang bảo trì</h1>
        <div class="maintenance-message-box">
            {{ $message }}
        </div>
        <p class="maintenance-meta">
            Quản trị viên vẫn có thể đăng nhập để cấu hình hệ thống. Cảm ơn bạn đã kiên nhẫn chờ đợi.
        </p>
        <div class="maintenance-actions">
            <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-arrow-clockwise me-1" aria-hidden="true"></i> Thử lại
            </a>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-box-arrow-right me-1" aria-hidden="true"></i> Đăng xuất
                    </button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">
                    <i class="bi bi-shield-lock me-1" aria-hidden="true"></i> Đăng nhập quản trị
                </a>
            @endauth
        </div>
        <div class="maintenance-footer">
            Mã trạng thái 503 · Thư viện HUIT
        </div>
    </main>
</body>
</html>
