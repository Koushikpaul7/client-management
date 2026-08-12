<!DOCTYPE html>
<html lang="en" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'eMythMakers Clients Management System')</title>

    <script>
        (function() {
            const savedTheme = localStorage.getItem('theme') || 'dark';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS & Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            /* eMythMakers Corporate Brand Tokens */
            --emm-navy-deep: #0b132b;
            --emm-navy-surface: #1c2541;
            --emm-green-accent: #10b981;
            --emm-green-hover: #059669;
            --emm-green-subtle: #d1fae5;
            --emm-green-text: #047857;

            --brand-primary: #10b981;
            --brand-primary-hover: #059669;
            --brand-navy: #0b132b;
            --bs-body-font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            --bs-body-line-height: 1.4;
        }

        body, p, span, div, td, th, a, h1, h2, h3, h4, h5, h6, input, select, textarea, button, label, .badge {
            line-height: 1.4 !important;
        }

        body {
            font-family: var(--bs-body-font-family);
            letter-spacing: -0.01em;
            min-height: 100vh;
        }

        [data-bs-theme="light"] body {
            background-color: #f8fafc !important;
            color: #0f172a !important;
        }

        [data-bs-theme="dark"] body {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }

        /* Utility Classes */
        .fs-7 { font-size: 0.75rem !important; }
        .fs-8 { font-size: 0.6875rem !important; }
        .tracking-wider { letter-spacing: 0.05em; }

        /* eMythMakers Dark Navy Header */
        .emm-navbar {
            background-color: var(--emm-navy-deep) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08) !important;
        }

        .emm-navbar .nav-link {
            color: #94a3b8 !important;
            font-weight: 600;
            transition: all 0.15s ease-in-out;
        }

        .emm-navbar .nav-link:hover,
        .emm-navbar .nav-link.active {
            color: #10b981 !important;
            background-color: rgba(16, 185, 129, 0.1) !important;
        }

        .emm-search-input {
            background-color: var(--emm-navy-surface) !important;
            border: 1px solid #334155 !important;
            color: #ffffff !important;
            border-radius: 50rem;
        }

        .emm-search-input::placeholder {
            color: #64748b !important;
        }

        /* Card Styling */
        .card-dashboard {
            border: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px 0 rgba(11, 19, 43, 0.03), 0 1px 2px 0 rgba(11, 19, 43, 0.02);
            border-radius: 0.75rem;
            transition: transform 0.15s ease-in-out, box-shadow 0.15s ease-in-out;
        }
        [data-bs-theme="light"] .card-dashboard { background: #ffffff !important; border-color: #e2e8f0 !important; }
        [data-bs-theme="dark"] .card-dashboard { background: #1e293b !important; border-color: #334155 !important; }

        .icon-box {
            width: 44px;
            height: 44px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 0.625rem;
            flex-shrink: 0;
        }

        .avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 13px;
            flex-shrink: 0;
            margin-right: 8px;
        }
        .avatar-emm { background: #0b132b; color: #10b981; border: 1px solid rgba(16, 185, 129, 0.3); }
        .avatar-emerald { background: #d1fae5; color: #047857; }
        .avatar-amber { background: #fef3c7; color: #b45309; }
        .avatar-rose { background: #ffe4e6; color: #be123c; }

        /* Table Custom */
        .table-custom {
            margin-bottom: 0;
        }
        .table-custom th {
            font-size: 0.725rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            padding: 0.875rem 1rem;
            border-bottom: 1px solid;
        }
        [data-bs-theme="light"] .table-custom th { color: #64748b; background: #f1f5f9; border-color: #e2e8f0; }
        [data-bs-theme="dark"] .table-custom th { color: #94a3b8; background: #0f172a; border-color: #334155; }

        .table-custom td {
            padding: 0.875rem 1rem;
        }

        /* Nav Tabs Bordered */
        .nav-tabs-bordered {
            border-bottom: 2px solid #e2e8f0;
            gap: 1.5rem;
        }
        [data-bs-theme="dark"] .nav-tabs-bordered { border-color: #334155; }
        .nav-tabs-bordered .nav-link {
            border: 0;
            border-bottom: 2px solid transparent;
            margin-bottom: -2px;
            padding: 0.625rem 0.25rem;
            font-weight: 600;
            color: #64748b;
            background: transparent !important;
            transition: all 0.15s ease-in-out;
        }
        .nav-tabs-bordered .nav-link:hover { color: #10b981; }
        .nav-tabs-bordered .nav-link.active {
            color: #10b981;
            border-bottom-color: #10b981;
        }

        /* Buttons & Brand Tokens */
        .btn-brand, .btn-emm-primary {
            background-color: var(--emm-green-accent);
            color: #ffffff;
            font-weight: 600;
            border: 0;
            padding: 0.5rem 1.25rem;
            border-radius: 0.5rem;
            transition: all 0.15s ease-in-out;
        }
        .btn-brand:hover, .btn-emm-primary:hover {
            background-color: var(--emm-green-hover);
            color: #ffffff;
        }

        .form-control:focus, .form-select:focus {
            border-color: #10b981;
            box-shadow: 0 0 0 0.25rem rgba(16, 185, 129, 0.15);
        }

        /* Pagination Styling */
        .pagination {
            margin-bottom: 0;
            gap: 0.25rem;
        }
        .pagination .page-item .page-link {
            border-radius: 0.375rem;
            border: 1px solid #e2e8f0;
            padding: 0.375rem 0.75rem;
            font-size: 0.8125rem;
            font-weight: 600;
            color: #64748b;
        }
        [data-bs-theme="dark"] .pagination .page-item .page-link {
            background-color: #1e293b;
            border-color: #334155;
            color: #94a3b8;
        }
        .pagination .page-item.active .page-link {
            background-color: var(--emm-green-accent) !important;
            border-color: var(--emm-green-accent) !important;
            color: #ffffff !important;
        }

        /* Glassmorphism Modals */
        .modal-content {
            border-radius: 1rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        .modal-backdrop.show {
            backdrop-filter: blur(4px);
            opacity: 0.6;
        }

        .navbar-brand-badge {
            width: 36px;
            height: 36px;
            background: #10b981;
            color: #0b132b;
            border-radius: 0.5rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }
    </style>
</head>
<body>
    @if(session()->has('user_id'))
    <!-- eMythMakers Sleek Top Header Navbar -->
    <nav class="navbar navbar-expand-lg emm-navbar sticky-top">
        <div class="container-fluid px-4">
            <!-- Brand Logo -->
            <a class="navbar-brand d-flex align-items-center gap-2 fw-bold text-decoration-none" href="{{ route('dashboard') }}">
                <div class="navbar-brand-badge shadow-sm">
                    <i class="bi bi-layers-half fs-5"></i>
                </div>
                <span class="fs-5 tracking-tight text-white">eMyth<span style="color: var(--emm-green-accent);">Makers</span></span>
            </a>

            <!-- Mobile Toggler -->
            <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>

            @php
                $loggedUser = \App\Models\User::find(session('user_id'));
                $initials = $loggedUser ? strtoupper(substr($loggedUser->name, 0, 2)) : 'AD';
            @endphp

            <!-- Nav Links -->
            <div class="collapse navbar-collapse ms-lg-4" id="mainNavbar">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0 gap-1 fw-semibold fs-7">
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-3 {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                            <i class="bi bi-grid-1x2-fill me-1.5"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-3 {{ request()->routeIs('clients.*') ? 'active' : '' }}" href="{{ route('clients.index') }}">
                            <i class="bi bi-people-fill me-1.5"></i> Clients
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-3 {{ request()->routeIs('orders.*') ? 'active' : '' }}" href="{{ route('orders.index') }}">
                            <i class="bi bi-box-seam-fill me-1.5"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-3 {{ request()->routeIs('invoices.*') ? 'active' : '' }}" href="{{ route('invoices.index') }}">
                            <i class="bi bi-receipt-cutoff me-1.5"></i> Invoices
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-3 {{ request()->routeIs('custom-fields.*') ? 'active' : '' }}" href="{{ route('custom-fields.index') }}">
                            <i class="bi bi-sliders me-1.5"></i> Custom Fields
                        </a>
                    </li>
                    @if($loggedUser && $loggedUser->role === 'super_admin')
                    <li class="nav-item">
                        <a class="nav-link px-3 rounded-3 {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}">
                            <i class="bi bi-shield-lock-fill me-1.5"></i> Admin Users
                        </a>
                    </li>
                    @endif
                </ul>
            </div>

            <!-- Right Controls -->
            <div class="d-flex align-items-center gap-3 ms-auto">
                <!-- Theme Toggle Button -->
                <button type="button" class="btn btn-sm btn-outline-light rounded-pill px-3 py-1.5 d-flex align-items-center gap-1.5 shadow-sm border-opacity-25" id="themeToggleBtn" title="Toggle Light/Dark Theme" style="background: rgba(255, 255, 255, 0.08);">
                    <i class="bi bi-sun-fill text-warning fs-6" id="themeIcon"></i>
                    <span class="fs-8 fw-bold text-white text-uppercase tracking-wider d-none d-sm-inline" id="themeText">Dark</span>
                </button>

                <!-- Admin User Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-link text-decoration-none p-0 d-flex align-items-center gap-2 dropdown-toggle text-white" type="button" data-bs-toggle="dropdown">
                        <div class="avatar-circle avatar-emm shadow-sm">
                            {{ $initials }}
                        </div>
                        <div class="text-start d-none d-md-block">
                            <div class="fw-bold small lh-1 text-white">{{ $loggedUser->name ?? 'Admin' }}</div>
                            <div class="extra-small text-uppercase fw-semibold" style="font-size: 10px; color: #10b981;">{{ str_replace('_', ' ', $loggedUser->role ?? 'admin') }}</div>
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                        <li>
                            <div class="dropdown-header fw-semibold text-uppercase fs-8 text-muted">Account Controls</div>
                        </li>
                        @if($loggedUser && $loggedUser->role === 'super_admin')
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('admin.users.index') }}">
                                <i class="bi bi-shield-lock me-2 text-success"></i> Admin Users Management
                            </a>
                        </li>
                        @endif
                        <li>
                            <a class="dropdown-item py-2" href="{{ route('custom-fields.index') }}">
                                <i class="bi bi-sliders me-2 text-success"></i> Dynamic Custom Fields
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger py-2">
                                    <i class="bi bi-box-arrow-right me-2"></i> Log Out
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>
    @endif

    <!-- Main Content Area -->
    <main class="py-4">
        <div class="container-fluid px-4">
            <!-- Flash Status Alerts -->
            @if (session('status'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('status') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 mb-4" role="alert">
                    <div class="fw-bold mb-1"><i class="bi bi-exclamation-triangle-fill me-2"></i> Attention required:</div>
                    <ul class="mb-0 ps-3 small">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const themeToggleBtn = document.getElementById('themeToggleBtn');
            const themeIcon = document.getElementById('themeIcon');
            const themeText = document.getElementById('themeText');
            const htmlEl = document.documentElement;

            function updateThemeUI(theme) {
                htmlEl.setAttribute('data-bs-theme', theme);
                localStorage.setItem('theme', theme);

                if (themeIcon) {
                    if (theme === 'dark') {
                        themeIcon.className = 'bi bi-sun-fill text-warning fs-6';
                        if (themeText) themeText.textContent = 'Dark';
                    } else {
                        themeIcon.className = 'bi bi-moon-stars-fill text-info fs-6';
                        if (themeText) themeText.textContent = 'Light';
                    }
                }
            }

            const currentTheme = htmlEl.getAttribute('data-bs-theme') || 'dark';
            updateThemeUI(currentTheme);

            if (themeToggleBtn) {
                themeToggleBtn.addEventListener('click', (e) => {
                    e.preventDefault();
                    const activeTheme = htmlEl.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
                    updateThemeUI(activeTheme);
                });
            }
        });
    </script>
    @stack('scripts')
</body>
</html>