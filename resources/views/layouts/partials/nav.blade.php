@php($u = auth()->user())
<nav class="nav flex-column flex-grow-1">
    <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
        <i class="bi bi-speedometer2"></i> Dashboard
    </a>
    @if($u->hasPermission('bookings.view'))
    <a class="nav-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}" href="{{ route('bookings.index') }}">
        <i class="bi bi-calendar2-check"></i> Bookings
    </a>
    @endif
    @if($u->hasPermission('rooms.view'))
    <a class="nav-link {{ request()->routeIs('rooms.*') ? 'active' : '' }}" href="{{ route('rooms.index') }}">
        <i class="bi bi-door-open"></i> Rooms
    </a>
    @endif
    @if($u->hasPermission('customers.view'))
    <a class="nav-link {{ request()->routeIs('customers.*') ? 'active' : '' }}" href="{{ route('customers.index') }}">
        <i class="bi bi-people"></i> Customers
    </a>
    @endif
    @if($u->hasPermission('payments.view'))
    <a class="nav-link {{ request()->routeIs('payments.*') ? 'active' : '' }}" href="{{ route('payments.index') }}">
        <i class="bi bi-credit-card"></i> Payments
    </a>
    @endif
    @if($u->hasPermission('payments.refund') && ($u->hasRole('accountant') || $u->hasRole('admin')))
    <a class="nav-link {{ request()->routeIs('cancellation-refunds.*') ? 'active' : '' }}" href="{{ route('cancellation-refunds.index') }}">
        <i class="bi bi-arrow-counterclockwise"></i> Cancellation Refunds
    </a>
    @endif
    @if($u->hasPermission('reports.view'))
    <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
        <i class="bi bi-bar-chart-line"></i> Reports
    </a>
    @endif
    @if($u->hasPermission('reports.gst'))
    <a class="nav-link {{ request()->routeIs('gst-reports.*') ? 'active' : '' }}" href="{{ route('gst-reports.index') }}">
        <i class="bi bi-receipt-cutoff"></i> GST Reports
    </a>
    @endif
    @if($u->hasPermission('master_data.manage'))
    <a class="nav-link {{ request()->routeIs('master-data.*') ? 'active' : '' }}" href="{{ route('master-data.index') }}">
        <i class="bi bi-database"></i> Master Data
    </a>
    @endif
    @if($u->hasPermission('taxes.manage'))
    <a class="nav-link {{ request()->routeIs('taxes.*') ? 'active' : '' }}" href="{{ route('taxes.index') }}">
        <i class="bi bi-percent"></i> Tax Management
    </a>
    @endif
    @if($u->hasPermission('users.manage'))
    <a class="nav-link {{ request()->routeIs('users.*') ? 'active' : '' }}" href="{{ route('users.index') }}">
        <i class="bi bi-shield-lock"></i> User Management
    </a>
    @endif
    @if($u->hasPermission('settings.manage'))
    <a class="nav-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
        <i class="bi bi-gear"></i> Settings
    </a>
    @endif
</nav>
