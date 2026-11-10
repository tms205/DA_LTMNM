<a href="{{ route('notifications.index') }}" class="notification-bell" data-unread-url="{{ route('notifications.unread', absolute: false) }}" data-login-url="{{ route('login', absolute: false) }}" aria-label="Thông báo" @if(request()->routeIs('notifications.*')) aria-current="page" @endif>
    <i class="bi bi-bell" aria-hidden="true"></i>
    <span class="notification-count" aria-hidden="true" hidden></span>
</a>
