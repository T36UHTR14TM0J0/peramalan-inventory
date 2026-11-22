<!-- TOAST CONTAINER MODERN & ELEGAN -->
<div id="toastNotificationContainer" class="toast-floating-container" aria-live="polite" aria-atomic="true"></div>

<style>
    .toast-floating-container {
        position: fixed;
        top: 24px;
        right: 24px;
        z-index: 999999;
        display: flex;
        flex-direction: column;
        gap: 12px;
        max-width: 400px;
        width: calc(100% - 48px);
        pointer-events: none;
    }

    .modern-toast-item {
        pointer-events: auto;
        position: relative;
        background: #FFFFFF;
        border-radius: 14px;
        box-shadow: 0 14px 38px rgba(15, 23, 42, 0.12), 0 4px 12px rgba(15, 23, 42, 0.05);
        border: 1px solid #E2E8F0;
        overflow: hidden;
        display: flex;
        align-items: flex-start;
        padding: 14px 16px;
        gap: 14px;
        animation: toastEnter 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        transition: transform 0.25s ease, opacity 0.25s ease;
    }

    .modern-toast-item.toast-hiding {
        animation: toastExit 0.3s cubic-bezier(0.7, 0, 0.84, 0) forwards;
    }

    @keyframes toastEnter {
        from {
            opacity: 0;
            transform: translateX(115%) scale(0.96);
        }
        to {
            opacity: 1;
            transform: translateX(0) scale(1);
        }
    }

    @keyframes toastExit {
        from {
            opacity: 1;
            transform: translateX(0) scale(1);
        }
        to {
            opacity: 0;
            transform: translateX(115%) scale(0.92);
        }
    }

    /* Icon Box per Tipe */
    .toast-icon-wrapper {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
        flex-shrink: 0;
    }

    .toast-type-success .toast-icon-wrapper {
        background: #ECFDF5;
        color: #10B981;
        border: 1px solid #A7F3D0;
    }

    .toast-type-error .toast-icon-wrapper {
        background: #FEF2F2;
        color: #EF4444;
        border: 1px solid #FECACA;
    }

    .toast-type-warning .toast-icon-wrapper {
        background: #FFFBEB;
        color: #F59E0B;
        border: 1px solid #FDE68A;
    }

    .toast-type-info .toast-icon-wrapper {
        background: #EFF6FF;
        color: #2563EB;
        border: 1px solid #BFDBFE;
    }

    /* Body Text */
    .toast-content-wrapper {
        flex: 1;
        min-width: 0;
    }

    .toast-title {
        font-size: 13.5px;
        font-weight: 700;
        color: #0F172A;
        margin-bottom: 2px;
        line-height: 1.3;
    }

    .toast-message {
        font-size: 12.5px;
        color: #475569;
        line-height: 1.45;
        word-break: break-word;
    }

    /* Close Button */
    .toast-close-btn {
        background: none;
        border: none;
        color: #94A3B8;
        font-size: 16px;
        cursor: pointer;
        padding: 4px;
        line-height: 1;
        border-radius: 6px;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-left: 2px;
        margin-top: -2px;
    }

    .toast-close-btn:hover {
        color: #0F172A;
        background: #F1F5F9;
    }

    /* Progress Bar */
    .toast-progress-bar {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        width: 100%;
        transform-origin: left;
    }

    .toast-type-success .toast-progress-bar {
        background: #10B981;
    }

    .toast-type-error .toast-progress-bar {
        background: #EF4444;
    }

    .toast-type-warning .toast-progress-bar {
        background: #F59E0B;
    }

    .toast-type-info .toast-progress-bar {
        background: #2563EB;
    }

    @media (max-width: 480px) {
        .toast-floating-container {
            top: 16px;
            right: 16px;
            left: 16px;
            width: auto;
            max-width: none;
        }
    }
</style>

<script>
    window.showToast = function(type, message, title = null, duration = 4500) {
        const container = document.getElementById('toastNotificationContainer');
        if (!container) return;

        const defaultTitles = {
            success: 'Berhasil',
            error: 'Terjadi Kesalahan',
            warning: 'Peringatan',
            info: 'Informasi'
        };

        const icons = {
            success: 'bi-check-circle-fill',
            error: 'bi-x-circle-fill',
            warning: 'bi-exclamation-triangle-fill',
            info: 'bi-info-circle-fill'
        };

        const toastTitle = title || defaultTitles[type] || 'Notifikasi';
        const iconClass = icons[type] || 'bi-bell-fill';

        const toastItem = document.createElement('div');
        toastItem.className = `modern-toast-item toast-type-${type}`;
        toastItem.setAttribute('role', 'alert');

        toastItem.innerHTML = `
            <div class="toast-icon-wrapper">
                <i class="bi ${iconClass}"></i>
            </div>
            <div class="toast-content-wrapper">
                <div class="toast-title">${toastTitle}</div>
                <div class="toast-message">${message}</div>
            </div>
            <button type="button" class="toast-close-btn" aria-label="Tutup notifikasi">
                <i class="bi bi-x-lg"></i>
            </button>
            <div class="toast-progress-bar"></div>
        `;

        container.appendChild(toastItem);

        const progressBar = toastItem.querySelector('.toast-progress-bar');
        const closeBtn = toastItem.querySelector('.toast-close-btn');

        let startTime = Date.now();
        let remaining = duration;
        let timer = null;
        let isPaused = false;

        function startTimer() {
            if (progressBar) {
                progressBar.style.transition = `width ${remaining}ms linear`;
                progressBar.style.width = '0%';
            }
            timer = setTimeout(dismissToast, remaining);
        }

        function pauseTimer() {
            if (isPaused) return;
            isPaused = true;
            clearTimeout(timer);
            remaining -= (Date.now() - startTime);
            if (progressBar) {
                const computedWidth = window.getComputedStyle(progressBar).width;
                progressBar.style.transition = 'none';
                progressBar.style.width = computedWidth;
            }
        }

        function resumeTimer() {
            if (!isPaused) return;
            isPaused = false;
            startTime = Date.now();
            startTimer();
        }

        function dismissToast() {
            clearTimeout(timer);
            toastItem.classList.add('toast-hiding');
            toastItem.addEventListener('animationend', () => {
                toastItem.remove();
            }, { once: true });
        }

        closeBtn.addEventListener('click', dismissToast);
        toastItem.addEventListener('mouseenter', pauseTimer);
        toastItem.addEventListener('mouseleave', resumeTimer);

        // Start animation
        setTimeout(() => {
            startTimer();
        }, 50);
    };

    // Auto-trigger flash sessions dari Laravel
    document.addEventListener('DOMContentLoaded', function () {
        @if(session('success'))
            window.showToast('success', {!! json_encode(session('success')) !!}, 'Berhasil');
        @endif

        @if(session('error'))
            window.showToast('error', {!! json_encode(session('error')) !!}, 'Gagal');
        @endif

        @if(session('warning'))
            window.showToast('warning', {!! json_encode(session('warning')) !!}, 'Peringatan');
        @endif

        @if(session('info'))
            window.showToast('info', {!! json_encode(session('info')) !!}, 'Informasi');
        @endif

        @if(session('status'))
            window.showToast('info', {!! json_encode(session('status')) !!}, 'Status');
        @endif
    });
</script>
