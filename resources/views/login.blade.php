<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | WIJAYA INVENTORY — AI-Powered Forecasting</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --brand-navy-dark: #070F1E;
            --brand-navy: #0E1E38;
            --brand-navy-light: #162E56;
            --brand-blue: #2563EB;
            --brand-blue-hover: #1D4ED8;
            --ai-cyan: #06B6D4;
            --ai-purple: #8B5CF6;
            --card-border: #E2E8F0;
            --text-heading: #0F172A;
            --text-body: #475569;
            --text-muted: #94A3B8;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        html, body {
            height: 100%;
            width: 100%;
            overflow: hidden;
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background: #F1F5F9;
            color: var(--text-body);
        }

        .auth-wrapper {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100vw;
            height: 100vh;
            overflow: hidden;
            padding: clamp(10px, 2vh, 20px) 16px;
        }

        .auth-form-side {
            width: 100%;
            max-width: 420px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .login-box {
            width: 100%;
            background: #FFFFFF;
            border-radius: 16px;
            padding: clamp(20px, 3vh, 28px) 26px;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.08);
            border: 1px solid #E2E8F0;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        /* Brand Header */
        .mobile-brand {
            display: block;
            text-align: center;
            margin-bottom: clamp(10px, 1.5vh, 14px);
        }

        .mobile-logo {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            background: #F8FAFC;
            border: 1px solid #E2E8F0;
            padding: 6px;
            margin: 0 auto 8px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .mobile-logo img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        .mobile-title {
            font-size: 16px;
            font-weight: 800;
            color: var(--brand-navy);
            letter-spacing: 0.6px;
        }

        .form-header {
            text-align: center;
            margin-bottom: clamp(10px, 1.5vh, 16px);
        }

        .form-header h2 {
            font-size: clamp(20px, 2.5vh, 24px);
            font-weight: 800;
            color: var(--text-heading);
            letter-spacing: -0.5px;
            margin-bottom: 4px;
        }

        .form-header p {
            font-size: clamp(12.5px, 1.45vh, 13.5px);
            color: var(--text-muted);
            line-height: 1.4;
        }

        /* CAPTCHA Security Styling */
        .captcha-container {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: nowrap;
        }

        .captcha-preview {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #F8FAFC;
            border-radius: 8px;
            overflow: hidden;
            flex-shrink: 0;
            box-shadow: 0 1px 2px rgba(0, 0, 0, 0.05);
        }

        .btn-refresh-captcha {
            width: 42px;
            height: 42px;
            background: #F1F5F9;
            border: 1px solid #CBD5E1;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            color: #475569;
            font-size: 16px;
            cursor: pointer;
            transition: all 0.2s;
            flex-shrink: 0;
        }

        .btn-refresh-captcha:hover {
            background: #E2E8F0;
            color: #1E293B;
            border-color: #94A3B8;
            transform: scale(1.05);
        }

        .btn-refresh-captcha:active {
            transform: scale(0.95);
        }

        @keyframes spinCaptcha {
            100% { transform: rotate(360deg); }
        }

        .spin-animation {
            animation: spinCaptcha 0.5s linear infinite;
        }

        /* Alerts */
        .alert-custom {
            padding: 9px 13px;
            border-radius: 9px;
            font-size: 12.5px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-bottom: clamp(12px, 1.6vh, 16px);
            line-height: 1.4;
        }

        .alert-danger-custom {
            background: #FEF2F2;
            border: 1px solid #FECACA;
            color: #991B1B;
        }

        .alert-success-custom {
            background: #F0FDF4;
            border: 1px solid #BBF7D0;
            color: #166534;
        }

        /* Form Inputs */
        .form-group {
            margin-bottom: clamp(10px, 1.4vh, 14px);
        }

        .form-label {
            display: block;
            font-size: 12.5px;
            font-weight: 600;
            color: var(--text-heading);
            margin-bottom: 6px;
        }

        .input-wrapper {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-left {
            position: absolute;
            left: 13px;
            color: #94A3B8;
            font-size: 15px;
            pointer-events: none;
            transition: color 0.2s;
        }

        .form-input {
            width: 100%;
            height: clamp(42px, 4.8vh, 46px);
            padding: 0 14px 0 40px;
            font-size: 13.5px;
            font-family: inherit;
            color: var(--text-heading);
            background: #F8FAFC;
            border: 1.5px solid #E2E8F0;
            border-radius: 9px;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-input::placeholder {
            color: #94A3B8;
            font-size: 13px;
        }

        .form-input:focus {
            background: #FFFFFF;
            border-color: var(--brand-blue);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        .form-input.is-invalid {
            border-color: #EF4444 !important;
            background-color: #FEF2F2 !important;
        }

        .form-input.is-invalid:focus {
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.18) !important;
        }

        .input-error-msg {
            font-size: 11.5px;
            color: #DC2626;
            font-weight: 600;
            margin-top: 5px;
            display: flex;
            align-items: center;
            line-height: 1.3;
        }

        .form-input:focus + .input-icon-left,
        .input-wrapper:focus-within .input-icon-left {
            color: var(--brand-blue);
        }

        .input-wrapper.password-input .form-input {
            padding-right: 44px;
        }

        .btn-toggle-eye {
            position: absolute;
            right: 10px;
            background: none;
            border: none;
            color: #94A3B8;
            cursor: pointer;
            padding: 5px;
            font-size: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            transition: color 0.2s, background-color 0.2s;
        }

        .btn-toggle-eye:hover {
            color: var(--text-heading);
            background: #F1F5F9;
        }

        /* Checkbox & Options */
        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: clamp(10px, 1.5vh, 16px);
        }

        .remember-checkbox {
            display: flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            font-size: 12.5px;
            color: #64748B;
            user-select: none;
        }

        .remember-checkbox input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: var(--brand-blue);
            border-radius: 4px;
            cursor: pointer;
        }

        /* Submit Button */
        .btn-submit {
            width: 100%;
            height: 44px;
            background: #1D4ED8;
            color: #FFFFFF;
            border: none;
            border-radius: 9px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background-color 0.2s ease;
        }

        .btn-submit:hover {
            background: #1E40AF;
        }

        .btn-submit:active {
            background: #1E3A8A;
        }

        /* Footer & Security Badge */
        .form-footer {
            margin-top: clamp(10px, 1.6vh, 16px);
            text-align: center;
            border-top: 1px solid #F1F5F9;
            padding-top: clamp(8px, 1.2vh, 12px);
        }

        .security-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 11.5px;
            color: #64748B;
            background: #F8FAFC;
            padding: 4px 12px;
            border-radius: 999px;
            border: 1px solid #E2E8F0;
        }

        .security-badge i {
            color: #10B981;
            font-size: 13px;
        }

        .copyright-text {
            font-size: 11px;
            color: #94A3B8;
            margin-top: 8px;
        }

        /* =========================================================
           RESPONSIVE BREAKPOINTS (NO-SCROLL PRESERVATION)
           ========================================================= */
        @media (max-width: 480px) {
            .login-box {
                padding: 24px 18px;
                border-radius: 14px;
            }
            .form-header h2 {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-form-side">
        <div class="login-box">
            <!-- Brand Header -->
            <div class="mobile-brand">
                <div class="mobile-logo">
                    <img src="{{ asset('images/logo-wijaya.png') }}" alt="Logo Wijaya Inventory">
                </div>
                <div class="mobile-title">WIJAYA INVENTORY</div>
            </div>

            <!-- Form Title -->
            <div class="form-header">
                <h2>Selamat Datang</h2>
            </div>

            <!-- Form Login -->
            <form method="POST" action="{{ route('login.post') }}" id="loginForm" novalidate>
                @csrf

                <!-- Input Login (Email atau No Karyawan) -->
                <div class="form-group">
                    <label class="form-label" for="login">Email atau No. Karyawan</label>
                    <div class="input-wrapper">
                        <i class="bi bi-person-badge input-icon-left"></i>
                        <input
                            type="text"
                            name="login"
                            id="login"
                            class="form-input @error('login') is-invalid @enderror"
                            placeholder="nama@wijaya.test atau KRY-001"
                            value="{{ old('login') }}"
                            autocomplete="username"
                            autofocus
                        >
                    </div>
                    <div class="text-danger input-error-msg" id="loginError" style="{{ $errors->has('login') ? 'display: flex;' : 'display: none;' }}">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                        <span id="loginErrorText">{{ $errors->first('login') }}</span>
                    </div>
                </div>

                <!-- Input Password -->
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <div class="input-wrapper password-input">
                        <i class="bi bi-shield-lock input-icon-left"></i>
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-input @error('password') is-invalid @enderror"
                            placeholder="Masukkan password akun Anda"
                            autocomplete="current-password"
                        >
                        <button
                            type="button"
                            class="btn-toggle-eye"
                            id="togglePasswordBtn"
                            onclick="togglePasswordVisibility()"
                            title="Tampilkan / Sembunyikan Password"
                        >
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                    <div class="text-danger input-error-msg" id="passwordError" style="{{ $errors->has('password') ? 'display: flex;' : 'display: none;' }}">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                        <span id="passwordErrorText">{{ $errors->first('password') }}</span>
                    </div>
                </div>

                <!-- Input CAPTCHA Keamanan -->
                <div class="form-group">
                    <label class="form-label" for="captcha">Kode Keamanan (CAPTCHA)</label>
                    <div class="captcha-container">
                        <div class="captcha-preview" id="captchaPreview" title="Kode Keamanan">
                            {!! $captchaSvg ?? '' !!}
                        </div>
                        <button
                            type="button"
                            class="btn-refresh-captcha"
                            id="btnRefreshCaptcha"
                            onclick="refreshCaptchaCode()"
                            title="Klik untuk memuat ulang kode CAPTCHA baru"
                        >
                            <i class="bi bi-arrow-clockwise" id="refreshCaptchaIcon"></i>
                        </button>
                        <div class="input-wrapper" style="flex: 1;">
                            <i class="bi bi-shield-check input-icon-left"></i>
                            <input
                                type="text"
                                name="captcha"
                                id="captcha"
                                class="form-input font-monospace text-uppercase @error('captcha') is-invalid @enderror"
                                placeholder="Ketik kode"
                                maxlength="6"
                                autocomplete="off"
                            >
                        </div>
                    </div>
                    <div class="text-danger input-error-msg" id="captchaError" style="{{ $errors->has('captcha') ? 'display: flex;' : 'display: none;' }}">
                        <i class="bi bi-exclamation-circle-fill me-1"></i>
                        <span id="captchaErrorText">{{ $errors->first('captcha') }}</span>
                    </div>
                </div>

                <!-- Opsi Tambahan (Ingat Sesi) -->
                <div class="form-options">
                    <label class="remember-checkbox">
                        <input type="checkbox" name="remember" id="remember" value="1" {{ old('remember') ? 'checked' : '' }}>
                        <span>Ingat sesi masuk saya</span>
                    </label>
                </div>

                <!-- Tombol Masuk -->
                <button type="submit" class="btn-submit" id="btnSubmit">
                    <span>Masuk</span>
                </button>
            </form>

        </div>

    </div>

</div>

<!-- JavaScript Interaktif -->
<script>
    function togglePasswordVisibility() {
        const passwordInput = document.getElementById('password');
        const eyeIcon = document.getElementById('eyeIcon');

        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            eyeIcon.classList.remove('bi-eye');
            eyeIcon.classList.add('bi-eye-slash');
        } else {
            passwordInput.type = 'password';
            eyeIcon.classList.remove('bi-eye-slash');
            eyeIcon.classList.add('bi-eye');
        }
    }

    function refreshCaptchaCode() {
        const icon = document.getElementById('refreshCaptchaIcon');
        if (icon) icon.classList.add('spin-animation');

        fetch('{{ route("captcha.refresh") }}')
            .then(response => response.json())
            .then(data => {
                if (data && data.svg) {
                    const preview = document.getElementById('captchaPreview');
                    if (preview) preview.innerHTML = data.svg;
                    const captchaInput = document.getElementById('captcha');
                    if (captchaInput) {
                        captchaInput.value = '';
                        captchaInput.classList.remove('is-invalid');
                        captchaInput.focus();
                    }
                    const captchaErr = document.getElementById('captchaError');
                    if (captchaErr) captchaErr.style.display = 'none';
                }
            })
            .catch(err => {
                console.error('Gagal memperbarui CAPTCHA:', err);
            })
            .finally(() => {
                if (icon) {
                    setTimeout(() => icon.classList.remove('spin-animation'), 450);
                }
            });
    }

    // Validasi Form Tanpa Popover Browser ("Please fill out this field")
    document.addEventListener('DOMContentLoaded', function () {
        const loginForm = document.getElementById('loginForm');
        const loginInput = document.getElementById('login');
        const passInput = document.getElementById('password');
        const captchaInput = document.getElementById('captcha');
        const loginError = document.getElementById('loginError');
        const loginErrorText = document.getElementById('loginErrorText');
        const passError = document.getElementById('passwordError');
        const passErrorText = document.getElementById('passwordErrorText');
        const captchaError = document.getElementById('captchaError');
        const captchaErrorText = document.getElementById('captchaErrorText');

        if (loginInput) {
            loginInput.addEventListener('input', function () {
                loginInput.classList.remove('is-invalid');
                if (loginError) loginError.style.display = 'none';
            });
        }

        if (passInput) {
            passInput.addEventListener('input', function () {
                passInput.classList.remove('is-invalid');
                if (passError) passError.style.display = 'none';
            });
        }

        if (captchaInput) {
            captchaInput.addEventListener('input', function () {
                captchaInput.classList.remove('is-invalid');
                if (captchaError) captchaError.style.display = 'none';
            });
        }

        if (loginForm) {
            loginForm.addEventListener('submit', function (e) {
                let hasError = false;

                if (!loginInput.value.trim()) {
                    loginInput.classList.add('is-invalid');
                    if (loginError && loginErrorText) {
                        loginErrorText.textContent = 'Email atau Nomor Karyawan wajib diisi.';
                        loginError.style.display = 'flex';
                    }
                    hasError = true;
                }

                if (!passInput.value) {
                    passInput.classList.add('is-invalid');
                    if (passError && passErrorText) {
                        passErrorText.textContent = 'Password wajib diisi.';
                        passError.style.display = 'flex';
                    }
                    hasError = true;
                }

                if (captchaInput && !captchaInput.value.trim()) {
                    captchaInput.classList.add('is-invalid');
                    if (captchaError && captchaErrorText) {
                        captchaErrorText.textContent = 'Kode keamanan (CAPTCHA) wajib diisi.';
                        captchaError.style.display = 'flex';
                    }
                    hasError = true;
                }

                if (hasError) {
                    e.preventDefault();
                    if (window.showToast) {
                        window.showToast('error', 'Harap lengkapi semua kolom termasuk kode keamanan (CAPTCHA).', 'Validasi Form');
                    }
                    return false;
                }
            });
        }
    });
</script>

@include('layouts.toast')

</body>
</html>
