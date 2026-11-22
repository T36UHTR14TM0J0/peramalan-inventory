@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => '',
    'placeholder' => '',
    'icon' => null,
    'required' => false,
    'helper' => null,
    'id' => null,
])

@php
    $inputId = $id ?? $name;
    $hasError = $errors->has($name);
@endphp

<div class="form-group mb-0">
    @if($label)
        <label for="{{ $inputId }}" class="form-label fw-semibold text-slate-800 small mb-1 d-flex align-items-center justify-content-between" style="font-size: 11.5px;">
            <span>
                {{ $label }}
                @if($required)
                    <span class="text-danger ms-0.5">*</span>
                @endif
            </span>
        </label>
    @endif

    <div class="input-wrapper position-relative d-flex align-items-center">
        @if($icon)
            <i class="bi {{ $icon }} custom-input-icon"></i>
        @endif

        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $inputId }}"
            value="{{ old($name, $value) }}"
            placeholder="{{ $placeholder }}"
            {{ $attributes->merge([
                'class' => 'form-control custom-input ' . ($icon ? 'has-icon ' : '') . ($hasError ? 'is-invalid' : '')
            ]) }}
        >
    </div>

    @if($helper && !$hasError)
        <div class="form-text text-muted mt-0.5" style="font-size: 11px;">{{ $helper }}</div>
    @endif

    @error($name)
        <div class="text-danger fw-semibold mt-1 d-flex align-items-center gap-1" style="font-size: 11px;">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span>{{ $message }}</span>
        </div>
    @enderror
</div>

<style>
    .custom-input {
        height: 37px;
        border-radius: 8px;
        border: 1.5px solid #E2E8F0;
        background-color: #F8FAFC;
        font-size: 12.5px;
        color: #0F172A;
        padding: 0 12px;
        transition: all 0.2s;
    }
    .custom-input:focus {
        background-color: #FFFFFF;
        border-color: #2563EB;
        box-shadow: 0 0 0 2.5px rgba(37, 99, 235, 0.12);
        color: #0F172A;
    }
    .custom-input.has-icon {
        padding-left: 34px;
    }
    .custom-input-icon {
        position: absolute;
        left: 11px;
        top: 50%;
        transform: translateY(-50%);
        color: #94A3B8;
        font-size: 14px;
        line-height: 1;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        z-index: 2;
    }
    .custom-input-icon::before {
        vertical-align: 0 !important;
        line-height: 1 !important;
    }
    .custom-input:focus + .custom-input-icon,
    .input-wrapper:focus-within .custom-input-icon {
        color: #2563EB;
    }
    .custom-input.is-invalid {
        border-color: #EF4444 !important;
        background-color: #FEF2F2 !important;
    }
</style>
