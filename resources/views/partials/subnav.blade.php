<nav class="container subnav" aria-label="Your section">
    @if (auth()->user()->isCustomer())
        <a href="{{ route('customer.dashboard') }}" @if(request()->routeIs('customer.dashboard')) aria-current="page" @endif>Overview</a>
        <a href="{{ route('customer.parcels.index') }}" @if(request()->routeIs('customer.parcels.*') || request()->routeIs('customer.payments.*') || request()->routeIs('customer.receipts.*')) aria-current="page" @endif>My parcels</a>
        <a href="{{ route('customer.prealerts.index') }}" @if(request()->routeIs('customer.prealerts.*')) aria-current="page" @endif>Pre-alerts</a>
        <a href="{{ route('customer.consolidations.index') }}" @if(request()->routeIs('customer.consolidations.*')) aria-current="page" @endif>Combine parcels</a>
        <a href="{{ route('customer.payments.index') }}" @if(request()->routeIs('customer.payments.index')) aria-current="page" @endif>Payments</a>
        <a href="{{ route('customer.alerts.index') }}" @if(request()->routeIs('customer.alerts.*')) aria-current="page" @endif>Alerts</a>
        <a href="{{ route('customer.profile.edit') }}" @if(request()->routeIs('customer.profile.*')) aria-current="page" @endif>Profile</a>
        <a href="{{ route('support.show') }}" @if(request()->routeIs('support.*')) aria-current="page" @endif>Support</a>
    @elseif (auth()->user()->isStaff())
        <a href="{{ route('staff.dashboard') }}" @if(request()->routeIs('staff.dashboard')) aria-current="page" @endif>Staff desk</a>
        <a href="{{ route('staff.receive.create') }}" @if(request()->routeIs('staff.receive.*')) aria-current="page" @endif>Receive a parcel</a>
        <a href="{{ route('staff.consolidations.index') }}" @if(request()->routeIs('staff.consolidations.*')) aria-current="page" @endif>Consolidations</a>
        <a href="{{ route('staff.messages.index') }}" @if(request()->routeIs('staff.messages.*')) aria-current="page" @endif>Messages</a>
    @elseif (auth()->user()->isAdmin())
        <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Overview</a>
        <a href="{{ route('admin.staff.index') }}" @if(request()->routeIs('admin.staff.*')) aria-current="page" @endif>Staff</a>
        <a href="{{ route('admin.routes.index') }}" @if(request()->routeIs('admin.routes.*') || request()->routeIs('admin.schedules.*')) aria-current="page" @endif>Routes &amp; sailings</a>
        <a href="{{ route('admin.rates.index') }}" @if(request()->routeIs('admin.rates.*')) aria-current="page" @endif>Rates</a>
        <a href="{{ route('admin.reports.index') }}" @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif>Reports</a>
    @endif
</nav>
