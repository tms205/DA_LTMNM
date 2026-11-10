@props(['compact' => false])

<div class="book-stage {{ $compact ? 'book-stage-compact' : 'book-stage-enlarged' }}" data-renderer="static" data-book-stage>
    <span class="stage-orbit" aria-hidden="true"></span>
    <div class="stage-fallback" aria-hidden="true">
        <div class="stage-book stage-book-back">
            <span>LIBRARY 3D</span>
            <i class="bi bi-book-half" style="font-size: {{ $compact ? '18px' : '26px' }};"></i>
            <strong>Sách số<br>3D.</strong>
        </div>
        <div class="stage-book stage-book-front">
            <span>DIGITAL BOOK</span>
            <strong>Thư viện<br><em>thông minh</em>.</strong>
            <span class="stage-book-rule"></span>
        </div>
    </div>
    <span class="stage-label">
        <i class="bi bi-box" aria-hidden="true"></i> GÓC NHÌN 3D
    </span>
    <div class="stage-buttons" role="group" aria-label="Điều khiển cảnh sách" hidden>
        <button type="button" data-book-action="out" aria-label="Thu nhỏ cảnh sách"><i class="bi bi-dash" aria-hidden="true"></i></button>
        <button type="button" data-book-action="in" aria-label="Phóng to cảnh sách"><i class="bi bi-plus" aria-hidden="true"></i></button>
        <button type="button" data-book-action="reset" aria-label="Đặt lại cảnh sách"><i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i></button>
    </div>
</div>
