<div class="dropdown">
    <button type="button" class="account-toggle" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản của {{ auth()->user()->name }}">
        <span class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
        <span class="d-none d-xl-inline">{{ auth()->user()->name }}</span>
        <i class="bi bi-chevron-down small" aria-hidden="true"></i>
    </button>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Hồ sơ &amp; bảo mật</a></li>
        @if (auth()->user()->isUser())
            <li><a class="dropdown-item" href="{{ route('user.phieu-phats.index') }}">Phiếu phạt của tôi</a></li>
        @endif
        <li><hr class="dropdown-divider"></li>
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item text-danger">Đăng xuất</button>
            </form>
        </li>
    </ul>
</div>
