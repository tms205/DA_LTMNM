@props([
    'author' => null,
    'size' => 44,
    'class' => '',
])

@php
    $name = is_object($author) ? ($author->ten_tac_gia ?? 'Tác giả') : (is_array($author) ? ($author['ten_tac_gia'] ?? 'Tác giả') : 'Tác giả');
    $initial = mb_strtoupper(mb_substr(trim($name), 0, 1));
    $imageUrl = is_object($author) ? ($author->hinh_anh_url ?? null) : (is_array($author) ? ($author['hinh_anh_url'] ?? null) : null);
    $fontSize = max(11, round($size * 0.42));
@endphp

<div class="author-avatar-wrapper d-inline-flex align-items-center justify-content-center flex-shrink-0 {{ $class }}"
     style="width: {{ $size }}px; height: {{ $size }}px;">
    @if ($imageUrl)
        <img src="{{ $imageUrl }}"
             alt="{{ $name }}"
             class="author-avatar-img rounded-circle object-fit-cover w-100 h-100 border border-light-subtle shadow-xs"
             width="{{ $size }}"
             height="{{ $size }}"
             loading="lazy"
             onerror="this.style.display='none'; this.nextElementSibling.classList.remove('d-none');">
        <div class="author-avatar-fallback rounded-circle d-none d-flex align-items-center justify-content-center text-white fw-bold shadow-xs w-100 h-100"
             style="background: linear-gradient(135deg, #1abb9c, #169f85); font-size: {{ $fontSize }}px;"
             title="{{ $name }}">
            {{ $initial }}
        </div>
    @else
        <div class="author-avatar-fallback rounded-circle d-flex align-items-center justify-content-center text-white fw-bold shadow-xs w-100 h-100"
             style="background: linear-gradient(135deg, #1abb9c, #169f85); font-size: {{ $fontSize }}px;"
             title="{{ $name }}">
            {{ $initial }}
        </div>
    @endif
</div>
