@props([
    'type' => 'neutral',
    'icon' => null,
    'pill' => true,
])

@php
    $typeClasses = [
        'success' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'danger'  => 'bg-rose-50 text-rose-700 border-rose-200',
        'warning' => 'bg-amber-50 text-amber-700 border-amber-200',
        'info'    => 'bg-sky-50 text-sky-700 border-sky-200',
        'primary' => 'bg-blue-50 text-blue-700 border-blue-200',
        'purple'  => 'bg-purple-50 text-purple-700 border-purple-200',
        'navy'    => 'bg-slate-100 text-slate-800 border-slate-300',
        'neutral' => 'bg-slate-50 text-slate-600 border-slate-200',
    ][$type] ?? 'bg-slate-50 text-slate-600 border-slate-200';
@endphp

<span class="custom-badge {{ $typeClasses }} {{ $pill ? 'rounded-pill' : 'rounded-1' }}">
    @if($icon)
        <i class="bi {{ $icon }} me-1" style="font-size: 9.5px;"></i>
    @endif
    {{ $slot }}
</span>

<style>
    .custom-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        font-size: 10.5px;
        font-weight: 600;
        border: 1px solid transparent;
        line-height: 1.3;
        letter-spacing: 0.1px;
    }
    .bg-emerald-50 { background-color: #ECFDF5; }
    .text-emerald-700 { color: #047857; }
    .border-emerald-200 { border-color: #A7F3D0; }

    .bg-rose-50 { background-color: #FFF1F2; }
    .text-rose-700 { color: #BE123C; }
    .border-rose-200 { border-color: #FECDD3; }

    .bg-amber-50 { background-color: #FFFBEB; }
    .text-amber-700 { color: #B45309; }
    .border-amber-200 { border-color: #FDE68A; }

    .bg-sky-50 { background-color: #F0F9FF; }
    .text-sky-700 { color: #0369A1; }
    .border-sky-200 { border-color: #BAE6FD; }

    .bg-blue-50 { background-color: #EFF6FF; }
    .text-blue-700 { color: #1D4ED8; }
    .border-blue-200 { border-color: #BFDBFE; }

    .bg-purple-50 { background-color: #FAF5FF; }
    .text-purple-700 { color: #7E22CE; }
    .border-purple-200 { border-color: #E9D5FF; }

    .bg-slate-100 { background-color: #F1F5F9; }
    .text-slate-800 { color: #1E293B; }
    .border-slate-300 { border-color: #CBD5E1; }

    .bg-slate-50 { background-color: #F8FAFC; }
    .text-slate-600 { color: #475569; }
    .border-slate-200 { border-color: #E2E8F0; }
</style>
