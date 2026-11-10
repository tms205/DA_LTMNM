@props(['counts' => [], 'total' => 0])

@php
    $size = 200;
    $cx = $size / 2;
    $cy = $size / 2;
    $outerR = 80;
    $innerR = 52;
    
    $activeSlices = array_values(array_filter($counts, fn($item) => ($item['count'] ?? 0) > 0));
    $activeCount = count($activeSlices);
    
    $slicesWithAngles = [];
    $currentAngle = -M_PI / 2;
    
    foreach ($activeSlices as $item) {
        $sliceAngle = ($total > 0) ? ($item['count'] / $total) * (2 * M_PI) : 0;
        $effectiveGap = ($activeCount > 1) ? min(0.04, $sliceAngle * 0.2) : 0;
        $startAngle = $currentAngle + $effectiveGap / 2;
        $endAngle = $currentAngle + $sliceAngle - $effectiveGap / 2;
        $midAngle = ($startAngle + $endAngle) / 2;
        $currentAngle += $sliceAngle;
        
        $popDistance = 8;
        $popX = cos($midAngle) * $popDistance;
        $popY = sin($midAngle) * $popDistance;
        
        $angleDelta = $endAngle - $startAngle;
        if ($angleDelta >= 2 * M_PI - 0.001) {
            $midA = $startAngle + M_PI;
            $x1 = round($cx + $outerR * cos($startAngle), 2); $y1 = round($cy + $outerR * sin($startAngle), 2);
            $x2 = round($cx + $outerR * cos($midA), 2);       $y2 = round($cy + $outerR * sin($midA), 2);
            $x3 = round($cx + $innerR * cos($midA), 2);       $y3 = round($cy + $innerR * sin($midA), 2);
            $x4 = round($cx + $innerR * cos($startAngle), 2); $y4 = round($cy + $innerR * sin($startAngle), 2);
            $p1 = "M {$x1} {$y1} A {$outerR} {$outerR} 0 1 1 {$x2} {$y2} L {$x3} {$y3} A {$innerR} {$innerR} 0 1 0 {$x4} {$y4} Z";
            
            $x5 = round($cx + $outerR * cos($midA), 2);       $y5 = round($cy + $outerR * sin($midA), 2);
            $x6 = round($cx + $outerR * cos($endAngle), 2);   $y6 = round($cy + $outerR * sin($endAngle), 2);
            $x7 = round($cx + $innerR * cos($endAngle), 2);   $y7 = round($cy + $innerR * sin($endAngle), 2);
            $x8 = round($cx + $innerR * cos($midA), 2);       $y8 = round($cy + $innerR * sin($midA), 2);
            $p2 = "M {$x5} {$y5} A {$outerR} {$outerR} 0 1 1 {$x6} {$y6} L {$x7} {$y7} A {$innerR} {$innerR} 0 1 0 {$x8} {$y8} Z";
            $pathData = "{$p1} {$p2}";
        } else {
            $x1 = round($cx + $outerR * cos($startAngle), 2);
            $y1 = round($cy + $outerR * sin($startAngle), 2);
            $x2 = round($cx + $outerR * cos($endAngle), 2);
            $y2 = round($cy + $outerR * sin($endAngle), 2);
            $x3 = round($cx + $innerR * cos($endAngle), 2);
            $y3 = round($cy + $innerR * sin($endAngle), 2);
            $x4 = round($cx + $innerR * cos($startAngle), 2);
            $y4 = round($cy + $innerR * sin($startAngle), 2);
            $largeArc = ($angleDelta > M_PI) ? 1 : 0;
            $pathData = "M {$x1} {$y1} A {$outerR} {$outerR} 0 {$largeArc} 1 {$x2} {$y2} L {$x3} {$y3} A {$innerR} {$innerR} 0 {$largeArc} 0 {$x4} {$y4} Z";
        }
        
        $percentage = ($total > 0) ? number_format(($item['count'] / $total) * 100, 1) : '0';
        $slicesWithAngles[] = array_merge($item, [
            'pathData' => $pathData,
            'popX' => round($popX, 2),
            'popY' => round($popY, 2),
            'percentage' => $percentage,
        ]);
    }
@endphp

<div class="donut-distribution-card stat-chart" data-donut-total="{{ $total }}">
    <!-- Vùng Biểu đồ tròn SVG -->
    <div class="donut-chart-wrapper stat-chart position-relative d-flex justify-content-center pt-3 pb-2">
        <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 {{ $size }} {{ $size }}" style="overflow: visible;" role="img" aria-label="Biểu đồ phân bổ phiếu mượn">
            @if ($total === 0)
                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ ($outerR + $innerR) / 2 }}" fill="none" stroke="var(--border-light)" stroke-width="{{ $outerR - $innerR }}" stroke-dasharray="6 6" opacity="0.6" />
            @else
                @foreach ($slicesWithAngles as $slice)
                    <path d="{{ $slice['pathData'] }}" 
                          fill="{{ $slice['color'] }}" 
                          class="donut-slice"
                          data-status="{{ $slice['status'] }}"
                          data-label="{{ $slice['label'] }}"
                          data-count="{{ $slice['count'] }}"
                          data-color="{{ $slice['color'] }}"
                          data-percentage="{{ $slice['percentage'] }}"
                          data-pop-x="{{ $slice['popX'] }}"
                          data-pop-y="{{ $slice['popY'] }}"
                          style="transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.25s ease, opacity 0.2s ease; cursor: pointer;" />
                @endforeach
            @endif
        </svg>

        <!-- Nội dung tương tác ở tâm biểu đồ Donut -->
        <div class="donut-center-info position-absolute top-50 start-50 translate-middle text-center d-flex flex-column align-items-center justify-content-center pe-none"
             style="width: {{ $innerR * 2 }}px; height: {{ $innerR * 2 }}px; border-radius: 50%;">
            <span class="donut-center-count" style="font-size: 22px; font-weight: 800; color: var(--text-primary); line-height: 1;">
                {{ $total }}
            </span>
            <span class="donut-center-label" style="font-size: 11px; color: var(--text-muted); margin-top: 3px;">
                Tổng phiếu
            </span>
            <span class="donut-center-sub d-none" style="font-size: 10px; color: var(--text-muted);"></span>
        </div>
    </div>

    <!-- Danh sách chỉ mục (Legend / Breakdown List) -->
    <div class="donut-legend-list px-4 pb-3 d-flex flex-column gap-2">
        @foreach ($counts as $item)
            @php
                $percentage = ($total > 0) ? number_format(($item['count'] / $total) * 100, 1) : '0';
            @endphp
            <div class="donut-legend-row d-flex align-items-center justify-content-between py-1 px-2 rounded"
                 data-status="{{ $item['status'] }}"
                 data-label="{{ $item['label'] }}"
                 data-count="{{ $item['count'] }}"
                 data-color="{{ $item['color'] }}"
                 data-percentage="{{ $percentage }}"
                 style="cursor: pointer; transition: all 0.18s ease;">
                <div class="d-flex align-items-center gap-2">
                    <span class="legend-color-dot" style="width: 9px; height: 9px; border-radius: 50%; background-color: {{ $item['color'] }}; flex-shrink: 0;"></span>
                    <span class="legend-label" style="font-size: 12.5px; font-weight: 500; color: var(--text-secondary);">
                        {{ $item['label'] }}
                    </span>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <span class="legend-percent text-muted" style="font-size: 11px; font-variant-numeric: tabular-nums;">
                        {{ $percentage }}%
                    </span>
                    <strong class="legend-count" style="font-size: 13px; font-weight: 700; color: var(--text-primary); font-variant-numeric: tabular-nums; min-width: 22px; text-align: right;">
                        {{ $item['count'] }}
                    </strong>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Link xem chi tiết -->
    <a href="{{ route('admin.phieu-muons.index') }}" class="panel-footer-link d-flex align-items-center justify-content-between px-4 py-3" style="border-top: 1px solid var(--border-subtle); font-size: 12px; color: var(--primary-accent); font-weight: 600; text-decoration: none;">
        <span>Chi tiết mượn trả</span>
        <i class="bi bi-arrow-right"></i>
    </a>
</div>
