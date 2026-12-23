<!-- TOAST MODAL CONTAINER MODERN & ELEGAN -->
<div id="toastNotificationContainer" class="toast-modal-backdrop" aria-live="polite" aria-atomic="true"></div>

<style>
    .toast-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 999999;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 12px;
        padding: 16px;
        background: rgba(15, 23, 42, 0.45);
        backdrop-filter: blur(3px);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.22s ease, visibility 0.22s ease;
    }

    .toast-modal-backdrop.is-open {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .modern-toast-item {
        pointer-events: auto;
        position: relative;
        width: 100%;
        max-width: 420px;
        background: #FFFFFF;
        border-radius: 16px;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18), 0 4px 12px rgba(15, 23, 42, 0.06);
        border: 1px solid #E2E8F0;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        align-items: center;
        text-align: center;
        padding: 26px 24px 22px;
        gap: 10px;
        animation: toastEnter 0.28s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }

    .modern-toast-item.toast-hiding {
        animation: toastExit 0.22s cubic-bezier(0.7, 0, 0.84, 0) forwards;
    }

    @keyframes toastEnter {
        from {
            opacity: 0;
            transform: scale(0.92);
        }
        to {
            opacity: 1;
            transform: scale(1);
        }
    }

    @keyframes toastExit {
        from {
            opacity: 1;
            transform: scale(1);
        }
        to {
            opacity: 0;
            transform: scale(0.92);
        }
    }

    /* Icon Box per Tipe */
    .toast-icon-wrapper {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        flex-shrink: 0;
        margin-bottom: 4px;
    }

    .toast-type-success .toast-icon-wrapper {
        background: #ECFDF5;
        color: #10B981;
        border: 2px solid #A7F3D0;
    }

    .toast-type-error .toast-icon-wrapper {
        background: #FEF2F2;
        color: #EF4444;
        border: 2px solid #FECACA;
    }

    .toast-type-warning .toast-icon-wrapper {
        background: #FFFBEB;
        color: #F59E0B;
        border: 2px solid #FDE68A;
    }

    .toast-type-info .toast-icon-wrapper {
        background: #EFF6FF;
        color: #2563EB;
        border: 2px solid #BFDBFE;
    }

    /* Body Text */
    .toast-content-wrapper {
        width: 100%;
        min-width: 0;
    }

    .toast-title {
        font-size: 16.5px;
        font-weight: 800;
        color: #0F172A;
        margin-bottom: 6px;
        line-height: 1.35;
    }

    .toast-message {
        font-size: 13px;
        color: #475569;
        line-height: 1.5;
        word-break: break-word;
    }

    /* Action & Close Button */
    .toast-modal-actions {
        margin-top: 8px;
        display: flex;
        justify-content: center;
        width: 100%;
    }

    .toast-confirm-btn {
        border: none;
        border-radius: 8px;
        font-size: 12.5px;
        font-weight: 700;
        padding: 9px 24px;
        color: #FFFFFF;
        cursor: pointer;
        transition: all 0.15s ease;
        outline: none;
    }

    .toast-confirm-btn:hover {
        transform: translateY(-1px);
        filter: brightness(1.05);
    }

    .toast-type-success .toast-confirm-btn {
        background: linear-gradient(135deg, #059669 0%, #10B981 100%);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.28);
    }

    .toast-type-error .toast-confirm-btn {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%);
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.28);
    }

    .toast-type-warning .toast-confirm-btn {
        background: linear-gradient(135deg, #D97706 0%, #F59E0B 100%);
        box-shadow: 0 4px 12px rgba(245, 158, 11, 0.28);
    }

    .toast-type-info .toast-confirm-btn {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%);
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.28);
    }

    .toast-close-btn {
        position: absolute;
        top: 12px;
        right: 12px;
        background: none;
        border: none;
        color: #94A3B8;
        font-size: 15px;
        cursor: pointer;
        padding: 5px;
        line-height: 1;
        border-radius: 6px;
        transition: all 0.2s;
        display: flex;
        align-items: center;
        justify-content: center;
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
        toastItem.setAttribute('role', 'dialog');
        toastItem.setAttribute('aria-modal', 'true');

        toastItem.innerHTML = `
            <button type="button" class="toast-close-btn" aria-label="Tutup notifikasi">
                <i class="bi bi-x-lg"></i>
            </button>
            <div class="toast-icon-wrapper">
                <i class="bi ${iconClass}"></i>
            </div>
            <div class="toast-content-wrapper">
                <div class="toast-title">${toastTitle}</div>
                <div class="toast-message">${message}</div>
            </div>
            <div class="toast-modal-actions">
                <button type="button" class="toast-confirm-btn">Mengerti</button>
            </div>
            <div class="toast-progress-bar"></div>
        `;

        container.appendChild(toastItem);
        container.classList.add('is-open');

        const progressBar = toastItem.querySelector('.toast-progress-bar');
        const closeBtn = toastItem.querySelector('.toast-close-btn');
        const confirmBtn = toastItem.querySelector('.toast-confirm-btn');

        let startTime = Date.now();
        let remaining = duration;
        let timer = null;
        let isPaused = false;
        let isDismissed = false;

        function startTimer() {
            if (isDismissed || remaining <= 0) return;
            if (progressBar) {
                progressBar.style.transition = `width ${remaining}ms linear`;
                progressBar.style.width = '0%';
            }
            timer = setTimeout(dismissToast, remaining);
        }

        function pauseTimer() {
            if (isPaused || isDismissed) return;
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
            if (!isPaused || isDismissed) return;
            isPaused = false;
            startTime = Date.now();
            startTimer();
        }

        function dismissToast() {
            if (isDismissed) return;
            isDismissed = true;
            clearTimeout(timer);
            document.removeEventListener('keydown', onKeyDown);
            toastItem.classList.add('toast-hiding');
            toastItem.addEventListener('animationend', () => {
                toastItem.remove();
                if (!container.querySelector('.modern-toast-item')) {
                    container.classList.remove('is-open');
                }
            }, { once: true });
        }

        function onKeyDown(e) {
            if (e.key === 'Escape') {
                dismissToast();
            }
        }

        closeBtn.addEventListener('click', dismissToast);
        confirmBtn.addEventListener('click', dismissToast);
        container.addEventListener('click', function (e) {
            if (e.target === container) {
                dismissToast();
            }
        });
        document.addEventListener('keydown', onKeyDown);

        toastItem.addEventListener('mouseenter', pauseTimer);
        toastItem.addEventListener('mouseleave', resumeTimer);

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
