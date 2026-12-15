@props([
    'title',
    'subtitle' => null,
    'icon' => null,
    'badge' => null,
    'category' => null,
    'backUrl' => null,
    'asCard' => true,
    'actions' => null,
])

<div class="page-header-wrapper {{ $asCard ? 'page-header-card' : '' }} d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3">
    <div class="d-flex align-items-center gap-3 header-left-block">
        @if($backUrl)
            <a href="{{ $backUrl }}" class="btn-back-header" title="Kembali">
                <i class="bi bi-arrow-left"></i>
            </a>
        @endif

        @if($icon)
            <div class="header-icon-box shadow-xs">
                <i class="bi {{ $icon }}"></i>
            </div>
        @endif

        <div class="header-text-block">
            @if($category)
                <div class="category-tag-wrapper">
                    <span class="badge-category">{{ $category }}</span>
                </div>
            @endif

            <div class="d-flex align-items-center gap-2 flex-wrap">
                <h1 class="page-header-title mb-0">{{ $title }}</h1>
                @if($badge)
                    <span class="badge-counter-pill">
                        {{ $badge }}
                    </span>
                @endif
            </div>

            @if($subtitle)
                <p class="page-header-subtitle mb-0">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @if(!$slot->isEmpty() || !empty($actions))
        <div class="header-actions-box d-flex align-items-center gap-2 flex-wrap w-100 w-md-auto justify-content-start justify-content-md-end">
            {{ $slot }}
            {{ $actions ?? '' }}
        </div>
    @endif
</div>

<style>
    .page-header-wrapper.page-header-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 20px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04), 0 1px 2px rgba(0, 0, 0, 0.02);
    }
    .header-left-block {
        gap: 15px !important;
    }
    .header-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        background: linear-gradient(135deg, #172B4D 0%, #2563EB 100%);
        color: #FFFFFF;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.22);
        margin-right: 4px;
    }
    .header-text-block {
        display: flex;
        flex-direction: column;
        justify-content: center;
    }
    .category-tag-wrapper {
        margin-bottom: 4px;
    }
    .badge-category {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.7px;
        color: #2563EB;
        background: #EFF6FF;
        border: 1px solid #DBEAFE;
        padding: 2px 7.5px;
        border-radius: 5px;
        display: inline-block;
        line-height: 1.3;
    }
    .page-header-title {
        font-size: 17.5px;
        font-weight: 800;
        color: #0F172A;
        letter-spacing: -0.3px;
        line-height: 1.25;
    }
    .page-header-subtitle {
        font-size: 12px;
        color: #64748B;
        line-height: 1.4;
        margin-top: 3px;
    }
    .badge-counter-pill {
        font-size: 11px;
        font-weight: 600;
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
        padding: 1.5px 8px;
        border-radius: 999px;
    }
    .btn-back-header {
        width: 36px;
        height: 36px;
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        color: #475569;
        font-size: 14px;
        text-decoration: none;
        transition: all 0.15s ease;
        flex-shrink: 0;
    }
    .btn-back-header:hover {
        background: #F8FAFC;
        color: #2563EB;
        border-color: #93C5FD;
        transform: translateX(-1.5px);
    }
    .btn-back-header:hover {
    background: #F8FAFC;
    color: #2563EB;
    border-color: #93C5FD;
    transform: translateX(-1.5px);
}

@media (min-width: 768px) {
    .header-left-block {
        flex-shrink: 0;
    }

    .header-text-block {
        min-width: max-content;
    }

    .header-actions-box {
        width: auto !important;
        flex-shrink: 0;
    }
}
</style>
