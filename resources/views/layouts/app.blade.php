<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>
        @yield('title', 'Dashboard')
        | {{ config('app.name', 'Store Manager POS') }}
    </title>

    {{-- Fonts --}}
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet" />
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.min.css"
        integrity="sha512-QeR2VH+lsBE5LSAe1Q5EnTBbe7XTBubt8dG93Y7gidSgdMCr8nVqKcfKAMyN96SV8KDbZVTDXChatu5G2KQGzg=="
        crossorigin="anonymous"
        referrerpolicy="no-referrer"
    />

    {{-- Vendor CSS --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/css/select2.min.css" rel="stylesheet" />
    <link
        href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet"
    />

    {{-- jQuery (required by Select2) --}}
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.min.js"
        crossorigin="anonymous"
        referrerpolicy="no-referrer"
    ></script>

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #111827;
            --sidebar-text: #cbd5e1;
            --sidebar-hover: rgba(255, 255, 255, 0.08);
            --sidebar-active: #2563eb;
            --bs-body-font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif;

            --page-bg: #f3f4f6;
            --surface: #ffffff;
            --surface-muted: #f9fafb;
            --border: #e5e7eb;
            --text: #1f2937;
            --text-muted: #6b7280;
        }

        body {
            background: var(--page-bg);
            color: var(--text);
        }

        /* ---------- Sidebar ---------- */
        .app-sidebar {
            width: var(--sidebar-width);
            background: var(--sidebar-bg);
            --bs-offcanvas-width: var(--sidebar-width);
            color: #e5e7eb;
        }
        @media (min-width: 992px) {
            /* Bootstrap's .offcanvas-lg forces a transparent bg / auto size on desktop, so we override it */
            .app-sidebar.offcanvas-lg {
                position: fixed !important;
                top: 0;
                bottom: 0;
                left: 0;
                z-index: 1030;
                width: var(--sidebar-width) !important;
                height: 100vh !important;
                background-color: var(--sidebar-bg) !important;
                border-right: 1px solid rgba(255, 255, 255, 0.06) !important;
                display: flex !important;
                flex-direction: column;
            }
            .app-main {
                margin-left: var(--sidebar-width);
            }
        }
        @media (max-width: 991.98px) {
            .app-sidebar.offcanvas-lg {
                background-color: var(--sidebar-bg);
            }
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1.25rem 1.25rem;
            color: #fff;
            text-decoration: none;
            font-weight: 700;
            font-size: 1.1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }
        .brand-icon {
            width: 36px;
            height: 36px;
            border-radius: 8px;
            display: grid;
            place-items: center;
            background: var(--sidebar-active);
            color: #fff;
        }

        .sidebar-nav {
            padding: 1rem 0.75rem;
            overflow-y: auto;
            flex: 1;
        }
        .sidebar-nav .nav-link,
        .sidebar-nav .menu-toggle {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            width: 100%;
            padding: 0.65rem 0.85rem;
            color: var(--sidebar-text);
            background: none;
            border: 0;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 500;
            text-align: left;
            text-decoration: none;
            transition:
                background-color 0.15s,
                color 0.15s;
        }
        .sidebar-nav .nav-link:hover,
        .sidebar-nav .menu-toggle:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }
        .sidebar-nav .nav-link.is-active {
            background: var(--sidebar-active);
            color: #fff;
        }
        .sidebar-nav .menu-toggle.is-open {
            color: #fff;
        }
        .sidebar-nav .menu-icon {
            width: 20px;
            text-align: center;
            font-size: 1.05rem;
        }

        /* little arrow on the right that turns when the menu is open */
        .menu-toggle .chevron {
            margin-left: auto;
            font-size: 0.75rem;
            transition: transform 0.25s;
        }
        .menu-toggle[aria-expanded='true'] .chevron {
            transform: rotate(180deg);
        }

        /* the "All ..." and "Add ..." links under each menu */
        .submenu {
            list-style: none;
            margin: 0.25rem 0 0.5rem;
            padding: 0 0 0 1.35rem;
            border-left: 1px solid rgba(255, 255, 255, 0.18);
            margin-left: 1.45rem;
        }
        .submenu .nav-link {
            padding: 0.5rem 0.85rem;
            font-size: 0.9rem;
        }

        .sidebar-footer {
            padding: 0.9rem 1.25rem;
            color: var(--sidebar-text);
            font-size: 0.8rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* ---------- Top bar & content ---------- */
        .topbar {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: var(--surface);
            border-bottom: 1px solid var(--border);
            padding: 0.75rem 1.5rem;
        }
        .main-content {
            padding: 1.75rem 1.5rem 3rem;
        }
        .page-header {
            margin-bottom: 1.5rem;
        }
        .page-title {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0;
        }

        .card {
            --bs-card-bg: var(--surface);
            --bs-card-border-color: var(--border);
            --bs-card-cap-bg: var(--surface);
            border-radius: 12px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
        }
        .card-header {
            border-bottom: 1px solid var(--border);
            font-weight: 600;
            padding: 1rem 1.25rem;
        }
        .table {
            --bs-table-bg: transparent;
            --bs-table-color: var(--text);
            --bs-table-border-color: var(--border);
        }
        .table > :not(caption) > * > * {
            padding: 0.85rem 1rem;
        }
        .table thead th {
            background: var(--surface-muted);
            color: var(--text-muted);
            font-size: 0.8rem;
            font-weight: 600;
            border-bottom-width: 1px;
        }
        .form-label {
            font-weight: 500;
            font-size: 0.9rem;
        }

        /* Select2 aligned with Bootstrap 5 inputs */
        .select2-container--bootstrap-5 .select2-selection {
            min-height: 38px;
        }
        .select2-container--bootstrap-5 .select2-dropdown {
            z-index: 2000;
        }

        /* Keep Select2 dropdowns from being clipped inside tables */
        .table-responsive {
            overflow: visible;
        }
        .table {
            margin-bottom: 0;
        }

        :focus-visible {
            outline: 2px solid #60a5fa;
            outline-offset: 2px;
        }
    </style>

    @stack('styles')
</head>
<body>
    {{-- ================= Sidebar ================= --}}
    <aside
        id="sidebar"
        class="app-sidebar offcanvas-lg offcanvas-start d-flex flex-column"
        tabindex="-1"
        aria-label="Main navigation"
    >
        <div style="height: 60px; display: flex; align-items: center; justify-content: center" class="pt-2">
            <a href="{{ route('dashboard') }}" class="brand">
                <span class="brand-icon"><i class="bi bi-shop"></i></span>
                Store Manager
            </a>
        </div>

        <nav class="sidebar-nav">
            <ul class="nav flex-column gap-1">
                {{-- HOW TO ADD A NEW MENU:
                 copy one whole block below (from its title comment down to the closing </li>),
                 then change the word 'branches' to your module name, and change the icon and label text.
                 Wrap it in @can('yourmodule.view') ... @endcan so only the people who may open it can see it.
                 (the module name must exist in config/permissions.php) --}}

                {{-- the dashboard is open to every logged-in person --}}
                <li>
                    <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'is-active' : '' }}">
                        <i class="bi bi-speedometer2 menu-icon"></i> Dashboard
                    </a>
                </li>

                {{-- ===== BRANCHES ===== --}}
                @can('branches.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('branches*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-branches"
                        aria-expanded="{{ request()->is('branches*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-diagram-3 menu-icon"></i>
                        Branches
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-branches" class="collapse {{ request()->is('branches*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('branches.index') }}"
                                    class="nav-link {{ request()->routeIs('branches.index') ? 'is-active' : '' }}"
                                >All branches</a>
                            </li>
                            @can('branches.create')
                            <li>
                                <a
                                    href="{{ route('branches.create') }}"
                                    class="nav-link {{ request()->routeIs('branches.create') ? 'is-active' : '' }}"
                                >Add branch</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== WAREHOUSES ===== --}}
                @can('warehouses.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('warehouses*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-warehouses"
                        aria-expanded="{{ request()->is('warehouses*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-building menu-icon"></i>
                        Warehouses
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-warehouses" class="collapse {{ request()->is('warehouses*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('warehouses.index') }}"
                                    class="nav-link {{ request()->routeIs('warehouses.index') ? 'is-active' : '' }}"
                                >All warehouses</a>
                            </li>
                            @can('warehouses.create')
                            <li>
                                <a
                                    href="{{ route('warehouses.create') }}"
                                    class="nav-link {{ request()->routeIs('warehouses.create') ? 'is-active' : '' }}"
                                >Add warehouse</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== PRODUCTS ===== --}}
                @can('products.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('products*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-products"
                        aria-expanded="{{ request()->is('products*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-box-seam menu-icon"></i>
                        Products
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-products" class="collapse {{ request()->is('products*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('products.index') }}"
                                    class="nav-link {{ request()->routeIs('products.index') ? 'is-active' : '' }}"
                                >All products</a>
                            </li>
                            @can('products.create')
                            <li>
                                <a
                                    href="{{ route('products.create') }}"
                                    class="nav-link {{ request()->routeIs('products.create') ? 'is-active' : '' }}"
                                >Add product</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== STOCK & TRANSFERS ===== --}}
                @if (auth()->user()->can('stock.view') || auth()->user()->can('transfers.view'))
                @php $waitingTransfers = \App\Models\StockTransfer::waitingFor(auth()->user()); @endphp
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('stock*') || request()->is('transfers*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-stock"
                        aria-expanded="{{ request()->is('stock*') || request()->is('transfers*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-boxes menu-icon"></i>
                        Stock
                        @if ($waitingTransfers > 0)
                            <span class="badge bg-danger rounded-pill ms-2">{{ $waitingTransfers }}</span>
                        @endif
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-stock" class="collapse {{ request()->is('stock*') || request()->is('transfers*') ? 'show' : '' }}">
                        <ul class="submenu">
                            @can('stock.view')
                            <li>
                                <a
                                    href="{{ route('stock.index') }}"
                                    class="nav-link {{ request()->routeIs('stock.*') ? 'is-active' : '' }}"
                                >Stock of all branches</a>
                            </li>
                            @endcan
                            @can('transfers.view')
                            <li>
                                <a
                                    href="{{ route('transfers.index') }}"
                                    class="nav-link {{ request()->routeIs('transfers.index', 'transfers.show') ? 'is-active' : '' }}"
                                >
                                    Transfers
                                    @if ($waitingTransfers > 0)
                                        <span class="badge bg-danger rounded-pill ms-1">{{ $waitingTransfers }}</span>
                                    @endif
                                </a>
                            </li>
                            @endcan
                            @can('transfers.create')
                            <li>
                                <a
                                    href="{{ route('transfers.create') }}"
                                    class="nav-link {{ request()->routeIs('transfers.create') ? 'is-active' : '' }}"
                                >Request transfer</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endif

                {{-- ==== Units ====--}}
                @can('units.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('units*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-units"
                        aria-expanded="{{ request()->is('units*') ? 'true' : 'false' }}"
                    >
                        <i class="fa-solid fa-layer-group"></i>
                        Units
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-units" class="collapse {{ request()->is('units*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('units.index') }}"
                                    class="nav-link {{ request()->routeIs('units.index') ? 'is-active' : '' }}"
                                >List Units</a>
                            </li>
                            @can('units.create')
                            <li>
                                <a
                                    href="{{ route('units.create') }}"
                                    class="nav-link {{ request()->routeIs('units.create') ? 'is-active' : '' }}"
                                >Add Unit</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan
                {{-- ==== Categories ====--}}
                @can('categories.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('categories*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-categories"
                        aria-expanded="{{ request()->is('categories*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-tags menu-icon"></i>
                        Categories
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-categories" class="collapse {{ request()->is('categories*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('categories.index') }}"
                                    class="nav-link {{ request()->routeIs('categories.index') ? 'is-active' : '' }}"
                                >List Categories</a>
                            </li>
                            @can('categories.create')
                            <li>
                                <a
                                    href="{{ route('categories.create') }}"
                                    class="nav-link {{ request()->routeIs('categories.create') ? 'is-active' : '' }}"
                                >Add Category</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== PURCHASES ===== --}}
                @can('purchases.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('purchases*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-purchases"
                        aria-expanded="{{ request()->is('purchases*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-bag-check menu-icon"></i>
                        Purchases
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-purchases" class="collapse {{ request()->is('purchases*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('purchases.index') }}"
                                    class="nav-link {{ request()->routeIs('purchases.index') ? 'is-active' : '' }}"
                                >All purchases</a>
                            </li>
                            @can('purchases.create')
                            <li>
                                <a
                                    href="{{ route('purchases.create') }}"
                                    class="nav-link {{ request()->routeIs('purchases.create') ? 'is-active' : '' }}"
                                >Add purchase</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== SUPPLIERS ===== --}}
                @can('suppliers.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('suppliers*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-suppliers"
                        aria-expanded="{{ request()->is('suppliers*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-truck menu-icon"></i>
                        Suppliers
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-suppliers" class="collapse {{ request()->is('suppliers*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('suppliers.index') }}"
                                    class="nav-link {{ request()->routeIs('suppliers.index') ? 'is-active' : '' }}"
                                >All suppliers</a>
                            </li>
                            @can('suppliers.create')
                            <li>
                                <a
                                    href="{{ route('suppliers.create') }}"
                                    class="nav-link {{ request()->routeIs('suppliers.create') ? 'is-active' : '' }}"
                                >Add supplier</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== CUSTOMERS ===== --}}
                @can('customers.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('customers*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-customers"
                        aria-expanded="{{ request()->is('customers*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-people menu-icon"></i>
                        Customers
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-customers" class="collapse {{ request()->is('customers*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('customers.index') }}"
                                    class="nav-link {{ request()->routeIs('customers.index') ? 'is-active' : '' }}"
                                >All customers</a>
                            </li>
                            @can('customers.create')
                            <li>
                                <a
                                    href="{{ route('customers.create') }}"
                                    class="nav-link {{ request()->routeIs('customers.create') ? 'is-active' : '' }}"
                                >Add customer</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== SALES (also holds Sale Returns and Sales payments) ===== --}}
                @canany(['sales.view', 'sale-returns.view'])
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('sales*', 'sale-returns*', 'sale-payments*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-sales"
                        aria-expanded="{{ request()->is('sales*', 'sale-returns*', 'sale-payments*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-receipt menu-icon"></i>
                        Sales
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div
                        id="menu-sales"
                        class="collapse {{ request()->is('sales*', 'sale-returns*', 'sale-payments*') ? 'show' : '' }}"
                    >
                        <ul class="submenu">
                            @can('sales.view')
                            <li>
                                <a
                                    href="{{ route('sales.index') }}"
                                    class="nav-link {{ request()->routeIs('sales.index') ? 'is-active' : '' }}"
                                >All sales</a>
                            </li>
                            @endcan
                            @can('sales.create')
                            <li>
                                <a
                                    href="{{ route('sales.create') }}"
                                    class="nav-link {{ request()->routeIs('sales.create') ? 'is-active' : '' }}"
                                >Add sale</a>
                            </li>
                            @endcan
                            @can('sale-returns.view')
                            <li>
                                <a
                                    href="{{ route('sale-returns.index') }}"
                                    class="nav-link {{ request()->routeIs('sale-returns.*') ? 'is-active' : '' }}"
                                >Sale Returns</a>
                            </li>
                            @endcan
                            @can('sales.view')
                            <li>
                                <a
                                    href="{{ route('sale-payments.index') }}"
                                    class="nav-link {{ request()->routeIs('sale-payments.index', 'sales.payments') ? 'is-active' : '' }}"
                                >Sales payments</a>
                            </li>
                            @endcan
                        </ul>
                    </div>
                </li>
                @endcanany

                {{-- ===== REPORTS ===== --}}
                @can('reports.view')
                <li>
                    <button
                        type="button"
                        class="menu-toggle {{ request()->is('reports*') ? 'is-open' : '' }}"
                        data-bs-toggle="collapse"
                        data-bs-target="#menu-reports"
                        aria-expanded="{{ request()->is('reports*') ? 'true' : 'false' }}"
                    >
                        <i class="bi bi-bar-chart-line menu-icon"></i>
                        Reports
                        <i class="bi bi-chevron-down chevron"></i>
                    </button>

                    <div id="menu-reports" class="collapse {{ request()->is('reports*') ? 'show' : '' }}">
                        <ul class="submenu">
                            <li>
                                <a
                                    href="{{ route('reports.sales') }}"
                                    class="nav-link {{ request()->routeIs('reports.sales') ? 'is-active' : '' }}"
                                >Sales report</a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('reports.products') }}"
                                    class="nav-link {{ request()->routeIs('reports.products') ? 'is-active' : '' }}"
                                >Product report</a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('reports.customers') }}"
                                    class="nav-link {{ request()->routeIs('reports.customers*') ? 'is-active' : '' }}"
                                >Customer report</a>
                            </li>
                            <li>
                                <a
                                    href="{{ route('reports.staff') }}"
                                    class="nav-link {{ request()->routeIs('reports.staff*') ? 'is-active' : '' }}"
                                >Staff report</a>
                            </li>
                        </ul>
                    </div>
                </li>
                @endcan

                {{-- ===== USERS ===== --}}
               @can('users.view')
<li>
    <button
        type="button"
        class="menu-toggle {{ request()->is('users*', 'roles*') ? 'is-open' : '' }}"
        data-bs-toggle="collapse"
        data-bs-target="#menu-users"
        aria-expanded="{{ request()->is('users*', 'roles*') ? 'true' : 'false' }}"
    >
        <i class="bi bi-person-gear menu-icon"></i>
        Users
        <i class="bi bi-chevron-down chevron"></i>
    </button>

    <div id="menu-users" class="collapse {{ request()->is('users*', 'roles*') ? 'show' : '' }}">
        <ul class="submenu">
            <li>
                <a
                    href="{{ route('users.index') }}"
                    class="nav-link {{ request()->routeIs('users.index', 'users.edit') ? 'is-active' : '' }}"
                >All users</a>
            </li>
            @can('users.create')
            <li>
                <a
                    href="{{ route('users.create') }}"
                    class="nav-link {{ request()->routeIs('users.create') ? 'is-active' : '' }}"
                >Add user</a>
            </li>
            @endcan
            {{-- @can('roles.index')
            <li>
                <a
                    href="{{ route('roles.index') }}"
                    class="nav-link {{ request()->routeIs('roles.index') ? 'is-active' : '' }}"
                >List Roles</a>
            </li>
            @endcan
            @can('roles.create')
            <li>
                <a
                    href="{{ route('roles.create') }}"
                    class="nav-link {{ request()->routeIs('roles.create') ? 'is-active' : '' }}"
                >Add Role</a>
            </li>
            @endcan --}}
        </ul>
    </div>
</li>
@endcan
</ul>
</nav>

        <div class="sidebar-footer">&copy; {{ date('Y') }} {{ config('app.name', 'Store Manager') }}</div>
    </aside>

    {{-- ================= Main ================= --}}
    <div class="app-main">
        <header class="topbar d-flex align-items-center justify-content-between" style="height: 70px">
            <button
                class="btn btn-outline-secondary d-lg-none"
                type="button"
                data-bs-toggle="offcanvas"
                data-bs-target="#sidebar"
                aria-controls="sidebar"
                aria-label="Open menu"
            >
                <i class="bi bi-list"></i>
            </button>
            <div class="d-flex align-items-center ms-auto gap-3">
                <span class="small d-none d-sm-inline" style="color: var(--text-muted)">
                    <i class="bi bi-calendar3 me-1"></i> {{ now()->format('D, d M Y') }}
                </span>

                {{-- who is logged in: profile + logout --}}
                @auth
                <div class="dropdown">
                    <a
                        href="#"
                        class="d-flex align-items-center text-decoration-none dropdown-toggle"
                        style="color: var(--text)"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                    >
                        @if (auth()->user()->avatar)
                            <img
                                src="{{ auth()->user()->avatarUrl() }}"
                                class="rounded-circle me-2"
                                width="34"
                                height="34"
                                style="object-fit: cover"
                                alt=""
                            />
                        @else
                            <span
                                class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center me-2 fw-bold"
                                style="width: 34px; height: 34px"
                            >{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                        @endif
                        <span class="d-none d-sm-inline fw-semibold">{{ auth()->user()->name }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li>
                            <h6 class="dropdown-header">
                                {{ auth()->user()->email }}
                                <span class="badge {{ auth()->user()->isAdmin() ? 'bg-primary' : 'bg-secondary' }} ms-1">{{ ucfirst(auth()->user()->role) }}</span>
                            </h6>
                        </li>
                        <li>
                            <a class="dropdown-item" href="{{ route('profile.edit') }}">
                                <i class="fa-solid fa-user me-2"></i> My profile
                            </a>
                        </li>
                        <li><hr class="dropdown-divider" /></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
                @endauth
            </div>
        </header>

        <main class="main-content">
            {{-- Page header --}}
            @hasSection('page-title')
                <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                    <h1 class="page-title">@yield('page-title')</h1>
                    <div>@yield('page-actions')</div>
                </div>
            @endif

            {{-- Flash messages & validation errors --}}
            @foreach (['success' => 'success', 'error' => 'danger', 'warning' => 'warning', 'info' => 'info'] as $key => $type)
                @if (session($key))
                    <div class="alert alert-{{ $type }} alert-dismissible fade show" role="alert">
                        <i class="fa-solid fa-circle-check me-2"></i>{{ session($key) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            @endforeach

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>
                    <strong>Please fix the following:</strong>
                    <ul class="mt-1 mb-0">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- ================= Scripts ================= --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0/dist/js/select2.min.js"></script>
    <script>
        $(function () {
            // Turn every <select class="js-example-basic-single"> into a searchable dropdown
            $('.js-example-basic-single').select2({ theme: 'bootstrap-5', width: '100%' });

            // Highlight a menu button while its dropdown is open
            document.querySelectorAll('.menu-toggle').forEach(function (btn) {
                var dropdown = document.querySelector(btn.dataset.bsTarget);
                if (!dropdown) return;
                dropdown.addEventListener('show.bs.collapse', function () {
                    btn.classList.add('is-open');
                });
                dropdown.addEventListener('hide.bs.collapse', function () {
                    btn.classList.remove('is-open');
                });
            });

            // Send the CSRF token with every jQuery AJAX request
            $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') } });
        });
    </script>

    @stack('scripts')
</body>
</html>