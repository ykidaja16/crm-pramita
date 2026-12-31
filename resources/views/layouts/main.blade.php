@php
    $themePalettes = config('themes.palettes', []);
    $defaultThemeKey = config('themes.default_key', 'default');
    $userThemeKey = Auth::check() ? (Auth::user()->sidebar_theme ?: $defaultThemeKey) : $defaultThemeKey;
    $activeThemeKey = isset($themePalettes[$userThemeKey]) ? $userThemeKey : $defaultThemeKey;
    $activeTheme = $themePalettes[$activeThemeKey] ?? ($themePalettes[$defaultThemeKey] ?? []);
    $isDefaultTheme = $activeThemeKey === 'default';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Pramita Lab CRM')</title>
    <link rel="icon" type="image/png" href="{{ asset('images/pramita.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">

    @yield('styles')

    <style>
        :root {
            --crm-theme-accent: {{ $isDefaultTheme ? '#C8102E' : ($activeTheme['accent'] ?? '#C8102E') }};
            --crm-sidebar-bg: {{ $activeTheme['sidebar_bg'] ?? '#ffffff' }};
            --crm-sidebar-text: {{ $activeTheme['sidebar_text'] ?? '#555555' }};
            --crm-sidebar-icon: {{ $activeTheme['sidebar_icon'] ?? '#555555' }};
            --crm-sidebar-hover-bg: {{ $isDefaultTheme ? '#fdf6f6' : ($activeTheme['sidebar_hover_bg'] ?? '#fdf6f6') }};
            --crm-sidebar-hover-text: {{ $isDefaultTheme ? '#C8102E' : ($activeTheme['sidebar_hover_text'] ?? '#C8102E') }};
            --crm-sidebar-active-bg: {{ $isDefaultTheme ? '#fce8eb' : ($activeTheme['sidebar_active_bg'] ?? '#fce8eb') }};
            --crm-sidebar-active-text: {{ $isDefaultTheme ? '#C8102E' : ($activeTheme['sidebar_active_text'] ?? '#C8102E') }};
            --crm-sidebar-active-bar: {{ $isDefaultTheme ? '#C8102E' : ($activeTheme['sidebar_active_bar'] ?? '#C8102E') }};
            --crm-sidebar-border: {{ $activeTheme['sidebar_border'] ?? '#eeeeee' }};
            --crm-submenu-bg: {{ $activeTheme['submenu_bg'] ?? '#f8f9fa' }};
            --crm-submenu-text: {{ $activeTheme['submenu_text'] ?? '#666666' }};
            --crm-header-line: {{ $isDefaultTheme ? 'linear-gradient(90deg, #C8102E, #E8192E)' : ($activeTheme['header_line'] ?? 'linear-gradient(90deg, #C8102E, #E8192E)') }};
        }

        body {
            font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
            color: #1e293b;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }
        
        /* Prevent buttons from growing when clicked/disabled - Import & Download Template buttons */
        #importBtn,
        #importBtn:focus,
        #importBtn:active,
        #importBtn:hover,
        #importBtn:disabled,
        #importBtn[disabled],
        #downloadTemplateBtn,
        a#downloadTemplateBtn:focus,
        a#downloadTemplateBtn:active,
        a#downloadTemplateBtn:hover,
        a#downloadTemplateBtn.disabled,
        #downloadTemplateBtn:disabled,
        #downloadTemplateBtn[disabled] {
            min-width: unset !important;
            width: auto !important;
            padding: 0.25rem 0.75rem !important;
            transform: none !important;
            box-sizing: border-box !important;
            font-size: 0.875rem !important;
            line-height: 1.5 !important;
            vertical-align: middle !important;
        }
        
        /* Ensure consistent button size during loading animation */
        #importBtn .spinner-border {
            width: 12px;
            height: 12px;
            border-width: 2px;
        }
        
        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }
        #sidebar {
            min-width: 250px;
            max-width: 250px;
            background: var(--crm-sidebar-bg);
            color: var(--crm-sidebar-text);
            transition: all 0.3s;
            box-shadow: 2px 0 10px rgba(0,0,0,0.05);
            min-height: 100vh;
        }
        #sidebar .sidebar-header {
            padding: 16px 15px;
            background: transparent;
            position: relative;
        }
        #sidebar .sidebar-header::after {
            content: '';
            position: absolute;
            bottom: 0; left: 0; right: 0;
            height: 2px;
            background: var(--crm-header-line);
        }
        body.sidebar-theme-dark #sidebar .sidebar-logo-img {
            background: #ffffff;
            padding: 6px 10px;
            border-radius: 8px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.18);
        }
        body.sidebar-theme-dark #sidebar .sidebar-brand-name {
            color: #ffffff;
        }
        body.sidebar-theme-dark #sidebar .sidebar-brand-name span {
            color: rgba(255, 255, 255, 0.85);
        }
        body.sidebar-theme-dark #sidebar ul.border-top {
            border-top-color: var(--crm-sidebar-border) !important;
        }
        body.sidebar-theme-dark #sidebar ul.border-top li form button {
            color: var(--crm-sidebar-text) !important;
        }
        body.sidebar-theme-dark #sidebar ul.border-top li form button:hover {
            color: var(--crm-sidebar-hover-text) !important;
            background: var(--crm-sidebar-hover-bg) !important;
        }
        .sidebar-hd-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .sidebar-logo-img {
            height: auto;
            width: 100%;
            max-width: 180px;
            flex-shrink: 0;
        }
        .sidebar-brand-name {
            display: block;
            font-size: 0.75rem;
            font-weight: 600;
            color: #C8102E;
            line-height: 1.25;
            letter-spacing: 1.5px;
            text-align: center;
            text-transform: uppercase;
        }
        .sidebar-brand-name span {
            font-weight: 400;
            color: #d44054;
        }
        .sidebar-brand-sub {
            display: none;
        }
        #sidebar ul.components {
            padding: 12px 0;
            border-bottom: 1px solid var(--crm-sidebar-border);
        }
        #sidebar ul p {
            color: #aaa;
            padding: 10px;
        }
        #sidebar ul li a {
            padding: 10px 14px;
            margin: 2px 10px;
            border-radius: 10px;
            font-size: 0.875rem;
            font-weight: 500;
            line-height: 1.35;
            display: flex;
            align-items: center;
            color: var(--crm-sidebar-text);
            text-decoration: none;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        #sidebar ul li a i {
            margin-right: 11px;
            width: 18px;
            font-size: 0.92rem;
            text-align: center;
            flex-shrink: 0;
            color: var(--crm-sidebar-icon);
        }
        #sidebar ul li a:hover {
            color: var(--crm-sidebar-hover-text);
            background: var(--crm-sidebar-hover-bg);
        }
        #sidebar ul li a:hover i {
            color: var(--crm-sidebar-hover-text);
        }
        #sidebar ul li.active > a {
            color: var(--crm-sidebar-active-text);
            background: var(--crm-sidebar-active-bg);
            font-weight: 600;
            box-shadow: inset 3px 0 0 var(--crm-sidebar-active-bar);
        }
        #sidebar ul li.active > a i {
            color: var(--crm-sidebar-active-text);
        }
        /* Submenu Pelanggan */
        #sidebar .submenu-pelanggan {
            background: var(--crm-submenu-bg);
            border-left: 2px solid var(--crm-sidebar-active-bar);
            margin: 4px 10px 6px 20px;
            padding: 4px 0;
            border-radius: 0 10px 10px 0;
        }
        #sidebar .submenu-pelanggan li a {
            padding: 8px 12px;
            margin: 1px 6px;
            border-radius: 8px;
            font-size: 0.825rem;
            color: var(--crm-submenu-text);
        }
        #sidebar .submenu-pelanggan li a:hover {
            color: var(--crm-sidebar-hover-text);
            background: var(--crm-sidebar-active-bg);
        }
        #sidebar .submenu-pelanggan li.active > a {
            color: var(--crm-sidebar-active-text);
            background: var(--crm-sidebar-active-bg);
            font-weight: 600;
            box-shadow: none;
        }
        #sidebar .pelanggan-toggle {
            cursor: pointer;
        }
        #sidebar .pelanggan-toggle .fa-chevron-down {
            margin-left: auto;
            margin-right: 0;
            width: auto;
            font-size: 0.75em;
            transition: transform 0.3s;
        }
        #sidebar .pelanggan-toggle[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        /* Submenu Approval */
        #sidebar .submenu-approval {
            background: var(--crm-submenu-bg);
            border-left: 2px solid var(--crm-sidebar-active-bar);
            margin: 4px 10px 6px 20px;
            padding: 4px 0;
            border-radius: 0 10px 10px 0;
        }
        #sidebar .submenu-approval li a {
            padding: 8px 12px;
            margin: 1px 6px;
            border-radius: 8px;
            font-size: 0.825rem;
            color: var(--crm-submenu-text);
        }
        #sidebar .submenu-approval li a:hover {
            color: var(--crm-sidebar-hover-text);
            background: var(--crm-sidebar-active-bg);
        }
        #sidebar .submenu-approval li.active > a {
            color: var(--crm-sidebar-active-text);
            background: var(--crm-sidebar-active-bg);
            font-weight: 600;
            box-shadow: none;
        }
        #sidebar .approval-toggle {
            cursor: pointer;
        }
        #sidebar .approval-toggle .fa-chevron-down {
            margin-left: auto;
            margin-right: 0;
            width: auto;
            font-size: 0.75em;
            transition: transform 0.3s;
        }
        #sidebar .approval-toggle[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        /* Submenu Special Day */
        #sidebar .submenu-special-day {
            background: var(--crm-submenu-bg);
            border-left: 2px solid var(--crm-sidebar-active-bar);
            margin: 4px 10px 6px 20px;
            padding: 4px 0;
            border-radius: 0 10px 10px 0;
        }
        #sidebar .submenu-special-day li a {
            padding: 8px 12px;
            margin: 1px 6px;
            border-radius: 8px;
            font-size: 0.825rem;
            color: var(--crm-submenu-text);
        }
        #sidebar .submenu-special-day li a:hover {
            color: var(--crm-sidebar-hover-text);
            background: var(--crm-sidebar-active-bg);
        }
        #sidebar .submenu-special-day li.active > a {
            color: var(--crm-sidebar-active-text);
            background: var(--crm-sidebar-active-bg);
            font-weight: 600;
            box-shadow: none;
        }
        #sidebar .special-day-toggle {
            cursor: pointer;
        }
        #sidebar .special-day-toggle .fa-chevron-down {
            margin-left: auto;
            margin-right: 0;
            width: auto;
            font-size: 0.75em;
            transition: transform 0.3s;
        }
        #sidebar .special-day-toggle[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        /* Submenu Korporasi */
        #sidebar .submenu-korporasi {
            background: var(--crm-submenu-bg);
            border-left: 2px solid var(--crm-sidebar-active-bar);
            margin: 4px 10px 6px 20px;
            padding: 4px 0;
            border-radius: 0 10px 10px 0;
        }
        #sidebar .submenu-korporasi li a {
            padding: 8px 12px;
            margin: 1px 6px;
            border-radius: 8px;
            font-size: 0.825rem;
            color: var(--crm-submenu-text);
        }
        #sidebar .submenu-korporasi li a:hover {
            color: var(--crm-sidebar-hover-text);
            background: var(--crm-sidebar-active-bg);
        }
        #sidebar .submenu-korporasi li.active > a {
            color: var(--crm-sidebar-active-text);
            background: var(--crm-sidebar-active-bg);
            font-weight: 600;
            box-shadow: none;
        }
        #sidebar .korporasi-toggle {
            cursor: pointer;
        }
        #sidebar .korporasi-toggle .fa-chevron-down {
            margin-left: auto;
            margin-right: 0;
            width: auto;
            font-size: 0.75em;
            transition: transform 0.3s;
        }
        #sidebar .korporasi-toggle[aria-expanded="true"] .fa-chevron-down {
            transform: rotate(180deg);
        }
        #content {
            width: 100%;
            min-width: 0;
            padding: 20px 24px;
            min-height: 100vh;
            transition: all 0.3s;
        }
        #content > .navbar {
            border: 1px solid #e2e8f0;
            border-radius: 14px !important;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04) !important;
        }
        .card {
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 1px 2px rgba(15, 23, 42, 0.02);
            margin-bottom: 20px;
        }
        .card-header {
            background: #ffffff;
            border-bottom: 1px solid #f1f5f9;
            padding: 14px 20px;
            font-weight: 600;
            border-radius: 14px 14px 0 0 !important;
        }
        .table thead th {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            background-color: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            padding-top: 11px;
            padding-bottom: 11px;
        }
        .table tbody td {
            border-color: #f1f5f9;
            font-size: 0.875rem;
            vertical-align: middle;
        }
        .form-control, .form-select {
            border-radius: 8px;
            border-color: #cbd5e1;
            font-size: 0.875rem;
        }
        .btn {
            border-radius: 8px;
            font-weight: 500;
        }
        .btn-primary {
            background: #C8102E;
            border-color: #C8102E;
        }
        .btn-primary:hover, .btn-primary:focus, .btn-primary:active, .btn-primary.active {
            background: #a30d25 !important;
            border-color: #a30d25 !important;
        }
        .btn-outline-primary {
            color: #C8102E;
            border-color: #C8102E;
        }
        .btn-outline-primary:hover, .btn-outline-primary:focus, .btn-outline-primary:active {
            background: #C8102E;
            border-color: #C8102E;
            color: #fff;
        }
        .text-primary { color: #C8102E !important; }
        .navbar .bg-primary,
        #sidebar .bg-primary,
        .dropdown-menu .bg-primary,
        .dropdown-menu .badge.bg-primary { background-color: #C8102E !important; }
        .border-primary { border-color: #C8102E !important; }

        /* Info class overrides → Pramita red accent */
        .text-info { color: #C8102E !important; }
        .bg-info { background-color: #C8102E !important; }
        .bg-info.bg-opacity-10,
        .bg-info.bg-opacity-15 { background-color: rgba(200,16,46,0.1) !important; }
        .border-info { border-color: #C8102E !important; }
        .btn-info {
            background-color: #C8102E;
            border-color: #C8102E;
            color: #fff;
        }
        .btn-info:hover, .btn-info:focus, .btn-info:active {
            background-color: #a30d25 !important;
            border-color: #a30d25 !important;
            color: #fff !important;
        }
        .badge-info { background: #C8102E; }
        .badge-primary { background: #C8102E; }



        
        /* ============================================
           RESPONSIVE STYLES - TAMBAHAN UNTUK MOBILE
           ============================================ */
        
        /* Overlay untuk mobile sidebar */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 998;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Mobile Responsive - Tablet & Mobile */
        @media (max-width: 991.98px) {
            /* Sidebar behavior */
            #sidebar {
                position: fixed;
                left: -250px;
                z-index: 999;
                height: 100vh;
                overflow-y: auto;
            }
            
            #sidebar.active {
                left: 0;
            }
            
            /* Content adjustment */
            #content {
                padding: 15px;
                width: 100%;
            }
            
            /* Navbar adjustments */
            .navbar .container-fluid {
                padding: 0.5rem;
            }
            
            /* Compact cards */
            .card {
                margin-bottom: 15px;
            }
            
            .card-header {
                padding: 12px 15px;
            }
            
            .card-body {
                padding: 15px;
            }
            
            /* Table responsive wrapper */
            .table-responsive-wrapper {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            
            /* Form adjustments */
            .form-label {
                font-size: 0.9rem;
                margin-bottom: 0.3rem;
            }
            
            .form-control, .form-select {
                font-size: 0.9rem;
                padding: 0.4rem 0.6rem;
            }
            
            /* Button adjustments */
            .btn {
                padding: 0.4rem 0.8rem;
                font-size: 0.875rem;
            }
            
            /* Compact spacing */
            .mb-4 {
                margin-bottom: 1rem !important;
            }
            
            .mb-3 {
                margin-bottom: 0.75rem !important;
            }
            
            /* Alert compact */
            .alert {
                padding: 0.75rem 1rem;
                font-size: 0.9rem;
            }
        }
        
        /* Small Mobile - < 576px */
        @media (max-width: 575.98px) {
            #content {
                padding: 10px;
            }
            
            /* Hide text in profile dropdown, show only icon */
            .dropdown .text-start.d-none.d-md-block {
                display: none !important;
            }
            
            /* Make dropdown button more compact */
            #profileDropdown {
                padding: 0.4rem !important;
            }
            
            /* Sidebar header smaller */
            #sidebar .sidebar-header {
                padding: 12px;
            }
            
            #sidebar .sidebar-logo-img {
                height: 34px !important;
            }
            #sidebar .sidebar-brand-name {
                font-size: 0.85rem;
            }
            #sidebar .sidebar-brand-sub {
                font-size: 0.54rem;
            }
            
            /* Menu items more compact */
            #sidebar ul li a {
                padding: 12px 20px;
                font-size: 1rem;
            }
            
            #sidebar .submenu-pelanggan li a,
            #sidebar .submenu-approval li a,
            #sidebar .submenu-special-day li a {
                padding: 8px 15px 8px 35px;
                font-size: 0.85rem;
            }
            
            /* Card more compact */
            .card-header {
                padding: 10px 12px;
                font-size: 0.95rem;
            }
            
            .card-body {
                padding: 12px;
            }
            
            /* Table font smaller */
            .table {
                font-size: 0.85rem;
            }
            
            .table td, .table th {
                padding: 0.5rem;
            }
            
            /* Badge smaller */
            .badge {
                font-size: 0.75rem;
                padding: 0.3em 0.5em;
            }
            
            /* Pagination compact */
            .pagination {
                font-size: 0.85rem;
            }
            
            .page-link {
                padding: 0.3rem 0.6rem;
            }
        }
        
        /* Extra Small Mobile - < 360px */
        @media (max-width: 359.98px) {
            #content {
                padding: 8px;
            }
            
            .card-header {
                padding: 8px 10px;
                font-size: 0.9rem;
            }
            
            .btn {
                padding: 0.35rem 0.6rem;
                font-size: 0.8rem;
            }
            
            /* Stack buttons vertically on very small screens */
            .btn-group-responsive {
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }
            
            .btn-group-responsive .btn {
                width: 100%;
            }
        }
        
        /* Landscape orientation optimization */
        @media (max-height: 500px) and (orientation: landscape) {
            #sidebar {
                overflow-y: auto;
            }
            
            #sidebar .sidebar-header {
                padding: 10px;
            }
            
            #sidebar .sidebar-header img {
                height: 40px !important;
                margin-bottom: 5px !important;
            }
        }
        
        /* Print styles - hide sidebar when printing */
        @media print {
            #sidebar {
                display: none !important;
            }
            
            #content {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            
            .navbar {
                display: none !important;
            }
            
            .btn, .dropdown {
                display: none !important;
            }
        }
        
        /* Utility classes for responsive tables */
        .table-responsive-mobile {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            display: block;
            width: 100%;
        }
        
        /* Ensure images are responsive */
        img {
            max-width: 100%;
            height: auto;
        }
        
        /* Smooth transitions for sidebar */
        #sidebar {
            transition: all 0.3s ease-in-out;
        }

        /* Prevent horizontal scroll on body */
        body {
            overflow-x: hidden;
        }

        /* Desktop sidebar minimized state */
        @media (min-width: 992px) {
            #sidebar.minimized {
                min-width: 65px;
                max-width: 65px;
                overflow: hidden;
            }
            #sidebar.minimized .sidebar-header {
                padding: 16px 0;
                text-align: center;
            }
            #sidebar.minimized .sidebar-hd-inner {
                justify-content: center;
            }
            #sidebar.minimized .sidebar-hd-inner > div {
                display: none !important;
            }
            #sidebar.minimized .sidebar-logo-img {
                max-height: 30px !important;
                max-width: 52px !important;
                height: auto !important;
                width: auto !important;
            }
            /* Sembunyikan teks dengan font-size: 0, icon tetap terlihat */
            #sidebar.minimized ul li > a {
                padding: 14px 0 !important;
                justify-content: center !important;
                font-size: 0 !important;
                overflow: hidden;
                width: 65px;
            }
            #sidebar.minimized ul li > a > i {
                font-size: 1.05rem !important;
                margin-right: 0 !important;
                margin-left: 0 !important;
                width: auto !important;
                min-width: auto !important;
            }
            /* Sembunyikan chevron sama sekali */
            #sidebar.minimized ul li > a > i.fa-chevron-down {
                display: none !important;
                font-size: 0 !important;
            }
            #sidebar.minimized .submenu-pelanggan,
            #sidebar.minimized .submenu-approval,
            #sidebar.minimized .submenu-special-day {
                display: none !important;
            }
            /* Logout button */
            #sidebar.minimized ul.border-top li form button {
                padding: 14px 0 !important;
                justify-content: center !important;
                font-size: 0 !important;
                width: 65px;
                overflow: hidden;
            }
            #sidebar.minimized ul.border-top li form button > i {
                font-size: 1.05rem !important;
                margin-right: 0 !important;
            }
            /* Tooltip saat hover di icon */
            #sidebar.minimized ul li > a[title]:hover::after {
                content: attr(title);
                position: absolute;
                left: 65px;
                background: #333;
                color: #fff;
                padding: 5px 10px;
                border-radius: 5px;
                font-size: 0.82rem;
                white-space: nowrap;
                z-index: 1000;
                box-shadow: 2px 2px 6px rgba(0,0,0,0.2);
            }
            #sidebar.minimized ul li {
                position: relative;
            }
        }
    </style>
</head>
<body class="{{ !empty($activeTheme['is_dark']) ? 'sidebar-theme-dark' : '' }}">

<div class="sidebar-overlay" id="sidebarOverlay"></div>
<div class="wrapper">
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-hd-inner">
                <img src="{{ asset('images/pramita.png') }}" alt="Pramita Lab" class="sidebar-logo-img">
                <div>
                    <span class="sidebar-brand-name">CRM <span>System</span></span>
                    <span class="sidebar-brand-sub">Medical Lab</span>
                </div>
            </div>
        </div>



        <ul class="list-unstyled components">
            @if(Auth::user()->canAccessMenu('dashboard'))
            <li class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <a href="{{ route('dashboard') }}" title="Dashboard Utama">
                    <i class="fas fa-chart-line"></i> Dashboard Utama
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('pelanggan') || Auth::user()->canAccessAnyMenu(['pelanggan.index', 'pelanggan.input', 'pelanggan.khusus', 'pelanggan.update-nik', 'pelanggan.search-by-phone']))
            @php
                $pelangganActive = request()->routeIs('pelanggan.index')
                                || request()->routeIs('pelanggan.show')
                                || request()->routeIs('pelanggan.input')
                                || request()->routeIs('pelanggan.create')
                                || request()->routeIs('pelanggan.edit')
                                || request()->routeIs('pelanggan.khusus*')
                                || request()->routeIs('pelanggan.update-nik.*')
                                || request()->routeIs('pelanggan.search-by-phone.*')
                                || request()->routeIs('pelanggan.sinkronisasi')
                                || request()->routeIs('pelanggan.sinkronisasi.result');
            @endphp
            <li class="{{ $pelangganActive ? 'active' : '' }}">
                <a href="#pelangganSubmenu"
                   data-bs-toggle="collapse"
                   class="pelanggan-toggle"
                   aria-expanded="{{ $pelangganActive ? 'true' : 'false' }}"
                   aria-controls="pelangganSubmenu"
                   title="Data Pelanggan">
                    <i class="fas fa-users"></i> Data Pelanggan
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="list-unstyled submenu-pelanggan collapse {{ $pelangganActive ? 'show' : '' }}" id="pelangganSubmenu">
                    @if(Auth::user()->canAccessMenu('pelanggan.index'))
                    <li class="{{ (request()->routeIs('pelanggan.index') || request()->routeIs('pelanggan.show') || request()->routeIs('pelanggan.edit')) ? 'active' : '' }}">
                        <a href="{{ route('pelanggan.index') }}">
                            <i class="fas fa-chart-bar me-2"></i>Dashboard Pelanggan
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('pelanggan.input'))
                    <li class="{{ (request()->routeIs('pelanggan.input') || request()->routeIs('pelanggan.create')) ? 'active' : '' }}">
                        <a href="{{ route('pelanggan.input') }}">
                            <i class="fas fa-file-import me-2"></i>Input Data Pelanggan
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('pelanggan.khusus'))
                    <li class="{{ request()->routeIs('pelanggan.khusus*') ? 'active' : '' }}">
                        <a href="{{ route('pelanggan.khusus.index') }}">
                            <i class="fas fa-star me-2"></i>Pelanggan Khusus
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('pelanggan.update-nik'))
                    <li class="{{ request()->routeIs('pelanggan.update-nik.*') ? 'active' : '' }}">
                        <a href="{{ route('pelanggan.update-nik.index') }}">
                            <i class="fas fa-id-card me-2"></i>Update NIK
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('pelanggan.search-by-phone'))
                    <li class="{{ request()->routeIs('pelanggan.search-by-phone.*') ? 'active' : '' }}">
                        <a href="{{ route('pelanggan.search-by-phone.index') }}">
                            <i class="fas fa-phone-square-alt me-2"></i>Search by Phone
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('laporan'))
            <li class="{{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <a href="{{ route('laporan.index') }}" title="Laporan">
                    <i class="fas fa-file-alt"></i> Laporan
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('pertumbuhan-kelas'))
            <li class="{{ request()->routeIs('pertumbuhan-kelas.*') ? 'active' : '' }}">
                <a href="{{ route('pertumbuhan-kelas.index') }}" title="Pertumbuhan Kelas">
                    <i class="fas fa-chart-line"></i> Pertumbuhan Kelas
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('evaluasi-promo'))
            <li class="{{ request()->routeIs('evaluasi-promo.*') ? 'active' : '' }}">
                <a href="{{ route('evaluasi-promo.index') }}" title="Evaluasi Event/Promo">
                    <i class="fas fa-bullhorn"></i> Evaluasi Event/Promo
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('evaluasi-markom') || Auth::user()->canAccessMenu('evaluasi-promo-markom'))
            @php
                $markomActive = request()->routeIs('evaluasi-markom.*') || request()->routeIs('evaluasi-promo-markom.*');
            @endphp
            <li class="{{ $markomActive ? 'active' : '' }}">
                <a href="#markomProgramSubmenu"
                   data-bs-toggle="collapse"
                   class="special-day-toggle"
                   aria-expanded="{{ $markomActive ? 'true' : 'false' }}"
                   aria-controls="markomProgramSubmenu"
                   title="Evaluasi Program Markom">
                    <i class="fas fa-bullhorn"></i> Evaluasi Program Markom
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="list-unstyled submenu-special-day collapse {{ $markomActive ? 'show' : '' }}" id="markomProgramSubmenu">
                    @if(Auth::user()->canAccessMenu('evaluasi-markom'))
                    <li class="{{ request()->routeIs('evaluasi-markom.*') ? 'active' : '' }}">
                        <a href="{{ route('evaluasi-markom.index') }}">
                            <i class="fas fa-ticket-alt me-2"></i>Evaluasi Voucher
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('evaluasi-promo-markom') || Auth::user()->canAccessMenu('evaluasi-markom'))
                    <li class="{{ request()->routeIs('evaluasi-promo-markom.*') ? 'active' : '' }}">
                        <a href="{{ route('evaluasi-promo-markom.index') }}">
                            <i class="fas fa-tags me-2"></i>Evaluasi Promo Markom
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('retention'))
            <li class="{{ request()->routeIs('retention.*') ? 'active' : '' }}">
                <a href="{{ route('retention.index') }}" title="Analisis Data">
                    <i class="fas fa-recycle"></i> Analisis Data
                </a>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('special-day') || Auth::user()->canAccessAnyMenu(['special-day.birthday', 'special-day.kunjungan-terakhir']))
            @php
                $specialDayActive = request()->routeIs('special-day.*');
            @endphp
            <li class="{{ $specialDayActive ? 'active' : '' }}">
                <a href="#specialDaySubmenu"
                   data-bs-toggle="collapse"
                   class="special-day-toggle"
                   aria-expanded="{{ $specialDayActive ? 'true' : 'false' }}"
                   aria-controls="specialDaySubmenu"
                   title="Special Day Member">
                    <i class="fas fa-birthday-cake"></i> Special Day Member
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="list-unstyled submenu-special-day collapse {{ $specialDayActive ? 'show' : '' }}" id="specialDaySubmenu">
                    @if(Auth::user()->canAccessMenu('special-day.birthday'))
                    <li class="{{ request()->routeIs('special-day.birthday*') ? 'active' : '' }}">
                        <a href="{{ route('special-day.birthday') }}">
                            <i class="fas fa-birthday-cake me-2"></i>Birthday Reminder
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('special-day.kunjungan-terakhir'))
                    <li class="{{ request()->routeIs('special-day.kunjungan-terakhir*') ? 'active' : '' }}">
                        <a href="{{ route('special-day.kunjungan-terakhir') }}">
                            <i class="fas fa-calendar-times me-2"></i>Kunjungan Terakhir
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('korporasi') || Auth::user()->canAccessAnyMenu(['korporasi.perusahaan', 'korporasi.import', 'korporasi.kunjungan', 'korporasi.master']))
            @php
                $korporasiActive = request()->routeIs('korporasi.*');
            @endphp
            <li class="{{ $korporasiActive ? 'active' : '' }}">
                <a href="#korporasiSubmenu"
                   data-bs-toggle="collapse"
                   class="korporasi-toggle"
                   aria-expanded="{{ $korporasiActive ? 'true' : 'false' }}"
                   aria-controls="korporasiSubmenu"
                   title="Pemetaan Potensi Korporasi">
                    <i class="fas fa-building"></i> Potensi Korporasi
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="list-unstyled submenu-korporasi collapse {{ $korporasiActive ? 'show' : '' }}" id="korporasiSubmenu">
                    @if(Auth::user()->canAccessMenu('korporasi.perusahaan'))
                    <li class="{{ (request()->routeIs('korporasi.perusahaan.index') || request()->routeIs('korporasi.perusahaan.show') || request()->routeIs('korporasi.perusahaan.create') || request()->routeIs('korporasi.perusahaan.edit')) ? 'active' : '' }}">
                        <a href="{{ route('korporasi.perusahaan.index') }}">
                            <i class="fas fa-city me-2"></i>Data Perusahaan
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('korporasi.import'))
                    <li class="{{ request()->routeIs('korporasi.perusahaan.import.*') ? 'active' : '' }}">
                        <a href="{{ route('korporasi.perusahaan.import.page') }}">
                            <i class="fas fa-file-excel me-2"></i>Import Excel
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('korporasi.kunjungan'))
                    <li class="{{ request()->routeIs('korporasi.kunjungan.*') ? 'active' : '' }}">
                        <a href="{{ route('korporasi.kunjungan.index') }}">
                            <i class="fas fa-calendar-check me-2"></i>Kunjungan Rekanan
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('korporasi.master'))
                    <li class="{{ request()->routeIs('korporasi.master.*') ? 'active' : '' }}">
                        <a href="{{ route('korporasi.master.index') }}">
                            <i class="fas fa-database me-2"></i>Master Data Korporasi
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            @if(Auth::user()->canAccessMenu('approval') || Auth::user()->canAccessAnyMenu(['approval.pelanggan-khusus', 'approval.kunjungan', 'approval.pelanggan', 'approval.naik-kelas']))
            @php
                $approvalActive = request()->routeIs('approval.pelanggan-khusus')
                               || request()->routeIs('approval.kunjungan')
                               || request()->routeIs('approval.pelanggan')
                               || request()->routeIs('approval.naik-kelas');
            @endphp
            <li class="{{ $approvalActive ? 'active' : '' }}">
                <a href="#approvalSubmenu"
                   data-bs-toggle="collapse"
                   class="approval-toggle"
                   aria-expanded="{{ $approvalActive ? 'true' : 'false' }}"
                   aria-controls="approvalSubmenu"
                   title="Approval">
                    <i class="fas fa-check-double"></i> Approval
                    <i class="fas fa-chevron-down"></i>
                </a>
                <ul class="list-unstyled submenu-approval collapse {{ $approvalActive ? 'show' : '' }}" id="approvalSubmenu">
                    @if(Auth::user()->canAccessMenu('approval.pelanggan-khusus'))
                    <li class="{{ request()->routeIs('approval.pelanggan-khusus') ? 'active' : '' }}">
                        <a href="{{ route('approval.pelanggan-khusus') }}">
                            <i class="fas fa-star me-2"></i>Pelanggan Khusus
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('approval.kunjungan'))
                    <li class="{{ request()->routeIs('approval.kunjungan') ? 'active' : '' }}">
                        <a href="{{ route('approval.kunjungan') }}">
                            <i class="fas fa-calendar-check me-2"></i>Data Kunjungan
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('approval.pelanggan'))
                    <li class="{{ request()->routeIs('approval.pelanggan') ? 'active' : '' }}">
                        <a href="{{ route('approval.pelanggan') }}">
                            <i class="fas fa-users me-2"></i>Data Pelanggan
                        </a>
                    </li>
                    @endif
                    @if(Auth::user()->canAccessMenu('approval.naik-kelas'))
                    <li class="{{ request()->routeIs('approval.naik-kelas') ? 'active' : '' }}">
                        <a href="{{ route('approval.naik-kelas') }}">
                            <i class="fas fa-arrow-up me-2"></i>Ubah Kelas
                        </a>
                    </li>
                    @endif
                </ul>
            </li>
            @endif

            {{-- Menu Khusus IT --}}
            @if(Auth::user()->canAccessMenu('menu-it') || Auth::user()->canAccessAnyMenu(['it.users', 'it.cabang', 'it.activity-log', 'it.import-batch', 'it.update-pemeriksaan', 'it.update-mou', 'it.update-kolom-terbaru', 'it.hak-akses', 'it.markom-master']))
            @if(Auth::user()->canAccessMenu('it.users'))
            <li class="{{ request()->routeIs('users*') ? 'active' : '' }}">
                <a href="{{ route('users.index') }}" title="Manajemen User">
                    <i class="fas fa-user-cog"></i> Manajemen User
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.hak-akses'))
            <li class="{{ request()->routeIs('hak-akses*') ? 'active' : '' }}">
                <a href="{{ route('hak-akses.index') }}" title="Hak Akses Management">
                    <i class="fas fa-user-shield"></i> Hak Akses Management
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.cabang'))
            <li class="{{ request()->routeIs('cabang.*') ? 'active' : '' }}">
                <a href="{{ route('cabang.index') }}" title="Manajemen Cabang">
                    <i class="fas fa-building"></i> Manajemen Cabang
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.activity-log'))
            <li class="{{ request()->routeIs('activity-log*') ? 'active' : '' }}">
                <a href="{{ route('activity-log.index') }}" title="Log Aktivitas">
                    <i class="fas fa-history"></i> Log Aktivitas
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.import-batch'))
            <li class="{{ request()->routeIs('import-batch*') ? 'active' : '' }}">
                <a href="{{ route('import-batch.index') }}" title="Riwayat Import">
                    <i class="fas fa-undo-alt"></i> Riwayat Import
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.update-pemeriksaan'))
            <li class="{{ request()->routeIs('kunjungan.update-pemeriksaan*') ? 'active' : '' }}">
                <a href="{{ route('kunjungan.update-pemeriksaan.index') }}" title="Update Pemeriksaan">
                    <i class="fas fa-notes-medical"></i> Update Pemeriksaan
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.update-mou'))
            <li class="{{ request()->routeIs('kunjungan.update-mou*') ? 'active' : '' }}">
                <a href="{{ route('kunjungan.update-mou.index') }}" title="Update MOU / Agreement">
                    <i class="fas fa-file-contract"></i> Update MOU / Agreement
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.update-kolom-terbaru'))
            <li class="{{ request()->routeIs('kunjungan.update-kolom-terbaru*') ? 'active' : '' }}">
                <a href="{{ route('kunjungan.update-kolom-terbaru.index') }}" title="Update Kolom Terbaru">
                    <i class="fas fa-columns"></i> Update Kolom Terbaru
                </a>
            </li>
            @endif
            @if(Auth::user()->canAccessMenu('it.markom-master'))
            <li class="{{ request()->routeIs('markom-master*') ? 'active' : '' }}">
                <a href="{{ route('markom-master.index') }}" title="Master Markom">
                    <i class="fas fa-tags"></i> Master Markom
                </a>
            </li>
            @endif
            @endif

            {{-- Dynamic Custom Menus Added by IT --}}
            @php
                $customMenus = \App\Models\Menu::whereNull('parent_id')
                    ->whereNotIn('code', ['dashboard', 'pelanggan', 'laporan', 'pertumbuhan-kelas', 'evaluasi-promo', 'evaluasi-markom', 'evaluasi-promo-markom', 'retention', 'special-day', 'korporasi', 'approval', 'menu-it'])
                    ->where('is_active', true)
                    ->with('children')
                    ->orderBy('order_no')
                    ->get();
            @endphp
            @foreach($customMenus as $cm)
                @if(Auth::user()->canAccessMenu($cm->code) || ($cm->children->isNotEmpty() && Auth::user()->canAccessAnyMenu($cm->children->pluck('code')->toArray())))
                    @if($cm->children->isEmpty())
                        <li class="{{ ($cm->route_name && request()->routeIs($cm->route_name . '*')) ? 'active' : '' }}">
                            <a href="{{ $cm->route_name && Route::has($cm->route_name) ? route($cm->route_name) : '#' }}" title="{{ $cm->name }}">
                                <i class="{{ $cm->icon ?? 'fas fa-circle' }}"></i> {{ $cm->name }}
                            </a>
                        </li>
                    @else
                        @php
                            $subActive = false;
                            foreach($cm->children as $sub) {
                                if ($sub->route_name && request()->routeIs($sub->route_name . '*')) { $subActive = true; break; }
                            }
                        @endphp
                        <li class="{{ $subActive ? 'active' : '' }}">
                            <a href="#customMenu_{{ $cm->id }}" data-bs-toggle="collapse" class="{{ $subActive ? '' : 'collapsed' }}" aria-expanded="{{ $subActive ? 'true' : 'false' }}">
                                <i class="{{ $cm->icon ?? 'fas fa-folder' }}"></i> {{ $cm->name }}
                                <i class="fas fa-chevron-down"></i>
                            </a>
                            <ul class="list-unstyled collapse {{ $subActive ? 'show' : '' }}" id="customMenu_{{ $cm->id }}">
                                @foreach($cm->children as $sub)
                                    @if(Auth::user()->canAccessMenu($sub->code))
                                        <li class="{{ ($sub->route_name && request()->routeIs($sub->route_name . '*')) ? 'active' : '' }}">
                                            <a href="{{ $sub->route_name && Route::has($sub->route_name) ? route($sub->route_name) : '#' }}">
                                                <i class="{{ $sub->icon ?? 'fas fa-circle' }} me-2"></i>{{ $sub->name }}
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </li>
                    @endif
                @endif
            @endforeach
        </ul>


        <ul class="list-unstyled components border-top pt-2">
            <li>
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="dropdown-item px-4 py-3 text-danger" style="background:none; border:none; width:100%; text-align:left; display:flex; align-items:center;">
                        <i class="fas fa-sign-out-alt me-3"></i> Logout
                    </button>
                </form>
            </li>
        </ul>
    </nav>

    <!-- Page Content -->
    <div id="content">
        <nav class="navbar navbar-expand-lg navbar-light bg-white rounded shadow-sm mb-4">
            <div class="container-fluid">
                <button type="button" id="sidebarCollapse" class="btn btn-light text-primary">
                    <i class="fas fa-bars"></i>
                </button>
                {{-- <a class="navbar-brand ms-3 d-flex align-items-center" href="{{ route('dashboard') }}">
                    <img src="{{ asset('images/pramita.png') }}" alt="Pramita Lab" height="35" class="me-2">
                    <!-- <span class="fw-bold text-primary">Pramita Lab</span> -->
                </a> --}}
                <div class="ms-auto d-flex align-items-center gap-2">
                    {{-- Dropdown Profil User --}}
                    <div class="dropdown">
                        <button class="btn btn-light border d-flex align-items-center gap-2 px-3 py-2 dropdown-toggle"
                                type="button" id="profileDropdown"
                                data-bs-toggle="dropdown" aria-expanded="false"
                                style="border-radius:8px;">
                            <div class="rounded-circle bg-primary d-flex align-items-center justify-content-center"
                                 style="width:30px;height:30px;min-width:30px;">
                                <i class="fas fa-user text-white" style="font-size:0.75rem;"></i>
                            </div>
                            <div class="text-start d-none d-md-block" style="line-height:1.2;">
                                <div class="fw-semibold text-dark" style="font-size:0.85rem;">{{ Auth::user()->name }}</div>
                                <div class="text-muted" style="font-size:0.72rem;">{{ Auth::user()->role?->name ?? 'User' }}</div>
                            </div>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-1" aria-labelledby="profileDropdown"
                            style="min-width:200px; border-radius:10px;">
                            <li>
                                <div class="px-3 py-2 border-bottom">
                                    <div class="fw-semibold text-dark" style="font-size:0.85rem;">{{ Auth::user()->name }}</div>
                                    <div class="text-muted" style="font-size:0.75rem;">{{ Auth::user()->email }}</div>
                                    <span class="badge bg-primary mt-1" style="font-size:0.7rem;">{{ Auth::user()->role?->name ?? 'User' }}</span>
                                </div>
                            </li>
                            <li>
                                <a class="dropdown-item d-flex align-items-center gap-2 py-2"
                                   href="{{ route('profile.edit') }}">
                                    <i class="fas fa-user-edit text-primary" style="width:16px;"></i>
                                    <span>Profil Saya</span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit"
                                            class="dropdown-item d-flex align-items-center gap-2 py-2 text-danger">
                                        <i class="fas fa-sign-out-alt" style="width:16px;"></i>
                                        <span>Logout</span>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>


        {{-- Flash Messages --}}
        @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            {{ session('error') }}
            @if(session('import_errors'))
                <ul class="mb-0 mt-2">
                    @foreach(session('import_errors') as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            @endif
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif

        @if(session('warning'))
        <div class="alert alert-warning alert-dismissible fade show shadow-sm" role="alert">
            <i class="fas fa-exclamation-triangle me-2"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        @endif


        @yield('content')
        
        <!-- Footer Sederhana -->
        <footer class="text-center py-3 bg-white border-top mt-4">
            <p class="mb-0 text-muted small">&copy; {{ date('Y') }} Pramita Lab CRM System. All rights reserved.</p>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarCollapse = document.getElementById('sidebarCollapse');
        const sidebar = document.getElementById('sidebar');
        const sidebarOverlay = document.getElementById('sidebarOverlay');
        const SIDEBAR_KEY = 'sidebarMinimized';

        // Restore minimized state on desktop
        if (window.innerWidth > 991.98 && localStorage.getItem(SIDEBAR_KEY) === 'true') {
            sidebar.classList.add('minimized');
        }

        if (sidebarCollapse && sidebar) {
            sidebarCollapse.addEventListener('click', function() {
                if (window.innerWidth > 991.98) {
                    sidebar.classList.toggle('minimized');
                    const isMin = sidebar.classList.contains('minimized');
                    localStorage.setItem(SIDEBAR_KEY, isMin);
                    if (isMin) {
                        sidebar.querySelectorAll('.collapse.show').forEach(function(el) {
                            var bsCollapse = bootstrap.Collapse.getInstance(el);
                            if (bsCollapse) bsCollapse.hide();
                        });
                    }
                } else {
                    sidebar.classList.toggle('active');
                    if (sidebarOverlay) sidebarOverlay.classList.toggle('active');
                }
            });
        }

        // Saat minimized & klik toggle submenu → expand sidebar dulu, lalu buka submenu
        sidebar.querySelectorAll('[data-bs-toggle="collapse"]').forEach(function(toggle) {
            toggle.addEventListener('click', function(e) {
                if (window.innerWidth > 991.98 && sidebar.classList.contains('minimized')) {
                    e.preventDefault();
                    e.stopImmediatePropagation();
                    sidebar.classList.remove('minimized');
                    localStorage.setItem(SIDEBAR_KEY, 'false');
                    var targetId = toggle.getAttribute('href') || toggle.getAttribute('data-bs-target');
                    var targetEl = document.querySelector(targetId);
                    if (targetEl) {
                        var bsCollapse = bootstrap.Collapse.getOrCreateInstance(targetEl, { toggle: false });
                        bsCollapse.show();
                    }
                }
            }, true);
        });

        // Close sidebar when clicking overlay (mobile)
        if (sidebarOverlay && sidebar) {
            sidebarOverlay.addEventListener('click', function() {
                sidebar.classList.remove('active');
                sidebarOverlay.classList.remove('active');
            });
        }

        // Close sidebar when clicking menu item (mobile only)
        sidebar.querySelectorAll('a:not([data-bs-toggle="collapse"])').forEach(function(link) {
            link.addEventListener('click', function() {
                if (window.innerWidth <= 991.98) {
                    sidebar.classList.remove('active');
                    if (sidebarOverlay) sidebarOverlay.classList.remove('active');
                }
            });
        });

        // On resize: restore correct state
        window.addEventListener('resize', function() {
            if (window.innerWidth > 991.98) {
                sidebar.classList.remove('active');
                if (sidebarOverlay) sidebarOverlay.classList.remove('active');
                if (localStorage.getItem(SIDEBAR_KEY) === 'true') {
                    sidebar.classList.add('minimized');
                }
            } else {
                sidebar.classList.remove('minimized');
            }
        });
    });
</script>
        <script>
        // Global Approval Button Handler - untuk semua popup approval
        function updateApprovalBtn(radio) {
            const form = radio.closest('form');
            if (!form) return;
            const btn = form.querySelector('.approval-submit-btn');
            if (!btn) return;
            
            if (radio.value === 'approve') {
                btn.className = 'btn btn-success btn-sm px-4 approval-submit-btn';
                btn.innerHTML = '<i class="fas fa-check me-1"></i>Approve';
            } else if (radio.value === 'reject') {
                btn.className = 'btn btn-danger btn-sm px-4 approval-submit-btn';
                btn.innerHTML = '<i class="fas fa-times me-1"></i>Reject';
            }
        }
        </script>
        @yield('scripts')
        @include('partials.theme-picker', ['activeThemeKey' => $activeThemeKey, 'isGuest' => false])
</body>

</html>
