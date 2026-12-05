@extends('layouts.app')

@section('title', $selectingBooks ? 'Đăng ký mượn' : 'Khám phá sách')

@section('content')
<div class="catalog-workspace">
    @if ($selectingBooks)
        <header class="workspace-heading">
            <span class="library-eyebrow">QUẦY MƯỢN TRỰC TUYẾN</span>
            <h1>Đăng ký mượn</h1>
            <p>Chọn sách, gửi yêu cầu và theo dõi phản hồi từ thủ thư trong tủ sách của bạn.</p>
        </header>
    @else
        <header class="discovery-hero">
            <div class="discovery-copy">
                <span class="library-eyebrow"><i class="bi bi-bookmarks" aria-hidden="true"></i> THƯ VIỆN SỐ HUIT</span>
                <h1>Mở một cuốn sách.<br><em>Khám phá một thế giới.</em></h1>
                <p>Tìm giáo trình, sách học thuật và những câu chuyện bạn muốn đọc tiếp.</p>
                <a href="#danh-muc" class="btn btn-primary"><i class="bi bi-search me-1" aria-hidden="true"></i> Khám phá danh mục</a>
            </div>
            <x-reading-illustration />
        </header>
    @endif

    <section id="danh-muc" aria-labelledby="catalog-title">
        <div class="catalog-heading">
            <div>
                <span class="library-eyebrow">TRÊN KỆ SÁCH</span>
                <h2 id="catalog-title">{{ $selectingBooks ? 'Chọn sách muốn mượn' : 'Danh mục thư viện' }}</h2>
            </div>
            <div class="catalog-summary">
                <span><strong id="catalog-total">{{ $saches->total() }}</strong> đầu sách</span>
                @if (!$selectingBooks && auth()->user()?->isUser())
                    <a href="{{ route('user.borrow.index') }}" class="btn btn-outline-primary btn-sm">Đăng ký mượn <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></a>
                @endif
            </div>
        </div>

        <form id="catalog-search" class="catalog-filter workspace-panel" method="GET" action="{{ route($selectingBooks ? 'user.borrow.index' : 'catalog.index', absolute: false) }}">
            <div>
                <label class="form-label" for="q">Tìm sách</label>
                <input type="search" id="q" name="q" value="{{ $keyword }}" class="form-control" placeholder="Tên sách, tác giả hoặc nhà xuất bản…" autocomplete="off">
            </div>
            <div>
                <label class="form-label" for="the_loai_id">Thể loại</label>
                <select id="the_loai_id" name="the_loai_id" class="form-select">
                    <option value="">Tất cả thể loại</option>
                    @foreach ($theLoais as $theLoai)
                        <option value="{{ $theLoai->id }}" @selected($theLoaiId === $theLoai->id)>{{ $theLoai->ten_the_loai }}</option>
                    @endforeach
                </select>
            </div>
            <button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i> Tìm kiếm</button>
        </form>

        @if ($selectingBooks)
            <form id="borrow-selection" class="borrow-tray" method="POST" action="{{ route('user.phieu-muons.store') }}">
                @csrf
                <span class="panel-icon"><i class="bi bi-bookmark-plus" aria-hidden="true"></i></span>
                <div class="flex-grow-1">
                    <strong>Giỏ mượn <span id="borrow-count" aria-live="polite"></span></strong>
                    <p class="mb-0">Chọn tối đa 10 đầu sách. Yêu cầu sẽ được thủ thư xem xét.</p>
                    <div id="borrow-titles" class="d-flex flex-wrap gap-1"></div>
                </div>
                <button type="submit" class="btn btn-primary">Gửi yêu cầu <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></button>
            </form>
        @endif

        <div id="catalog-results" aria-live="polite">
            @include('catalog.partials.book-grid')
        </div>
    </section>

    @if (! $selectingBooks)
        <x-library-location-map />
    @endif
</div>
@endsection
