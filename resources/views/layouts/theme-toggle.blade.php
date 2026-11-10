<div class="dropdown theme-toggle-dropdown d-inline-block">
    <button type="button" 
            class="icon-button theme-toggle-btn" 
            id="theme-toggle-btn" 
            data-bs-toggle="dropdown" 
            data-bs-display="static"
            aria-expanded="false" 
            title="Đổi giao diện (Sáng / Tối / Hệ thống)" 
            aria-label="Đổi giao diện">
        <i class="bi bi-sun theme-icon-sun" aria-hidden="true"></i>
        <i class="bi bi-moon-stars theme-icon-moon d-none" aria-hidden="true"></i>
        <span class="theme-auto-badge d-none" aria-hidden="true">Auto</span>
    </button>
    <ul class="dropdown-menu dropdown-menu-end theme-dropdown-menu shadow-sm" aria-labelledby="theme-toggle-btn">
        <li>
            <button type="button" class="dropdown-item theme-option-btn d-flex align-items-center gap-2" data-theme-value="light">
                <i class="bi bi-sun" aria-hidden="true"></i>
                <span class="flex-grow-1">Sáng</span>
                <i class="bi bi-check2 theme-check-icon d-none" aria-hidden="true"></i>
            </button>
        </li>
        <li>
            <button type="button" class="dropdown-item theme-option-btn d-flex align-items-center gap-2" data-theme-value="dark">
                <i class="bi bi-moon-stars" aria-hidden="true"></i>
                <span class="flex-grow-1">Tối</span>
                <i class="bi bi-check2 theme-check-icon d-none" aria-hidden="true"></i>
            </button>
        </li>
        <li>
            <button type="button" class="dropdown-item theme-option-btn d-flex align-items-center gap-2" data-theme-value="system">
                <i class="bi bi-display" aria-hidden="true"></i>
                <span class="flex-grow-1">Theo hệ thống</span>
                <i class="bi bi-check2 theme-check-icon d-none" aria-hidden="true"></i>
            </button>
        </li>
    </ul>
</div>
