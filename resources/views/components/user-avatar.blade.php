@props([
    'user' => null,
    'size' => 38,
    'class' => '',
])

@php
    $name = is_object($user)
        ? ($user->name ?? 'Người dùng')
        : (is_array($user) ? ($user['name'] ?? 'Người dùng') : 'Người dùng');
    $initial = is_object($user) && isset($user->initials)
        ? $user->initials
        : (mb_strtoupper(mb_substr(trim((string) $name), 0, 1)) ?: '?');
    $avatarUrl = is_object($user)
        ? ($user->avatar_url ?? null)
        : (is_array($user) ? ($user['avatar_url'] ?? null) : null);
    $fontSize = max(11, (int) round(((int) $size) * 0.42));
@endphp

<span class="user-avatar-component {{ $class }}"
      style="width: {{ (int) $size }}px; height: {{ (int) $size }}px; font-size: {{ $fontSize }}px;">
    @if ($avatarUrl)
        <img src="{{ $avatarUrl }}"
             alt="Ảnh đại diện {{ $name }}"
             class="user-avatar-img"
             width="{{ (int) $size }}"
             height="{{ (int) $size }}"
             loading="lazy"
             onerror="this.classList.add('d-none'); this.nextElementSibling.classList.remove('d-none');">
        <span class="user-avatar-initial d-none" aria-hidden="true">{{ $initial }}</span>
    @else
        <span class="user-avatar-initial" aria-hidden="true">{{ $initial }}</span>
    @endif
</span>
