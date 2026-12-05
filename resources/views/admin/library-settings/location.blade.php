@extends('layouts.app')

@section('title', 'Địa chỉ thư viện')
@section('breadcrumb', 'Địa chỉ')

@section('content')
<div class="settings-workspace">
    <header class="workspace-heading">
        <span class="library-eyebrow">VỊ TRÍ &amp; CƠ SỞ PHỤC VỤ</span>
        <h1>Địa chỉ thư viện</h1>
        <p>Cập nhật địa chỉ cơ sở, giờ phục vụ và tọa độ Google Maps hiển thị cho độc giả khi chuyển cơ sở hoặc thay đổi thông tin liên hệ.</p>
    </header>

    <div class="row g-4 align-items-start">
        <div class="col-lg-6">
            <form method="POST" action="{{ route('admin.library-location.update') }}" class="d-grid gap-3">
                @csrf
                @method('PUT')

                <section class="workspace-panel">
                    <div class="workspace-panel-heading">
                        <span class="panel-icon"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
                        <div>
                            <h2>Thông tin cơ sở</h2>
                            <p>Hiển thị trực tiếp tại khối bản đồ trên trang chủ và trang danh mục sách.</p>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="library_name">Tên cơ sở / Thư viện <span class="text-danger">*</span></label>
                        <input type="text"
                               id="library_name"
                               name="library_name"
                               class="form-control @error('library_name') is-invalid @enderror"
                               value="{{ old('library_name', $location['name']) }}"
                               maxlength="200"
                               required>
                        @error('library_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                            <label class="form-label mb-0" for="library_address">Địa chỉ hiển thị <span class="text-danger">*</span></label>
                            <button type="button"
                                    id="btn-detect-current-location"
                                    data-reverse-url="{{ route('admin.library-location.reverse-geocode') }}"
                                    class="btn btn-outline-success btn-sm">
                                <i class="bi bi-crosshair me-1" aria-hidden="true"></i> Lấy vị trí hiện tại
                            </button>
                        </div>
                        <input type="text"
                               id="library_address"
                               name="library_address"
                               class="form-control @error('library_address') is-invalid @enderror"
                               value="{{ old('library_address', $location['address']) }}"
                               maxlength="300"
                               placeholder="VD: 140 Lê Trọng Tấn, P. Tây Thạnh, Q. Tân Phú, TP. HCM"
                               required>
                        @error('library_address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <div id="location-detect-status" class="alert py-2 px-3 small mt-2 mb-0 d-none" role="status" aria-live="polite"></div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="library_map_query">Từ khóa bản đồ / Tọa độ Google Maps</label>
                        <input type="text"
                               id="library_map_query"
                               name="library_map_query"
                               class="form-control @error('library_map_query') is-invalid @enderror"
                               value="{{ old('library_map_query', $location['map_query']) }}"
                               maxlength="300"
                               placeholder="VD: 10.8065, 106.6288 hoặc tên địa điểm chính xác">
                        <div class="form-text small text-muted">
                            Tùy chọn. Nếu để trống, bản đồ sẽ tự định vị theo <strong>Địa chỉ hiển thị</strong> ở trên.
                        </div>
                        @error('library_map_query')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="library_hours">Giờ phục vụ <span class="text-danger">*</span></label>
                        <input type="text"
                               id="library_hours"
                               name="library_hours"
                               class="form-control @error('library_hours') is-invalid @enderror"
                               value="{{ old('library_hours', $location['hours']) }}"
                               maxlength="200"
                               placeholder="VD: Thứ 2 – Thứ 6: 07:30 – 20:00 · Thứ 7: 07:30 – 17:00"
                               required>
                        @error('library_hours')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div>
                        <label class="form-label" for="library_contact">Email / Hotline liên hệ</label>
                        <input type="text"
                               id="library_contact"
                               name="library_contact"
                               class="form-control @error('library_contact') is-invalid @enderror"
                               value="{{ old('library_contact', $location['contact']) }}"
                               maxlength="200"
                               placeholder="VD: thuvien@huit.edu.vn · (028) 3816 1673">
                        @error('library_contact')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </section>

                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-check2 me-1" aria-hidden="true"></i> Lưu địa chỉ
                    </button>
                    <button type="button" id="btn-preview-library-map" class="btn btn-outline-primary">
                        <i class="bi bi-eye me-1" aria-hidden="true"></i> Xem trước trên bản đồ
                    </button>
                </div>
            </form>
        </div>

        <div class="col-lg-6">
            <section class="workspace-panel">
                <div class="workspace-panel-heading">
                    <span class="panel-icon"><i class="bi bi-map" aria-hidden="true"></i></span>
                    <div>
                        <h2>Xem trước vị trí bản đồ</h2>
                        <p>Kiểm tra vị trí ghim trên Google Maps trước hoặc sau khi lưu.</p>
                    </div>
                </div>

                <div class="library-map-frame mb-3">
                    <iframe id="admin-map-preview-iframe"
                            src="{{ $location['embed_url'] }}"
                            title="Xem trước bản đồ vị trí {{ $location['name'] }}"
                            loading="lazy"
                            referrerpolicy="no-referrer-when-downgrade"
                            allowfullscreen></iframe>
                </div>

                <div class="d-flex flex-column flex-sm-row align-items-sm-center justify-content-between gap-2 small">
                    <span class="text-muted text-break">
                        Định vị theo: <strong id="admin-map-preview-query" class="text-dark">{{ $location['effective_map_query'] }}</strong>
                    </span>
                    <a id="admin-map-external-link"
                       href="{{ $location['maps_url'] }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="btn btn-outline-secondary btn-sm flex-shrink-0">
                        <i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i> Mở trên Google Maps
                    </a>
                </div>
            </section>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const previewBtn = document.getElementById('btn-preview-library-map');
        const detectBtn = document.getElementById('btn-detect-current-location');
        const statusBox = document.getElementById('location-detect-status');
        const addressInput = document.getElementById('library_address');
        const mapQueryInput = document.getElementById('library_map_query');
        const iframe = document.getElementById('admin-map-preview-iframe');
        const queryLabel = document.getElementById('admin-map-preview-query');
        const externalLink = document.getElementById('admin-map-external-link');
        const defaultDetectHtml = detectBtn?.innerHTML || '';

        function updateMapPreview(rawQuery) {
            const encoded = encodeURIComponent(rawQuery);
            if (iframe) {
                iframe.src = `https://maps.google.com/maps?q=${encoded}&t=&z=16&ie=UTF8&iwloc=&output=embed`;
            }
            if (externalLink) {
                externalLink.href = `https://www.google.com/maps/search/?api=1&query=${encoded}`;
            }
            if (queryLabel) {
                queryLabel.textContent = rawQuery;
            }
        }

        function showDetectStatus(variant, message) {
            if (!statusBox) return;
            statusBox.className = `alert alert-${variant} py-2 px-3 small mt-2 mb-0`;
            statusBox.textContent = message;
        }

        function setDetectLoading(loading) {
            if (!detectBtn) return;
            detectBtn.disabled = loading;
            if (loading) {
                detectBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Đang lấy vị trí...';
            } else {
                detectBtn.innerHTML = defaultDetectHtml;
            }
        }

        previewBtn?.addEventListener('click', function () {
            const rawQuery = (mapQueryInput?.value || '').trim() || (addressInput?.value || '').trim();
            if (!rawQuery) {
                addressInput?.focus();
                return;
            }

            updateMapPreview(rawQuery);
        });

        detectBtn?.addEventListener('click', function () {
            if (!navigator.geolocation) {
                showDetectStatus('warning', 'Trình duyệt hiện tại không hỗ trợ định vị vị trí.');
                return;
            }

            if (!window.isSecureContext) {
                showDetectStatus('warning', 'Trình duyệt yêu cầu kết nối HTTPS hoặc localhost để lấy vị trí hiện tại.');
                return;
            }

            setDetectLoading(true);
            showDetectStatus('info', 'Đang yêu cầu quyền truy cập vị trí từ trình duyệt...');

            navigator.geolocation.getCurrentPosition(
                async function (position) {
                    const lat = position.coords.latitude.toFixed(6);
                    const lng = position.coords.longitude.toFixed(6);
                    const coords = `${lat}, ${lng}`;
                    const accuracy = Number.isFinite(position.coords.accuracy)
                        ? Math.round(position.coords.accuracy)
                        : null;
                    const accuracySuffix = accuracy !== null ? ` (độ chính xác ±${accuracy}m)` : '';

                    if (mapQueryInput) {
                        mapQueryInput.value = coords;
                    }
                    updateMapPreview(coords);

                    const reverseUrl = detectBtn.getAttribute('data-reverse-url');
                    if (!reverseUrl) {
                        showDetectStatus('success', `Đã lấy tọa độ ${coords}${accuracySuffix}. Nhấn "Lưu địa chỉ" để áp dụng.`);
                        setDetectLoading(false);
                        return;
                    }

                    try {
                        const response = await fetch(
                            `${reverseUrl}?lat=${encodeURIComponent(lat)}&lng=${encodeURIComponent(lng)}`,
                            {
                                headers: {
                                    Accept: 'application/json',
                                    'X-Requested-With': 'XMLHttpRequest',
                                },
                            }
                        );
                        const data = await response.json();

                        if (response.ok && data.ok && data.address && addressInput) {
                            addressInput.value = data.address;
                            showDetectStatus(
                                'success',
                                `${data.message} Tọa độ: ${coords}${accuracySuffix}.`
                            );
                        } else {
                            showDetectStatus(
                                'warning',
                                data.message || `Đã lấy tọa độ ${coords}${accuracySuffix} nhưng chưa tra được địa chỉ tự động.`
                            );
                        }
                    } catch {
                        showDetectStatus(
                            'warning',
                            `Đã lấy tọa độ ${coords}${accuracySuffix} và cập nhật bản đồ, nhưng không thể tra cứu địa chỉ tự động lúc này.`
                        );
                    } finally {
                        setDetectLoading(false);
                    }
                },
                function (error) {
                    let message = 'Không thể xác định vị trí hiện tại. Vui lòng thử lại hoặc nhập thủ công.';
                    if (error.code === 1) {
                        message = 'Bạn đã từ chối quyền truy cập vị trí trên trình duyệt. Vui lòng cấp quyền vị trí để sử dụng tính năng này.';
                    } else if (error.code === 2) {
                        message = 'Không xác định được vị trí từ thiết bị. Vui lòng kiểm tra GPS/mạng và thử lại.';
                    } else if (error.code === 3) {
                        message = 'Hết thời gian chờ lấy vị trí. Vui lòng thử lại.';
                    }

                    showDetectStatus('danger', message);
                    setDetectLoading(false);
                },
                {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0,
                }
            );
        });
    });
</script>
@endpush
@endsection
