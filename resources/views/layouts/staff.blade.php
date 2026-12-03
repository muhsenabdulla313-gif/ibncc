<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <title>@yield('title', 'Parish Approval Portal — IBNCC')</title>
    <link rel="icon" href="{{ asset('asset/img/kaiadmin/favicon.ico') }}" type="image/x-icon">
    <link rel="stylesheet" href="{{ asset('asset/css/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('asset/css/plugins.min.css') }}">
    <link rel="stylesheet" href="{{ asset('asset/css/kaiadmin.min.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    @stack('styles')
</head>
<body>
<div class="wrapper">
    <div class="sidebar" data-background-color="dark">
        <div class="sidebar-logo">
            <div class="logo-header" data-background-color="dark">
                <a href="{{ route('staff.dashboard') }}" class="logo text-white fw-bold text-decoration-none">
                    <i class="fas fa-user-shield text-warning me-2"></i> IBNCC Staff
                </a>
                <div class="nav-toggle">
                    <button class="btn btn-toggle toggle-sidebar"><i class="gg-menu-right"></i></button>
                    <button class="btn btn-toggle sidenav-toggler"><i class="gg-menu-left"></i></button>
                </div>
                <button class="topbar-toggler more"><i class="gg-more-vertical-alt"></i></button>
            </div>
        </div>
        <div class="sidebar-wrapper scrollbar scrollbar-inner">
            <div class="sidebar-content">
                @php
                    $staffUser = auth()->user();
                    $staffParishIds = $staffUser ? $staffUser->assignedParishes()->pluck('parishes.id')->all() : [];
                    $staffPendingCount = !empty($staffParishIds)
                        ? \App\Models\User::where('approval_status', 'pending')
                            ->whereIn('parish_id', $staffParishIds)
                            ->whereHas('role', fn ($r) => $r->where('name', 'member'))
                            ->count()
                        : 0;
                @endphp
                <ul class="nav nav-secondary">
                    <li class="nav-item {{ request()->routeIs('staff.dashboard') ? 'active' : '' }}">
                        <a href="{{ route('staff.dashboard') }}">
                            <i class="fas fa-home"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>

                    <li class="nav-section">
                        <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
                        <h4 class="text-section">Member Verification</h4>
                    </li>

                    <li class="nav-item {{ request()->routeIs('staff.applications*') && request('status', 'pending') === 'pending' ? 'active' : '' }}">
                        <a href="{{ route('staff.applications', ['status' => 'pending']) }}">
                            <i class="fas fa-user-clock"></i>
                            <p>Pending Applications</p>
                            @if($staffPendingCount > 0)
                                <span class="badge badge-warning">{{ $staffPendingCount }}</span>
                            @endif
                        </a>
                    </li>

                    <li class="nav-item {{ request()->routeIs('staff.applications') && request('status') === 'approved' ? 'active' : '' }}">
                        <a href="{{ route('staff.applications', ['status' => 'approved']) }}">
                            <i class="fas fa-user-check"></i>
                            <p>Approved Applications</p>
                        </a>
                    </li>

                    <li class="nav-item {{ request()->routeIs('staff.applications') && request('status') === 'rejected' ? 'active' : '' }}">
                        <a href="{{ route('staff.applications', ['status' => 'rejected']) }}">
                            <i class="fas fa-user-times"></i>
                            <p>Rejected Applications</p>
                        </a>
                    </li>

                    <li class="nav-section">
                        <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
                        <h4 class="text-section">My Workspace</h4>
                    </li>

                    <li class="nav-item {{ request()->routeIs('staff.parishes') ? 'active' : '' }}">
                        <a href="{{ route('staff.parishes') }}">
                            <i class="fas fa-church"></i>
                            <p>My Assigned Parishes</p>
                        </a>
                    </li>

                    <li class="nav-item {{ request()->routeIs('staff.profile') ? 'active' : '' }}">
                        <a href="{{ route('staff.profile') }}">
                            <i class="fas fa-user-cog"></i>
                            <p>My Profile</p>
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <div class="main-panel">
        <div class="main-header">
            <div class="main-header-logo">
                <div class="logo-header" data-background-color="dark">
                    <a href="{{ route('staff.dashboard') }}" class="logo text-white fw-bold text-decoration-none">IBNCC Staff</a>
                    <div class="nav-toggle">
                        <button class="btn btn-toggle toggle-sidebar"><i class="gg-menu-right"></i></button>
                        <button class="btn btn-toggle sidenav-toggler"><i class="gg-menu-left"></i></button>
                    </div>
                    <button class="topbar-toggler more"><i class="gg-more-vertical-alt"></i></button>
                </div>
            </div>
            <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
                <div class="container-fluid">
                    <div class="d-flex align-items-center">
                        <span class="fw-semibold text-muted small"><i class="fas fa-shield-halved text-primary me-1"></i> Parish Approval Staff Portal</span>
                    </div>
                    <ul class="navbar-nav topbar-nav ms-md-auto align-items-center gap-2">
                        <li class="nav-item">
                            <span class="small fw-semibold text-dark">{{ auth()->user()?->name }}</span>
                        </li>
                        <li class="nav-item">
                            <form method="POST" action="{{ route('staff.logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-danger btn-round">
                                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </nav>
        </div>

        <div class="container">
            @yield('body')
        </div>
    </div>
</div>

<script src="{{ asset('asset/js/core/jquery-3.7.1.min.js') }}"></script>
<script src="{{ asset('asset/js/core/popper.min.js') }}"></script>
<script src="{{ asset('asset/js/core/bootstrap.min.js') }}"></script>
<script src="{{ asset('asset/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js') }}"></script>
<script src="{{ asset('asset/js/kaiadmin.min.js') }}"></script>
@include('partials.notifications')
@stack('scripts')
</body>
</html>
