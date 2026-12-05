@props(['sach', 'class' => ''])

@php
    $tone = ($sach->id % 3) + 1;
    $imageUrl = $sach->hinh_anh_url ?? ($sach->hinh_anh ? (str_starts_with($sach->hinh_anh, 'http') ? $sach->hinh_anh : asset('storage/' . ltrim($sach->hinh_anh, '/'))) : null);
@endphp

@if ($imageUrl)
    <div class="book-cover has-image {{ $class }}">
        <img src="{{ $imageUrl }}"
             alt="Bìa sách {{ $sach->ten_sach }}"
             loading="lazy">
    </div>
@else
    <div class="book-cover cover-tone-{{ $tone }} {{ $class }}" role="img" aria-label="Bìa sách: {{ $sach->ten_sach }}">
        <div class="book-cover-design">
            <span class="cover-edition">HUIT LIBRARY</span>
            <strong>{{ $sach->ten_sach }}</strong>
            <span class="cover-rule"></span>
        </div>
    </div>
@endif
