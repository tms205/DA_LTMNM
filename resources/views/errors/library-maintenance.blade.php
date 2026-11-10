<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Thư viện đang bảo trì | Thư viện HUIT</title>
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body class="maintenance-screen">
    <main class="maintenance-card">
        <span class="library-mark"><i class="bi bi-tools" aria-hidden="true"></i></span>
        <p class="library-eyebrow">THƯ VIỆN HUIT · TẠM NGƯNG PHỤC VỤ</p>
        <h1>Thư viện đang bảo trì</h1>
        <p>{{ $message }}</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ route('catalog.index') }}" class="btn btn-outline-primary">Thử lại</a>
            @auth
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="btn btn-primary" type="submit">Đăng xuất</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="btn btn-primary">Đăng nhập quản trị</a>
            @endauth
        </div>
    </main>
</body>
</html>
