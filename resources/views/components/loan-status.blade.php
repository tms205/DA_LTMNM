@props(['phieuMuon'])

@php
    $status = $phieuMuon->trangThaiHienThi();
    $config = match ($status) {
        'dang_muon' => [
            'label' => 'Đang mượn',
            'class' => 'badge-clean badge-info',
            'dotColor' => '#0284c7',
        ],
        'da_tra' => [
            'label' => 'Đã trả',
            'class' => 'badge-clean badge-success',
            'dotColor' => '#059669',
        ],
        'qua_han' => [
            'label' => 'Quá hạn',
            'class' => 'badge-clean badge-danger',
            'dotColor' => '#dc2626',
        ],
        'cho_duyet' => [
            'label' => 'Chờ duyệt mượn',
            'class' => 'badge-clean badge-warning',
            'dotColor' => '#d97706',
        ],
        'cho_xac_nhan_tra' => [
            'label' => 'Chờ xác nhận trả',
            'class' => 'badge-clean badge-purple',
            'dotColor' => '#7c3aed',
        ],
        'tu_choi' => [
            'label' => 'Từ chối mượn',
            'class' => 'badge-clean badge-danger',
            'dotColor' => '#dc2626',
        ],
        default => [
            'label' => $status,
            'class' => 'badge-clean badge-neutral',
            'dotColor' => '#64748b',
        ],
    };
@endphp

<span class="{{ $config['class'] }}">
    <span class="badge-dot" style="background-color: {{ $config['dotColor'] }};"></span>
    <span>{{ $config['label'] }}</span>
</span>
@if ($status === 'cho_xac_nhan_tra' && $phieuMuon->isQuaHan())
    <span class="badge-clean badge-danger ms-1">
        <span class="badge-dot" style="background-color: #dc2626;"></span>
        <span>Quá hạn</span>
    </span>
@endif
