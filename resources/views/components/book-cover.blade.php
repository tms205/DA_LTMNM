@props(['sach', 'class' => ''])

@php
    $tone = ($sach->id % 3) + 1;
@endphp

@if ($sach->hinh_anh)
    <div class="book-cover {{ $class }}">
        <img src="{{ Storage::disk('public')->url($sach->hinh_anh) }}"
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
