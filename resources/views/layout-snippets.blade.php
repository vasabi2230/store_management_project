{{-- =========================================================================
     resources/views/layouts/app.blade.php
     Three small changes. Copy the pieces you need.
     ========================================================================= --}}


{{-- 1) TOP BAR: who is logged in + Profile + Logout (put it next to the date, top right) --}}
<div class="dropdown">
    <a href="#" class="d-flex align-items-center text-decoration-none text-dark dropdown-toggle" data-bs-toggle="dropdown">
        @if(auth()->user()->avatar)
            <img src="{{ auth()->user()->avatarUrl() }}" class="rounded-circle me-2" width="32" height="32" style="object-fit: cover;" alt="">
        @else
            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center me-2 fw-bold"
                  style="width: 32px; height: 32px;">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
        @endif
        {{ auth()->user()->name }}
    </a>
    <ul class="dropdown-menu dropdown-menu-end">
        <li><a class="dropdown-item" href="{{ route('profile.edit') }}"><i class="fa-solid fa-user me-2"></i> My profile</a></li>
        <li><hr class="dropdown-divider"></li>
        <li>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="dropdown-item text-danger"><i class="fa-solid fa-right-from-bracket me-2"></i> Logout</button>
            </form>
        </li>
    </ul>
</div>


{{-- 2) SIDEBAR: wrap every menu in @can so people only see what they may open.
        Use the same words as config/permissions.php: module.view --}}
@can('sales.view')
    {{-- ... your whole "Sales" menu ... --}}
@endcan

@can('products.view')
    {{-- ... your whole "Products" menu ... --}}
@endcan

{{-- (same for branches, warehouses, units, purchases, suppliers, customers, reports ...) --}}


{{-- 3) NEW MENU ITEMS --}}

{{-- inside your Sales menu (next to "Add sale"), copied from the style of the other links: --}}
@can('sale-returns.view')
    <li>
        <a href="{{ route('sale-returns.index') }}"
           class="nav-link {{ request()->routeIs('sale-returns.*') ? 'is-active' : '' }}">Sale Returns</a>
    </li>
@endcan

{{-- inside your Reports menu: --}}
@can('reports.view')
    <li>
        <a href="{{ route('reports.staff') }}"
           class="nav-link {{ request()->routeIs('reports.staff*') ? 'is-active' : '' }}">Staff report</a>
    </li>
@endcan

{{-- a new menu "Users" (copy the markup of one of your other menus and use these two lines for the link): --}}
@can('users.view')
    <li>
        <a href="{{ route('users.index') }}"
           class="nav-link {{ request()->routeIs('users.*') ? 'is-active' : '' }}">Users</a>
    </li>
@endcan