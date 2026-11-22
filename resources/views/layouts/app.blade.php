<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'Wijaya Inventory — Portal Terpadu')</title>

    <script>
        try {
            if (localStorage.getItem('wijaya_sidebar_mini') === '1' && window.innerWidth > 900) {
                document.documentElement.classList.add('sidebar-mini-preload');
                document.addEventListener('DOMContentLoaded', function() {
                    document.body.classList.add('sidebar-mini');
                });
            }
        } catch (e) {}
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <!-- SELECT2 GLOBAL CSS -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

    @stack('styles')

    <style>
        :root {
            --navy: #172b45;
            --navy-dark: #102137;
            --background: #f4f6f9;
            --border: #e5e9ef;
            --text: #263548;
            --muted: #7b8797;
            --primary-accent: #2563eb;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: var(--background);
            color: var(--text);
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            font-size: 14px;
        }

        /* ANTI-FLICKER PRELOAD FOR MINI SIDEBAR */
        @media (min-width: 901px) {
            html.sidebar-mini-preload .sidebar { width: 72px !important; padding: 20px 8px !important; }
            html.sidebar-mini-preload .main { margin-left: 72px !important; }
            html.sidebar-mini-preload .brand > div,
            html.sidebar-mini-preload .menu-label,
            html.sidebar-mini-preload .menu-link span,
            html.sidebar-mini-preload .sidebar-footer { display: none !important; }
            html.sidebar-mini-preload .menu-link { justify-content: center !important; padding: 10px 0 !important; }
            html.sidebar-mini-preload .menu-link i { margin-right: 0 !important; }
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            width: 240px;
            background: var(--navy-dark);
            color: white;
            padding: 20px 14px;
            overflow-y: auto;
            overflow-x: hidden;
            z-index: 1000;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.18) transparent;
            transition: width 0.25s cubic-bezier(0.4, 0, 0.2, 1), transform 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar::-webkit-scrollbar {
            width: 5px;
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.18);
            border-radius: 10px;
            transition: background 0.2s ease;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.38);
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 0 6px 18px;
            border-bottom: 1px solid rgba(255,255,255,.12);
        }

        .brand img {
            width: 38px;
            height: 38px;
            object-fit: contain;
            flex-shrink: 0;
        }

        .brand-name {
            font-size: 14px;
            font-weight: 700;
            line-height: 1.3;
            letter-spacing: .4px;
            color: #ffffff;
        }

        .brand-subtitle {
            color: #93c5fd;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .3px;
            margin-top: 2px;
        }

        .menu-label {
            color: #94a3b8;
            font-size: 9px;
            font-weight: 700;
            letter-spacing: 1.1px;
            margin: 20px 10px 8px;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 9px 12px;
            margin-bottom: 3px;
            color: #cbd5e1;
            text-decoration: none;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 500;
            transition: all .15s ease-in-out;
        }

        .menu-link i {
            font-size: 16px;
            width: 20px;
            margin-right: 4px;
            flex-shrink: 0;
            color: #94a3b8;
            transition: color .15s;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .menu-link:hover {
            background: rgba(255,255,255,0.08);
            color: white;
        }

        .menu-link:hover i {
            color: white;
        }

        .menu-link.active {
            background: #2563eb;
            color: white;
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(37,99,235,0.3);
        }

        .menu-link.active i {
            color: white;
        }

        .sidebar-footer {
            margin: 24px 6px 12px;
            padding-top: 14px;
            border-top: 1px solid rgba(255,255,255,.12);
            color: #94a3b8;
            font-size: 11px;
            line-height: 1.5;
        }

        /* MAIN CONTENT */
        .main {
            margin-left: 240px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
            transition: margin-left 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* SIDEBAR COLLAPSE TOGGLE BUTTON */
        .sidebar-collapse-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 32px;
            height: 32px;
            border: 1px solid var(--border);
            background: #ffffff;
            color: #475569;
            border-radius: 8px;
            cursor: pointer;
            font-size: 16px;
            transition: all 0.15s ease-in-out;
            padding: 0;
        }

        .sidebar-collapse-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #cbd5e1;
        }

        /* MINI SIDEBAR (COLLAPSED DESKTOP) */
        @media (min-width: 901px) {
            body.sidebar-mini .sidebar {
                width: 72px;
                padding: 20px 8px;
            }

            body.sidebar-mini .main {
                margin-left: 72px;
            }

            body.sidebar-mini .brand {
                justify-content: center;
                padding: 0 0 16px;
                gap: 0;
            }

            body.sidebar-mini .brand > div {
                display: none;
            }

            body.sidebar-mini .brand img {
                width: 34px;
                height: 34px;
            }

            body.sidebar-mini .menu-label {
                display: none;
            }

            body.sidebar-mini .menu-link {
                justify-content: center;
                padding: 10px 0;
                margin-bottom: 6px;
                gap: 0;
                position: relative;
                border-radius: 8px;
            }

            body.sidebar-mini .menu-link i {
                margin-right: 0;
                font-size: 18px;
                width: auto;
            }

            body.sidebar-mini .menu-link span {
                display: none;
            }

            body.sidebar-mini .sidebar-footer {
                display: none;
            }
        }

        /* FLOATING TOOLTIP FOR MINI SIDEBAR (Fixed to viewport to prevent clipping by sidebar overflow) */
        #sidebar-floating-tooltip {
            position: fixed;
            display: none;
            background: #0f172a;
            color: #ffffff;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 500;
            white-space: nowrap;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.28);
            pointer-events: none;
            z-index: 9999;
            opacity: 0;
            transition: opacity 0.12s ease-in-out;
        }

        #sidebar-floating-tooltip.show {
            display: block;
            opacity: 1;
        }

        #sidebar-floating-tooltip::before {
            content: '';
            position: absolute;
            right: 100%;
            top: 50%;
            transform: translateY(-50%);
            border-width: 5px 6px 5px 0;
            border-style: solid;
            border-color: transparent #0f172a transparent transparent;
        }

        /* TOPBAR */
        .topbar {
            height: 58px;
            background: white;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
            position: sticky;
            top: 0;
            z-index: 99;
        }

        .topbar-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .topbar-title {
            font-size: 14.5px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .role-badge {
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 2px 8px;
            border-radius: 999px;
            font-size: 10.5px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .portal-badge-active {
            display: inline-flex;
            align-items: center;
            background: #F1F5F9;
            border: 1px solid #E2E8F0;
            padding: 5px 12px;
            border-radius: 8px;
            font-size: 12px;
            color: #1E293B;
            font-weight: 600;
            box-shadow: 0 1px 2px rgba(0,0,0,0.03);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-left: 12px;
            border-left: 1px solid var(--border);
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #e2e8f0;
            color: #1e293b;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
        }

        .user-name {
            font-size: 12px;
            font-weight: 700;
            color: #1e293b;
            line-height: 1.2;
        }

        .user-role {
            font-size: 10px;
            color: var(--muted);
            margin-top: 2px;
        }

        /* PAGE CONTENT */
        .content {
            padding: 20px 24px;
            max-width: 1600px;
            width: 100%;
            margin: 0 auto;
            flex: 1;
        }

        /* MOBILE */
        .mobile-toggle {
            display: none;
            border: 0;
            background: transparent;
            font-size: 22px;
            color: var(--navy);
            padding: 0;
            cursor: pointer;
        }

        @media (max-width: 900px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform .25s ease-in-out;
            }

            .sidebar.show {
                transform: translateX(0);
            }

            .main {
                margin-left: 0;
            }

            .topbar {
                padding: 0 16px;
                height: 60px;
            }

            .mobile-toggle {
                display: block;
            }

            .portal-badge-active {
                display: none !important;
            }

            .user-text {
                display: none;
            }

            .content {
                padding: 18px 14px;
            }
        }

        /* ========================================================
           GLOBAL BUTTON GRADIENTS & BADGES (UNIFIED DESIGN SYSTEM)
           ======================================================== */
        .btn-primary-gradient {
            background: linear-gradient(135deg, #1E40AF 0%, #2563EB 55%, #06B6D4 100%) !important;
            color: #FFFFFF !important;
            border: none !important;
            border-radius: 9px !important;
            padding: 7px 16px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 7px !important;
            text-decoration: none !important;
            box-shadow: 0 4px 14px rgba(37, 99, 235, 0.32) !important;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
            cursor: pointer !important;
            line-height: 1.4 !important;
        }
        .btn-primary-gradient:hover {
            color: #FFFFFF !important;
            transform: translateY(-1.5px) !important;
            box-shadow: 0 6px 20px rgba(37, 99, 235, 0.42) !important;
            filter: brightness(1.06) !important;
        }
        .btn-primary-gradient:active {
            transform: translateY(0) !important;
        }

        .btn-danger-gradient {
            background: linear-gradient(135deg, #991B1B 0%, #DC2626 50%, #EF4444 100%) !important;
            color: #FFFFFF !important;
            border: none !important;
            border-radius: 9px !important;
            padding: 7px 16px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 7px !important;
            text-decoration: none !important;
            box-shadow: 0 4px 12px rgba(220, 38, 38, 0.28) !important;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
            cursor: pointer !important;
            line-height: 1.4 !important;
        }
        .btn-danger-gradient:hover {
            color: #FFFFFF !important;
            transform: translateY(-1.5px) !important;
            box-shadow: 0 6px 18px rgba(220, 38, 38, 0.38) !important;
            filter: brightness(1.06) !important;
        }

        .btn-kelola-jenis {
            background: #FAF5FF !important;
            color: #7E22CE !important;
            border: 1.5px solid #D8B4FE !important;
            border-radius: 9px !important;
            padding: 7px 14px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            text-decoration: none !important;
            box-shadow: 0 2px 6px rgba(126, 34, 206, 0.12) !important;
            transition: all 0.2s ease !important;
            line-height: 1.4 !important;
        }
        .btn-kelola-jenis:hover {
            background: #7E22CE !important;
            color: #FFFFFF !important;
            border-color: #7E22CE !important;
            box-shadow: 0 4px 14px rgba(126, 34, 206, 0.3) !important;
            transform: translateY(-1.5px) !important;
        }

        .btn-kelola-provider {
            background: #F0F9FF !important;
            color: #0284C7 !important;
            border: 1.5px solid #BAE6FD !important;
            border-radius: 9px !important;
            padding: 7px 14px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            text-decoration: none !important;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.12) !important;
            transition: all 0.2s ease !important;
            line-height: 1.4 !important;
        }
        .btn-kelola-provider:hover {
            background: #0284C7 !important;
            color: #FFFFFF !important;
            border-color: #0284C7 !important;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.3) !important;
            transform: translateY(-1.5px) !important;
        }

        .btn-kelola-voucher {
            background: #F8FAFC !important;
            color: #1E293B !important;
            border: 1.5px solid #CBD5E1 !important;
            border-radius: 9px !important;
            padding: 7px 14px !important;
            font-size: 12px !important;
            font-weight: 700 !important;
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            text-decoration: none !important;
            box-shadow: 0 2px 6px rgba(30, 41, 59, 0.08) !important;
            transition: all 0.2s ease !important;
            line-height: 1.4 !important;
        }
        .btn-kelola-voucher:hover {
            background: #1E293B !important;
            color: #FFFFFF !important;
            border-color: #1E293B !important;
            box-shadow: 0 4px 14px rgba(30, 41, 59, 0.25) !important;
            transform: translateY(-1.5px) !important;
        }

        .badge-count-voucher, .badge-count-karyawan {
            display: inline-flex;
            align-items: center;
            background: #EFF6FF !important;
            color: #1D4ED8 !important;
            border: 1px solid #BFDBFE !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 3px 10px !important;
            border-radius: 999px !important;
            box-shadow: 0 1px 3px rgba(37, 99, 235, 0.08) !important;
        }

        .badge-kuota-info {
            display: inline-flex;
            align-items: center;
            background: #ECFDF5 !important;
            color: #065F46 !important;
            border: 1px solid #A7F3D0 !important;
            font-size: 11.5px !important;
            font-weight: 700 !important;
            padding: 3px 10px !important;
            border-radius: 6px !important;
            letter-spacing: 0.2px;
        }

        .badge-masa-aktif {
            display: inline-flex;
            align-items: center;
            background: #F0F9FF !important;
            color: #0369A1 !important;
            border: 1px solid #BAE6FD !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            padding: 3px 10px !important;
            border-radius: 999px !important;
        }

        .badge.bg-white {
            color: #1E293B !important;
        }
        .text-slate-900 { color: #0F172A !important; }
        .text-slate-800 { color: #1E293B !important; }
        .text-slate-700 { color: #334155 !important; }
        .text-slate-600 { color: #475569 !important; }

        /* ========================================================
           GLOBAL MODERN PAGINATION (MATCHES PERMISSION MENU)
           ======================================================== */
        .pagination-wrapper .pagination,
        .pagination {
            margin-bottom: 0 !important;
            gap: 3px !important;
            align-items: center !important;
        }
        .pagination-wrapper .page-item .page-link,
        .pagination .page-item .page-link {
            font-size: 11.5px !important;
            padding: 4px 10px !important;
            border-radius: 6px !important;
            color: #334155 !important;
            border: 1px solid #CBD5E1 !important;
            background: #FFFFFF !important;
            transition: all 0.15s ease !important;
            line-height: 1.4 !important;
            box-shadow: none !important;
        }
        .pagination-wrapper .page-item .page-link:hover,
        .pagination .page-item .page-link:hover {
            background: #EFF6FF !important;
            color: #2563EB !important;
            border-color: #93C5FD !important;
        }
        .pagination-wrapper .page-item.active .page-link,
        .pagination .page-item.active .page-link {
            background: #172B4D !important;
            border-color: #172B4D !important;
            color: #FFFFFF !important;
            font-weight: 700 !important;
            box-shadow: 0 2px 6px rgba(23, 43, 77, 0.25) !important;
        }
        .pagination-wrapper .page-item.disabled .page-link,
        .pagination .page-item.disabled .page-link {
            color: #94A3B8 !important;
            background: #F8FAFC !important;
            border-color: #E2E8F0 !important;
        }
        .bg-slate-50 { background-color: #F8FAFC !important; }
        .bg-slate-100 { background-color: #F1F5F9 !important; }

        /* ========================================================
           GLOBAL SELECT2 UNIFIED MODERN STYLING
           ======================================================== */
        .select2-container--default .select2-selection--single {
            height: 36px !important;
            border: 1px solid #CBD5E1 !important;
            border-radius: 8px !important;
            background-color: #FFFFFF !important;
            display: flex !important;
            align-items: center !important;
            padding: 0 10px !important;
            transition: all 0.15s ease-in-out;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #1E293B !important;
            font-size: 12px !important;
            font-weight: 600 !important;
            line-height: 34px !important;
            padding-left: 0 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__placeholder {
            color: #64748B !important;
            font-size: 12px !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 34px !important;
            right: 8px !important;
        }
        .select2-container--default.select2-container--open .select2-selection--single,
        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: #3B82F6 !important;
            box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.15) !important;
            outline: none;
        }
        .select2-dropdown {
            border: 1px solid #CBD5E1 !important;
            border-radius: 8px !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1) !important;
            font-size: 12px !important;
            z-index: 9999;
        }
        .select2-search--dropdown {
            padding: 6px !important;
            background-color: #F8FAFC !important;
            border-bottom: 1px solid #E2E8F0 !important;
        }
        .select2-search--dropdown .select2-search__field {
            border: 1px solid #CBD5E1 !important;
            border-radius: 6px !important;
            font-size: 11.5px !important;
            padding: 4px 8px !important;
        }
        .select2-results__option {
            padding: 6px 10px !important;
            font-size: 11.5px !important;
        }
        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #2563EB !important;
            color: #FFFFFF !important;
        }
        .select2-container--default .select2-results__option[aria-selected=true] {
            background-color: #EFF6FF !important;
            color: #1D4ED8 !important;
            font-weight: 700 !important;
        }

        /* Support for Select2 inside Bootstrap Input Groups */
        .input-group:has(.select2),
        .input-group-select2 {
            display: flex !important;
            flex-wrap: nowrap !important;
            align-items: stretch !important;
            width: 100% !important;
        }
        .input-group:has(.select2) > .select2-container,
        .input-group-select2 > .select2-container {
            flex: 1 1 auto !important;
            width: 1% !important;
            min-width: 0 !important;
        }
        .input-group:has(.select2) > .input-group-text,
        .input-group-select2 > .input-group-text {
            height: 38px !important;
            border-top-right-radius: 0 !important;
            border-bottom-right-radius: 0 !important;
            border-right: none !important;
            background-color: #F8FAFC !important;
            border-color: #CBD5E1 !important;
            color: #64748B !important;
            padding: 0 14px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            font-size: 14px !important;
        }
        .input-group:has(.select2) > .select2-container--default .select2-selection--single,
        .input-group-select2 > .select2-container--default .select2-selection--single {
            height: 38px !important;
            border-top-left-radius: 0 !important;
            border-bottom-left-radius: 0 !important;
            border-top-right-radius: 8px !important;
            border-bottom-right-radius: 8px !important;
            border-color: #CBD5E1 !important;
            display: flex !important;
            align-items: center !important;
        }
        .input-group:has(.select2) > .select2-container--default .select2-selection--single .select2-selection__rendered,
        .input-group-select2 > .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 36px !important;
            font-size: 12.5px !important;
        }
    </style>
</head>

<body>

    <!-- SIDEBAR TERPADU -->
    @include('layouts.sidebar')

    <!-- KONTEN UTAMA -->
    <main class="main">

        <!-- TOPBAR HEADER -->
        <header class="topbar">

            <div class="topbar-left">
                <button class="mobile-toggle"
                        onclick="toggleSidebar()"
                        aria-label="Buka navigasi">
                    <i class="bi bi-list"></i>
                </button>

                <button class="sidebar-collapse-btn d-none d-md-inline-flex"
                        id="sidebarCollapseBtn"
                        onclick="toggleSidebarCollapse()"
                        title="Perkecil / Perluas Sidebar"
                        aria-label="Perkecil / Perluas Sidebar">
                    <i class="bi bi-text-indent-left" id="sidebarCollapseIcon"></i>
                </button>

                <div class="topbar-title">
                    <span>@yield('topbar_title', 'Wijaya Inventory Portal')</span>
                    <span class="role-badge d-none d-md-inline-flex">
                        <i class="bi bi-shield-check"></i>
                        Portal Terpadu
                    </span>
                </div>
            </div>

            <div class="topbar-right">
                <!-- Portal Badge Otomatis Sesuai Pengguna yang Login -->
                @if(auth()->check())
                    @php $authUser = auth()->user(); @endphp
                    <div class="portal-badge-active d-none d-lg-inline-flex">
                        @if($authUser->hasRole('Owner'))
                            <i class="bi bi-pie-chart-fill text-warning me-1.5"></i>
                            <span>Portal Owner</span>
                        @elseif($authUser->hasRole('Karyawan Cabang'))
                            <i class="bi bi-shop text-primary me-1.5"></i>
                            <span>Portal Cabang</span>
                            @if($authUser->cabang)
                                <span class="text-muted fw-normal ms-1">&middot; {{ $authUser->cabang->nama_cabang }}</span>
                            @endif
                        @else
                            <i class="bi bi-building text-primary me-1.5"></i>
                            <span>Portal Pusat</span>
                        @endif
                    </div>
                @endif

                <div class="user-info">
                    <div class="user-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>

                    <div class="user-text">
                        <div class="user-name">{{ auth()->check() ? auth()->user()->name : 'Pengguna Sistem' }}</div>
                        <div class="user-role">
                            @if(auth()->check())
                                {{ auth()->user()->role?->nama_role ?? 'Pengguna' }}
                                @if(auth()->user()->cabang)
                                    &middot; {{ auth()->user()->cabang->nama_cabang }}
                                @endif
                            @else
                                Admin &middot; Cabang &middot; Owner
                            @endif
                        </div>
                    </div>

                    @if(auth()->check())
                        <form action="{{ route('logout') }}" method="POST" class="ms-2 d-inline">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Keluar dari sistem" style="font-size: 11px; padding: 4px 8px; border-radius: 6px;">
                                <i class="bi bi-box-arrow-right"></i>
                            </button>
                        </form>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-sm btn-outline-primary ms-2" style="font-size: 11px; padding: 4px 8px; border-radius: 6px; text-decoration: none;">
                            Masuk
                        </a>
                    @endif
                </div>
            </div>

        </header>

        <!-- ISI HALAMAN -->
        <section class="content">
            @yield('content')
        </section>

    </main>

    <!-- TOAST NOTIFIKASI MODERN (GLOBAL) -->
    @include('layouts.toast')

    <!-- SWEETALERT2 KONFIRMASI MODERN (GLOBAL) -->
    @include('layouts.sweetalert')

    <!-- SIDEBAR SCRIPTS (MOBILE & MINI COLLAPSE) -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            if (sidebar) {
                sidebar.classList.toggle('show');
            }
        }

        function toggleSidebarCollapse() {
            const isMini = document.body.classList.toggle('sidebar-mini');
            try {
                localStorage.setItem('wijaya_sidebar_mini', isMini ? '1' : '0');
            } catch (e) {}
            updateCollapseIcon();
        }

        function updateCollapseIcon() {
            const icon = document.getElementById('sidebarCollapseIcon');
            if (icon) {
                const isMini = document.body.classList.contains('sidebar-mini');
                icon.className = isMini ? 'bi bi-text-indent-right' : 'bi bi-text-indent-left';
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            try {
                if (localStorage.getItem('wijaya_sidebar_mini') === '1' && window.innerWidth > 900) {
                    document.body.classList.add('sidebar-mini');
                }
            } catch (e) {}
            updateCollapseIcon();
        });

        /* FLOATING TOOLTIP LISTENER UNTUK MINI SIDEBAR */
        let floatingTooltip = null;
        function getSidebarTooltip() {
            if (!floatingTooltip) {
                floatingTooltip = document.createElement('div');
                floatingTooltip.id = 'sidebar-floating-tooltip';
                document.body.appendChild(floatingTooltip);
            }
            return floatingTooltip;
        }

        document.addEventListener('mouseover', function(e) {
            if (!document.body.classList.contains('sidebar-mini') || window.innerWidth <= 900) return;
            const link = e.target.closest('.sidebar .menu-link');
            if (!link) return;

            const text = link.getAttribute('data-title') || link.getAttribute('title');
            if (!text) return;

            if (link.hasAttribute('title')) {
                link.dataset.savedTitle = link.getAttribute('title');
                link.removeAttribute('title');
            }

            const tip = getSidebarTooltip();
            tip.textContent = text;
            tip.classList.add('show');

            const rect = link.getBoundingClientRect();
            tip.style.left = (rect.right + 10) + 'px';
            tip.style.top = (rect.top + (rect.height / 2) - (tip.offsetHeight / 2)) + 'px';
        });

        document.addEventListener('mouseout', function(e) {
            const link = e.target.closest('.sidebar .menu-link');
            if (link) {
                if (link.dataset.savedTitle) {
                    link.setAttribute('title', link.dataset.savedTitle);
                    delete link.dataset.savedTitle;
                }
            }
            if (floatingTooltip) {
                floatingTooltip.classList.remove('show');
            }
        });
    </script>

    <!-- JQUERY & SELECT2 GLOBAL SCRIPTS -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

    @stack('scripts')

</body>
</html>
