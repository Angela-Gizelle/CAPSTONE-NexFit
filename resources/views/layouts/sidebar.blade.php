<aside class="nf-sidebar d-flex flex-column">

    {{-- Logo --}}
    <div class="nf-sidebar-logo">
        <div class="nf-logo-icon">
            <i class="bi bi-lightning-charge-fill"></i>
        </div>
        <div class="nf-logo-text">
            <span class="nf-logo-brand">NEXFIT</span>
            <span class="nf-logo-sub">Fit Urban — Staff Portal</span>
        </div>
    </div>

    {{-- Nav --}}
    <nav class="nf-nav flex-grow-1">

        <div class="nf-nav-label">NAVIGATION</div>

        <a href="{{ route('dashboard') }}"
           class="nf-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-house"></i>
            <span>Home</span>
        </a>

        <a href="{{ route('dashboard') }}"
           class="nf-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-grid-1x2"></i>
            <span>Dashboard</span>
        </a>

        <a href="#"
           class="nf-nav-item">
            <i class="bi bi-robot"></i>
            <span>AI Training Plan</span>
        </a>

        <div class="nf-nav-label mt-3">MANAGE</div>

        <a href="{{ route('sessions.index') }}"
           class="nf-nav-item {{ request()->routeIs('sessions.*') ? 'active' : '' }}">
            <i class="bi bi-calendar3"></i>
            <span>Bookings</span>
        </a>

        <a href="{{ route('sessions.inventory') }}"
           class="nf-nav-item {{ request()->routeIs('sessions.inventory') ? 'active' : '' }}">
            <i class="bi bi-credit-card"></i>
            <span>Session Credits</span>
        </a>

        <a href="{{ route('package-sales.index') }}"
           class="nf-nav-item {{ request()->routeIs('package-sales.*') ? 'active' : '' }}">
            <i class="bi bi-bag-check"></i>
            <span>Package Sales</span>
        </a>

        <a href="#"
           class="nf-nav-item">
            <i class="bi bi-people"></i>
            <span>Members</span>
        </a>

        <a href="#"
           class="nf-nav-item">
            <i class="bi bi-person-badge"></i>
            <span>Trainers</span>
        </a>

    </nav>

    {{-- Current User --}}
    <div class="nf-sidebar-user">
        <div class="nf-user-avatar">
            {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 2)) }}
        </div>
        <div class="nf-user-info">
            <span class="nf-user-name">{{ Auth::user()->name ?? 'Staff' }}</span>
            <span class="nf-user-role">{{ ucfirst(Auth::user()->role ?? 'staff') }}</span>
        </div>
    </div>

</aside>
