@extends('layouts.app')

@section('title', 'Thông báo')

@section('content')
<div class="notification-inbox">
    <header class="workspace-heading d-flex flex-wrap justify-content-between align-items-end gap-3">
        <div>
            <span class="library-eyebrow">HỘP THƯ THƯ VIỆN</span>
            <h1>Thông báo</h1>
            <p>{{ $unread }} thông báo chưa đọc</p>
        </div>
        @if ($unread)
            <form action="{{ route('notifications.read-all') }}" method="POST">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn btn-outline-primary"><i class="bi bi-check2-all me-1" aria-hidden="true"></i> Đọc tất cả</button>
            </form>
        @endif
    </header>
    <div class="workspace-panel notification-list">
        @forelse ($notifications as $notice)
            <article class="notification-row {{ $notice->unread() ? 'is-unread' : '' }}">
                <span class="panel-icon"><i class="bi bi-bell" aria-hidden="true"></i></span>
                <div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <h2>{{ $notice->data['title'] }}</h2>
                        @if ($notice->unread()) <span class="badge badge-subtle-primary">Chưa đọc</span> @endif
                    </div>
                    <p>{{ $notice->data['message'] }}</p>
                    <time datetime="{{ $notice->created_at->toIso8601String() }}">{{ $notice->created_at->format('H:i · d/m/Y') }}</time>
                </div>
                <form action="{{ route('notifications.read', $notice->id) }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="btn btn-sm btn-outline-primary">Xem phiếu <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i></button>
                </form>
            </article>
        @empty
            <div class="empty-state">
                <div class="empty-state-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
                <h2 class="h5">Hộp thư đang trống</h2>
                <p class="text-muted mb-0">Cập nhật về yêu cầu mượn và trả sách sẽ xuất hiện tại đây.</p>
            </div>
        @endforelse
    </div>
    @if ($notifications->hasPages()) <div class="mt-4">{{ $notifications->links() }}</div> @endif
</div>
@endsection
