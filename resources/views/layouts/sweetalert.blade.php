<!-- REUSABLE SWEETALERT2 INTEGRATION -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<style>
    /* Modern SweetAlert2 Custom Styling */
    div.swal2-container {
        z-index: 9999999 !important;
        backdrop-filter: blur(3px);
    }
    .swal2-modern-popup {
        border-radius: 16px !important;
        padding: 24px 22px !important;
        border: 1px solid #E2E8F0 !important;
        box-shadow: 0 20px 45px rgba(15, 23, 42, 0.18) !important;
        font-family: inherit !important;
        max-width: 440px !important;
        background: #FFFFFF !important;
    }
    .swal2-modern-title {
        font-size: 16.5px !important;
        font-weight: 800 !important;
        color: #0F172A !important;
        margin-bottom: 8px !important;
        line-height: 1.35 !important;
    }
    .swal2-modern-html {
        font-size: 13px !important;
        color: #475569 !important;
        margin: 0 !important;
        line-height: 1.5 !important;
    }
    .swal2-icon {
        margin: 0 auto 14px !important;
    }
    .swal2-icon.swal2-warning {
        border-color: #FECACA !important;
        color: #EF4444 !important;
        width: 60px !important;
        height: 60px !important;
    }
    .swal2-icon.swal2-warning .swal2-icon-content {
        font-size: 34px !important;
    }
    .swal2-icon.swal2-question {
        border-color: #BFDBFE !important;
        color: #2563EB !important;
        width: 60px !important;
        height: 60px !important;
    }
    .swal2-icon.swal2-question .swal2-icon-content {
        font-size: 34px !important;
    }
    .swal2-icon.swal2-success {
        border-color: #A7F3D0 !important;
        color: #10B981 !important;
        width: 60px !important;
        height: 60px !important;
    }
    .swal2-icon.swal2-info {
        border-color: #BAE6FD !important;
        color: #0284C7 !important;
        width: 60px !important;
        height: 60px !important;
    }
    .swal2-actions {
        margin-top: 20px !important;
        gap: 10px !important;
        width: 100% !important;
        justify-content: center !important;
    }
    .btn-sweet-cancel {
        background: #F1F5F9 !important;
        color: #475569 !important;
        border: 1px solid #CBD5E1 !important;
        border-radius: 8px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 8px 18px !important;
        cursor: pointer !important;
        transition: all 0.15s ease !important;
        outline: none !important;
    }
    .btn-sweet-cancel:hover {
        background: #E2E8F0 !important;
        color: #0F172A !important;
    }
    .btn-sweet-danger {
        background: linear-gradient(135deg, #DC2626 0%, #EF4444 100%) !important;
        color: #FFFFFF !important;
        border: none !important;
        border-radius: 8px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 8px 20px !important;
        cursor: pointer !important;
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3) !important;
        transition: all 0.15s ease !important;
        outline: none !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .btn-sweet-danger:hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 16px rgba(239, 68, 68, 0.4) !important;
        filter: brightness(1.05) !important;
    }
    .btn-sweet-primary {
        background: linear-gradient(135deg, #2563EB 0%, #1D4ED8 100%) !important;
        color: #FFFFFF !important;
        border: none !important;
        border-radius: 8px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 8px 20px !important;
        cursor: pointer !important;
        box-shadow: 0 4px 12px rgba(37, 99, 235, 0.3) !important;
        transition: all 0.15s ease !important;
        outline: none !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .btn-sweet-primary:hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 16px rgba(37, 99, 235, 0.4) !important;
        filter: brightness(1.05) !important;
    }
    .btn-sweet-success {
        background: linear-gradient(135deg, #059669 0%, #047857 100%) !important;
        color: #FFFFFF !important;
        border: none !important;
        border-radius: 8px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        padding: 8px 20px !important;
        cursor: pointer !important;
        box-shadow: 0 4px 12px rgba(5, 150, 105, 0.3) !important;
        transition: all 0.15s ease !important;
        outline: none !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .btn-sweet-success:hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 6px 16px rgba(5, 150, 105, 0.4) !important;
        filter: brightness(1.05) !important;
    }
</style>

<script>
    // Backup native alert & confirm for extreme fallbacks
    window.__nativeAlert = window.alert;
    window.__nativeConfirm = window.confirm;

    /**
     * Modern Alert (Drop-in replacement for window.alert)
     */
    window.showAlert = function(message, title = 'Pemberitahuan', icon = 'warning') {
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                html: `<div style="font-size: 13px; color: #475569; line-height: 1.5;">${message}</div>`,
                icon: icon,
                confirmButtonText: 'Mengerti',
                customClass: {
                    popup: 'swal2-modern-popup',
                    title: 'swal2-modern-title',
                    htmlContainer: 'swal2-modern-html',
                    confirmButton: icon === 'warning' ? 'btn-sweet-danger' : 'btn-sweet-primary',
                },
                buttonsStyling: false,
            });
        } else if (window.__nativeAlert) {
            window.__nativeAlert(message);
        }
    };

    // Override global alert agar semua alert otomatis tampil via SweetAlert2
    window.alert = function(msg) {
        window.showAlert(msg);
    };

    /**
     * Reusable Action Confirmation (SweetAlert2)
     */
    window.confirmAction = function(options = {}) {
        const title = options.title || 'Konfirmasi Tindakan';
        const message = options.message || options.text || 'Apakah Anda yakin ingin melanjutkan tindakan ini?';
        const icon = options.icon || (options.isDanger ? 'warning' : (options.isSuccess ? 'success' : 'question'));
        const confirmText = options.confirmText || options.confirmButtonText || 'Ya, Lanjutkan';
        const cancelText = options.cancelText || options.cancelButtonText || 'Batal';
        const isDanger = options.isDanger || false;
        const confirmClass = isDanger ? 'btn-sweet-danger' : (options.isSuccess ? 'btn-sweet-success' : 'btn-sweet-primary');

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                html: `<div style="font-size: 13px; color: #475569; line-height: 1.5;">${message}</div>`,
                icon: icon,
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: cancelText,
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    popup: 'swal2-modern-popup',
                    title: 'swal2-modern-title',
                    htmlContainer: 'swal2-modern-html',
                    confirmButton: confirmClass,
                    cancelButton: 'btn-sweet-cancel',
                },
                buttonsStyling: false,
            }).then((result) => {
                if (result.isConfirmed && typeof options.onConfirm === 'function') {
                    options.onConfirm();
                }
            });
        } else {
            if (window.__nativeConfirm ? window.__nativeConfirm(message) : true) {
                if (typeof options.onConfirm === 'function') {
                    options.onConfirm();
                }
            }
        }
    };

    /**
     * Reusable Form Submission Confirmation
     */
    window.confirmFormSubmit = function(formOrId, options = {}) {
        const form = typeof formOrId === 'string' ? document.getElementById(formOrId) : formOrId;
        if (!form) return;

        window.confirmAction({
            title: options.title || 'Konfirmasi Pengiriman',
            message: options.message || 'Apakah data yang diisi sudah sesuai dan siap diproses?',
            icon: options.icon || 'question',
            confirmText: options.confirmText || 'Ya, Proses Sekarang',
            cancelText: options.cancelText || 'Batal',
            isDanger: options.isDanger || false,
            isSuccess: options.isSuccess || false,
            onConfirm: function() {
                if (typeof options.beforeSubmit === 'function') {
                    options.beforeSubmit(form);
                }
                form.submit();
            }
        });
    };

    /**
     * Reusable SweetAlert2 Delete Confirmation
     * @param {string} actionUrl - URL target endpoint DELETE
     * @param {string} itemName - Nama item yang akan dihapus
     * @param {object} customConfig - Opsi kustom (opsional)
     */
    window.confirmDelete = function(actionUrl, itemName = '', customConfig = {}) {
        const title = customConfig.title || 'Hapus Data Ini?';
        const message = customConfig.message || 'Apakah Anda yakin ingin menghapus data ini? Tindakan ini permanen dan tidak dapat dibatalkan.';
        const targetHtml = itemName ? `
            <div style="margin-top: 10px; padding: 8px 12px; background: #F8FAFC; border: 1px solid #E2E8F0; border-radius: 8px; font-size: 12px; color: #1E293B; text-align: left; word-break: break-all;">
                <i class="bi bi-info-circle-fill text-danger" style="margin-right: 5px;"></i> Target: <strong style="color: #0F172A;">${itemName}</strong>
            </div>
        ` : '';

        const fullHtml = `
            <div style="font-size: 12.5px; color: #64748B; line-height: 1.45;">${message}</div>
            ${targetHtml}
        `;

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: title,
                html: fullHtml,
                icon: 'warning',
                iconColor: '#EF4444',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-trash3-fill"></i> Ya, Hapus Sekarang',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                focusCancel: true,
                customClass: {
                    popup: 'swal2-modern-popup',
                    title: 'swal2-modern-title',
                    htmlContainer: 'swal2-modern-html',
                    confirmButton: 'btn-sweet-danger',
                    cancelButton: 'btn-sweet-cancel',
                },
                buttonsStyling: false,
            }).then((result) => {
                if (result.isConfirmed) {
                    // Buat form DELETE secara dinamis dan submit
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = actionUrl;
                    form.style.display = 'none';

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                    const tokenInput = document.createElement('input');
                    tokenInput.type = 'hidden';
                    tokenInput.name = '_token';
                    tokenInput.value = csrfToken;

                    const methodInput = document.createElement('input');
                    methodInput.type = 'hidden';
                    methodInput.name = '_method';
                    methodInput.value = 'DELETE';

                    form.appendChild(tokenInput);
                    form.appendChild(methodInput);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        } else {
            // Fallback
            const promptMsg = itemName
                ? `Apakah Anda yakin ingin menghapus "${itemName}"?\nTindakan ini tidak dapat dibatalkan.`
                : 'Apakah Anda yakin ingin menghapus data ini?';

            if (window.__nativeConfirm ? window.__nativeConfirm(promptMsg) : true) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = actionUrl;
                form.style.display = 'none';

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '{{ csrf_token() }}';
                form.innerHTML = `
                    <input type="hidden" name="_token" value="${csrfToken}">
                    <input type="hidden" name="_method" value="DELETE">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    };
</script>
