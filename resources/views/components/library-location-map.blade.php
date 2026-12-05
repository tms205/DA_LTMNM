@php
    $location = app(\App\Services\LibrarySettings::class)->location();
@endphp

<section class="library-location-card workspace-panel mt-4" aria-labelledby="library-location-title">
    <div class="row g-4 align-items-center">
        <div class="col-lg-5">
            <span class="library-eyebrow d-inline-flex align-items-center gap-1 mb-2">
                <i class="bi bi-geo-alt-fill" aria-hidden="true"></i> BẢN ĐỒ &amp; GIỜ PHỤC VỤ
            </span>
            <h2 id="library-location-title" class="h4 fw-bold mb-2">{{ $location['name'] }}</h2>
            <p class="text-secondary small mb-3">
                Bạn có thể đến quầy thủ thư để nhận sách đã duyệt, hoàn trả sách hoặc làm thẻ bạn đọc trực tiếp tại cơ sở phục vụ.
            </p>

            <ul class="list-unstyled d-flex flex-column gap-2 small mb-4 library-location-details">
                <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-pin-map-fill text-primary mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span><strong>Địa chỉ:</strong> {{ $location['address'] }}</span>
                </li>
                <li class="d-flex align-items-start gap-2">
                    <i class="bi bi-clock-fill text-primary mt-1 flex-shrink-0" aria-hidden="true"></i>
                    <span><strong>Giờ phục vụ:</strong> {{ $location['hours'] }}</span>
                </li>
                @if ($location['contact'])
                    <li class="d-flex align-items-start gap-2">
                        <i class="bi bi-envelope-fill text-primary mt-1 flex-shrink-0" aria-hidden="true"></i>
                        <span><strong>Liên hệ:</strong> {{ $location['contact'] }}</span>
                    </li>
                @endif
            </ul>

            <a href="{{ $location['maps_url'] }}"
               target="_blank"
               rel="noopener noreferrer"
               class="btn btn-outline-primary btn-sm">
                <i class="bi bi-map me-1" aria-hidden="true"></i> Mở chỉ đường trên Google Maps
            </a>
        </div>

        <div class="col-lg-7">
            <div class="library-map-frame">
                <iframe src="{{ $location['embed_url'] }}"
                        title="Bản đồ vị trí {{ $location['name'] }}"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen></iframe>
            </div>
        </div>
    </div>
</section>
