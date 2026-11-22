@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'badge' => null,
    'headerAction' => null,
    'noPadding' => false,
    'footer' => null,
])

<div {{ $attributes->merge(['class' => 'modern-card']) }}>
    @if($title || $icon || $badge || $headerAction || $subtitle)
        <div class="modern-card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
            <div class="d-flex align-items-center gap-2">
                @if($icon)
                    <div class="modern-card-header-icon">
                        <i class="bi {{ $icon }}"></i>
                    </div>
                @endif
                <div>
                    <div class="d-flex align-items-center gap-1.5">
                        @if($title)
                            <h2 class="modern-card-title mb-0">{{ $title }}</h2>
                        @endif
                        @if($badge)
                            <span class="badge-header-counter">
                                {{ $badge }}
                            </span>
                        @endif
                    </div>
                    @if($subtitle)
                        <p class="modern-card-subtitle mb-0">{{ $subtitle }}</p>
                    @endif
                </div>
            </div>

            @if($headerAction)
                <div class="modern-card-actions">
                    {{ $headerAction }}
                </div>
            @endif
        </div>
    @endif

    <div class="modern-card-body {{ $noPadding ? 'p-0' : 'p-2.5 p-md-3' }}">
        {{ $slot }}
    </div>

    @if($footer)
        <div class="modern-card-footer px-3 py-2 bg-slate-50 border-top">
            {{ $footer }}
        </div>
    @endif
</div>

<style>
    .modern-card {
        background: #FFFFFF;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.03);
        overflow: hidden;
        margin-bottom: 20px;
    }
    .modern-card-header {
        padding: 12px 18px;
        border-bottom: 1px solid #F1F5F9;
        background: #FFFFFF;
    }
    .modern-card-header-icon {
        width: 28px;
        height: 28px;
        border-radius: 7px;
        background: #EFF6FF;
        color: #2563EB;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13.5px;
        flex-shrink: 0;
    }
    .modern-card-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0F172A;
        letter-spacing: -0.2px;
    }
    .modern-card-subtitle {
        font-size: 11px;
        color: #64748B;
        margin-top: 1px;
    }
    .badge-header-counter {
        font-size: 11px;
        font-weight: 700;
        background: #EFF6FF;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
        padding: 2px 8px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        letter-spacing: 0.1px;
    }
    .bg-slate-50 {
        background-color: #F8FAFC;
    }
</style>
