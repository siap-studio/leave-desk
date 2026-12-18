@php($u = auth()->user())
<div class="nav-section" style="margin-top:0">Me</div>
<a class="side-link @if(request()->routeIs('dashboard')) active @endif" href="{{ route('dashboard') }}"><i class="bi bi-grid-1x2"></i>Overview</a>
<a class="side-link @if(request()->routeIs('leave.create')) active @endif" href="{{ route('leave.create') }}"><i class="bi bi-plus-square"></i>Apply for leave</a>
<a class="side-link @if(request()->routeIs('leave.index')) active @endif" href="{{ route('leave.index') }}"><i class="bi bi-clock-history"></i>My requests</a>
<div class="nav-section">Team</div>
<a class="side-link @if(request()->routeIs('team.calendar')) active @endif" href="{{ route('team.calendar') }}"><i class="bi bi-calendar3"></i>Who's away</a>
@if ($u->isManager() || $u->isHr())
    @php($pendingCount = $u->pendingApprovalsCount())
    <a class="side-link @if(request()->routeIs('approvals.*')) active @endif" href="{{ route('approvals.index') }}"><i class="bi bi-inbox"></i>Approvals
        @if ($pendingCount)<span class="side-count">{{ $pendingCount }}</span>@endif</a>
    <a class="side-link @if(request()->routeIs('team.balances')) active @endif" href="{{ route('team.balances') }}"><i class="bi bi-bar-chart-line"></i>Balances</a>
@endif
