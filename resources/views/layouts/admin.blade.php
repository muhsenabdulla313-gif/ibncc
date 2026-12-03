<!DOCTYPE html>
<html lang="en">

<head>
    @yield('head')
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Admin</title>
    <meta content="width=device-width, initial-scale=1.0, shrink-to-fit=no" name="viewport" />
    <link rel="icon" href="{{ asset('asset/img/kaiadmin/favicon.ico') }}" type="image/x-icon" />

    <script src="{{ asset('asset/js/plugin/webfont/webfont.min.js') }}"></script>
    <script>
        WebFont.load({
            google: { families: ["Public Sans:300,400,500,600,700"] },
            custom: {
                families: ["Font Awesome 5 Solid", "Font Awesome 5 Regular", "Font Awesome 5 Brands", "simple-line-icons"],
                urls: ["{{ asset('asset/css/fonts.min.css') }}"],
            },
            active: function () { sessionStorage.fonts = true; },
        });
    </script>

    <link rel="stylesheet" href="{{ asset('asset/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('asset/css/plugins.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('asset/css/kaiadmin.min.css') }}" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    <style>
        .admin-pagination {
            gap: 4px;
        }
        .admin-pagination .page-item .page-link {
            min-width: 32px;
            height: 32px;
            padding: 0 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            border: 1px solid #dee2e6;
            color: #495057;
            background-color: #fff;
            font-size: 0.85rem;
            font-weight: 500;
            line-height: 1;
            transition: background-color .15s ease, border-color .15s ease, color .15s ease;
        }
        .admin-pagination .page-item .page-link i {
            font-size: 0.75rem;
        }
        .admin-pagination .page-item:not(.active):not(.disabled) .page-link:hover {
            background-color: #f1f5f9;
            border-color: #cbd5e1;
            color: #1572e8;
        }
        .admin-pagination .page-item.active .page-link {
            background-color: #1572e8;
            border-color: #1572e8;
            color: #fff;
            z-index: 1;
        }
        .admin-pagination .page-item.disabled .page-link {
            background-color: #f8f9fa;
            border-color: #e9ecef;
            color: #adb5bd;
            pointer-events: none;
        }
        /* Admin Searchable Select (Select2 Bootstrap 5 alignment) */
        .select2-container {
            width: 100% !important;
        }
        .select2-container--default .select2-selection--single {
            height: calc(2.25rem + 2px);
            padding: 0.375rem 0.75rem;
            border: 1px solid #ebedf2;
            border-radius: 0.375rem;
            background-color: #fff;
            display: flex;
            align-items: center;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            color: #212529;
            padding-left: 0;
            padding-right: 1.5rem;
            line-height: 1.5;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 100%;
            right: 8px;
        }
        .select2-container--default.select2-container--focus .select2-selection--single,
        .select2-container--default.select2-container--open .select2-selection--single {
            border-color: #3e93ff;
            outline: 0;
        }
        .select2-container--open {
            z-index: 1065;
        }
        .select2-dropdown {
            border-color: #dee2e6;
            border-radius: 0.375rem;
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.12);
        }
        .select2-search--dropdown .select2-search__field {
            border: 1px solid #ced4da;
            border-radius: 0.375rem;
            padding: 0.35rem 0.6rem;
            font-size: 0.875rem;
        }
        .select2-sm + .select2-container--default .select2-selection--single,
        .form-select-sm + .select2-container--default .select2-selection--single {
            height: calc(1.8125rem + 2px);
            padding: 0.25rem 0.5rem;
            font-size: 0.875rem;
        }
    </style>
    @stack('styles')
</head>

<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <div class="sidebar" data-background-color="dark">
            <div class="sidebar-logo">
                <!-- Logo Header -->
                <div class="logo-header" data-background-color="dark">
                    <a href="{{ route('admin.dashboard') }}" class="logo">
                        <img src="{{ asset('asset/img/kaiadmin/logo_light.svg') }}" alt="navbar brand" class="navbar-brand"
                            height="20" />
                    </a>
                    <div class="nav-toggle">
                        <button class="btn btn-toggle toggle-sidebar">
                            <i class="gg-menu-right"></i>
                        </button>
                        <button class="btn btn-toggle sidenav-toggler">
                            <i class="gg-menu-left"></i>
                        </button>
                    </div>
                    <button class="topbar-toggler more">
                        <i class="gg-more-vertical-alt"></i>
                    </button>
                </div>
                <!-- End Logo Header -->
            </div>
            <div class="sidebar-wrapper scrollbar scrollbar-inner">
                <div class="sidebar-content">
                    <ul class="nav nav-secondary">
                        <li class="nav-item {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                            <a href="{{ route('admin.dashboard') }}">
                                <i class="fas fa-home"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        {{-- Trading & Commerce Section --}}
                        <li class="nav-section">
                            <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
                            <h4 class="text-section">Trading &amp; Commerce</h4>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.products.index') }}">
                                <i class="fas fa-box-open"></i>
                                <p>Products</p>
                                @php $pendingProds = \App\Models\Product::where('status', 'pending')->count(); @endphp
                                @if($pendingProds > 0)
                                    <span class="badge badge-warning">{{ $pendingProds }}</span>
                                @endif
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.orders.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.orders.index') }}">
                                <i class="fas fa-shopping-cart"></i>
                                <p>Orders</p>
                                @php
                                    $pendingCount = \App\Models\Order::where('status', 'placed')->count();
                                @endphp
                                @if($pendingCount > 0)
                                    <span class="badge badge-success">{{ $pendingCount }}</span>
                                @endif
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.catalog.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.catalog.index') }}">
                                <i class="fas fa-sitemap"></i>
                                <p>Catalog &amp; Categories</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.reviews.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.reviews.index') }}">
                                <i class="fa-solid fa-star-half-stroke"></i>
                                <p>Product Reviews</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.brands.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.brands.index') }}">
                                <i class="fas fa-trademark"></i>
                                <p>Brands</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.brand-requests.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.brand-requests.index') }}">
                                <i class="fas fa-inbox"></i>
                                <p>Brand Requests
                                @php $pendingBrReqs = \App\Models\BrandRequest::where('status','pending')->count(); @endphp
                                @if($pendingBrReqs > 0)
                                    <span class="badge badge-warning ml-1">{{ $pendingBrReqs }}</span>
                                @endif
                                </p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.banners.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.banners.index') }}">
                                <i class="fas fa-images"></i>
                                <p>Hero Banners</p>
                            </a>
                        </li>

                        {{-- Member Verification Management --}}
                        <li class="nav-section">
                            <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
                            <h4 class="text-section">Member Verification</h4>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.verification.dashboard') ? 'active' : '' }}">
                            <a href="{{ route('admin.verification.dashboard') }}">
                                <i class="fas fa-user-shield"></i>
                                <p>Verification Dashboard</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.verification.applications*') && request('status', 'pending') === 'pending' ? 'active' : '' }}">
                            <a href="{{ route('admin.verification.applications', ['status' => 'pending']) }}">
                                <i class="fas fa-user-clock"></i>
                                <p>Pending Applications</p>
                                @php
                                    $pendingMembersCount = \Illuminate\Support\Facades\Schema::hasColumn('users', 'approval_status')
                                        ? \App\Models\User::where('approval_status', 'pending')->whereHas('role', fn ($r) => $r->where('name', 'member'))->count()
                                        : 0;
                                @endphp
                                @if($pendingMembersCount > 0)
                                    <span class="badge badge-warning">{{ $pendingMembersCount }}</span>
                                @endif
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.verification.applications') && request('status') === 'approved' ? 'active' : '' }}">
                            <a href="{{ route('admin.verification.applications', ['status' => 'approved']) }}">
                                <i class="fas fa-user-check"></i>
                                <p>Approved Members</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.verification.applications') && request('status') === 'rejected' ? 'active' : '' }}">
                            <a href="{{ route('admin.verification.applications', ['status' => 'rejected']) }}">
                                <i class="fas fa-user-times"></i>
                                <p>Rejected Applications</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.verification.staff.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.verification.staff.index') }}">
                                <i class="fas fa-user-tie"></i>
                                <p>Approval Staff</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.verification.parishes.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.verification.parishes.index') }}">
                                <i class="fas fa-church"></i>
                                <p>Parish Assignments</p>
                            </a>
                        </li>

                        {{-- General / Administration --}}
                        <li class="nav-section">
                            <span class="sidebar-mini-icon"><i class="fa fa-ellipsis-h"></i></span>
                            <h4 class="text-section">Administration</h4>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.header-notice.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.header-notice.index') }}">
                                <i class="fas fa-bullhorn"></i>
                                <p>Header Notice</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.users.index') }}">
                                <i class="fas fa-users"></i>
                                <p>Users</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.church.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.church.index') }}">
                                <i class="fas fa-church"></i>
                                <p>Church Directory</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.events.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.events.index') }}">
                                <i class="fas fa-calendar-alt"></i>
                                <p>Events</p>
                            </a>
                        </li>

                        <li class="nav-item {{ request()->routeIs('admin.admin-messages.*') ? 'active' : '' }}">
                            <a href="{{ route('admin.admin-messages.index') }}">
                                <i class="fas fa-envelope"></i>
                                <p>Admin Messages</p>
                            </a>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <!-- End Sidebar -->

        <div class="main-panel">
            <div class="main-header">
                <div class="main-header-logo">
                    <!-- Logo Header -->
                    <div class="logo-header" data-background-color="dark">
                        <a href="{{ route('admin.dashboard') }}" class="logo">
                            <img src="{{ asset('asset/img/kaiadmin/logo_light.svg') }}" alt="navbar brand" class="navbar-brand"
                                height="20" />
                        </a>
                        <div class="nav-toggle">
                            <button class="btn btn-toggle toggle-sidebar">
                                <i class="gg-menu-right"></i>
                            </button>
                            <button class="btn btn-toggle sidenav-toggler">
                                <i class="gg-menu-left"></i>
                            </button>
                        </div>
                        <button class="topbar-toggler more">
                            <i class="gg-more-vertical-alt"></i>
                        </button>
                    </div>
                    <!-- End Logo Header -->
                </div>
                <!-- Navbar Header -->
                <nav class="navbar navbar-header navbar-header-transparent navbar-expand-lg border-bottom">
                    <div class="container-fluid">
                        <nav
                            class="navbar navbar-header-left navbar-expand-lg navbar-form nav-search p-0 d-none d-lg-flex">
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <button type="submit" class="btn btn-search pe-1">
                                        <i class="fa fa-search search-icon"></i>
                                    </button>
                                </div>
                                <input type="text" placeholder="Search ..." class="form-control" />
                            </div>
                        </nav>

                        <ul class="navbar-nav topbar-nav ms-md-auto align-items-center">
                            <li class="nav-item topbar-icon dropdown hidden-caret d-flex d-lg-none">
                                <a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="#" role="button"
                                    aria-expanded="false" aria-haspopup="true">
                                    <i class="fa fa-search"></i>
                                </a>
                                <ul class="dropdown-menu dropdown-search animated fadeIn">
                                    <form class="navbar-left navbar-form nav-search">
                                        <div class="input-group">
                                            <input type="text" placeholder="Search ..." class="form-control" />
                                        </div>
                                    </form>
                                </ul>
                            </li>
                            <li class="nav-item topbar-icon dropdown hidden-caret">
                                <a class="nav-link dropdown-toggle" href="#" id="messageDropdown" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-envelope"></i>
                                </a>
                                <ul class="dropdown-menu messages-notif-box animated fadeIn"
                                    aria-labelledby="messageDropdown">
                                    <li>
                                        <div class="dropdown-title d-flex justify-content-between align-items-center">
                                            Messages
                                            <a href="#" class="small">Mark all as read</a>
                                        </div>
                                    </li>
                                    <li>
                                        <div class="message-notif-scroll scrollbar-outer">
                                            <div class="notif-center">
                                                <a href="#">
                                                    <div class="notif-img">
                                                        <img src="asset/img/jm_denis.jpg" alt="Img Profile" />
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="subject">Jimmy Denis</span>
                                                        <span class="block"> How are you ? </span>
                                                        <span class="time">5 minutes ago</span>
                                                    </div>
                                                </a>
                                                <a href="#">
                                                    <div class="notif-img">
                                                        <img src="asset/img/chadengle.jpg" alt="Img Profile" />
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="subject">Chad</span>
                                                        <span class="block"> Ok, Thanks ! </span>
                                                        <span class="time">12 minutes ago</span>
                                                    </div>
                                                </a>
                                                <a href="#">
                                                    <div class="notif-img">
                                                        <img src="asset/img/mlane.jpg" alt="Img Profile" />
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="subject">Jhon Doe</span>
                                                        <span class="block">
                                                            Ready for the meeting today...
                                                        </span>
                                                        <span class="time">12 minutes ago</span>
                                                    </div>
                                                </a>
                                                <a href="#">
                                                    <div class="notif-img">
                                                        <img src="asset/img/talha.jpg" alt="Img Profile" />
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="subject">Talha</span>
                                                        <span class="block"> Hi, Apa Kabar ? </span>
                                                        <span class="time">17 minutes ago</span>
                                                    </div>
                                                </a>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <a class="see-all" href="javascript:void(0);">See all messages<i
                                                class="fa fa-angle-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-item topbar-icon dropdown hidden-caret">
                                <a class="nav-link dropdown-toggle" href="#" id="notifDropdown" role="button"
                                    data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                    <i class="fa fa-bell"></i>
                                    <span class="notification">4</span>
                                </a>
                                <ul class="dropdown-menu notif-box animated fadeIn" aria-labelledby="notifDropdown">
                                    <li>
                                        <div class="dropdown-title">
                                            You have 4 new notification
                                        </div>
                                    </li>
                                    <li>
                                        <div class="notif-scroll scrollbar-outer">
                                            <div class="notif-center">
                                                <a href="#">
                                                    <div class="notif-icon notif-primary">
                                                        <i class="fa fa-user-plus"></i>
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="block"> New user registered </span>
                                                        <span class="time">5 minutes ago</span>
                                                    </div>
                                                </a>
                                                <a href="#">
                                                    <div class="notif-icon notif-success">
                                                        <i class="fa fa-comment"></i>
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="block">
                                                            Rahmad commented on Admin
                                                        </span>
                                                        <span class="time">12 minutes ago</span>
                                                    </div>
                                                </a>
                                                <a href="#">
                                                    <div class="notif-img">
                                                        <img src="asset/img/profile2.jpg" alt="Img Profile" />
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="block">
                                                            Reza send messages to you
                                                        </span>
                                                        <span class="time">12 minutes ago</span>
                                                    </div>
                                                </a>
                                                <a href="#">
                                                    <div class="notif-icon notif-danger">
                                                        <i class="fa fa-heart"></i>
                                                    </div>
                                                    <div class="notif-content">
                                                        <span class="block"> Farrah liked Admin </span>
                                                        <span class="time">17 minutes ago</span>
                                                    </div>
                                                </a>
                                            </div>
                                        </div>
                                    </li>
                                    <li>
                                        <a class="see-all" href="javascript:void(0);">See all notifications<i
                                                class="fa fa-angle-right"></i>
                                        </a>
                                    </li>
                                </ul>
                            </li>
                            <li class="nav-item topbar-icon dropdown hidden-caret">
                                <a class="nav-link" data-bs-toggle="dropdown" href="#" aria-expanded="false">
                                    <i class="fas fa-layer-group"></i>
                                </a>
                                <div class="dropdown-menu quick-actions animated fadeIn">
                                    <div class="quick-actions-header">
                                        <span class="title mb-1">Quick Actions</span>
                                        <span class="subtitle op-7">Shortcuts</span>
                                    </div>
                                    <div class="quick-actions-scroll scrollbar-outer">
                                        <div class="quick-actions-items">
                                            <div class="row m-0">
                                                <a class="col-6 col-md-4 p-0" href="#">
                                                    <div class="quick-actions-item">
                                                        <div class="avatar-item bg-danger rounded-circle">
                                                            <i class="far fa-calendar-alt"></i>
                                                        </div>
                                                        <span class="text">Calendar</span>
                                                    </div>
                                                </a>
                                                <a class="col-6 col-md-4 p-0" href="#">
                                                    <div class="quick-actions-item">
                                                        <div class="avatar-item bg-warning rounded-circle">
                                                            <i class="fas fa-map"></i>
                                                        </div>
                                                        <span class="text">Maps</span>
                                                    </div>
                                                </a>
                                                <a class="col-6 col-md-4 p-0" href="#">
                                                    <div class="quick-actions-item">
                                                        <div class="avatar-item bg-info rounded-circle">
                                                            <i class="fas fa-file-excel"></i>
                                                        </div>
                                                        <span class="text">Reports</span>
                                                    </div>
                                                </a>
                                                <a class="col-6 col-md-4 p-0" href="#">
                                                    <div class="quick-actions-item">
                                                        <div class="avatar-item bg-success rounded-circle">
                                                            <i class="fas fa-envelope"></i>
                                                        </div>
                                                        <span class="text">Emails</span>
                                                    </div>
                                                </a>
                                                <a class="col-6 col-md-4 p-0" href="#">
                                                    <div class="quick-actions-item">
                                                        <div class="avatar-item bg-primary rounded-circle">
                                                            <i class="fas fa-file-invoice-dollar"></i>
                                                        </div>
                                                        <span class="text">Invoice</span>
                                                    </div>
                                                </a>
                                                <a class="col-6 col-md-4 p-0" href="#">
                                                    <div class="quick-actions-item">
                                                        <div class="avatar-item bg-secondary rounded-circle">
                                                            <i class="fas fa-credit-card"></i>
                                                        </div>
                                                        <span class="text">Payments</span>
                                                    </div>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </li>

                            <li class="nav-item topbar-user dropdown hidden-caret">
                                <a class="dropdown-toggle profile-pic" data-bs-toggle="dropdown" href="#"
                                    aria-expanded="false">
                                    <div class="avatar-sm">
                                        <img src="{{ asset('asset/img/profile.jpg') }}" alt="..." class="avatar-img rounded-circle" />
                                    </div>
                                    <span class="profile-username">
                                        <span class="op-7">Hi,</span>
                                        <span class="fw-bold">{{ auth('admin')->user()?->name ?? 'Admin' }}</span>
                                    </span>
                                </a>
                                <ul class="dropdown-menu dropdown-user animated fadeIn">
                                    <div class="dropdown-user-scroll scrollbar-outer">
                                        <li>
                                            <div class="dropdown-divider"></div>
                                            <form method="POST" action="{{ route('admin.logout') }}">
                                                @csrf
                                                <button type="submit"
                                                    class="dropdown-item border-0 bg-transparent w-100 text-start text-danger">
                                                    <i class="fas fa-sign-out-alt me-1"></i> Logout
                                                </button>
                                            </form>
                                        </li>
                                    </div>
                                </ul>
                            </li>
                            <li class="nav-item ms-2">
                                <form method="POST" action="{{ route('admin.logout') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger btn-round" title="Logout Admin">
                                        <i class="fas fa-sign-out-alt me-1"></i> Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                </nav>
                <!-- End Navbar -->
            </div>

            <div class="container">
                @yield('body')
            </div>

            <footer class="footer">
                <div class="container-fluid d-flex justify-content-between">
                    <nav class="pull-left">
                        <ul class="nav">
                            <li class="nav-item">
                                <a class="nav-link" href="http://www.themekita.com">

                                </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#"> </a>
                            </li>
                            <li class="nav-item">
                                <a class="nav-link" href="#"> </a>
                            </li>
                        </ul>
                    </nav>
                    <div class="copyright">

                        Astraz Software Solutions
                        <a href="http://www.themekita.com"></a>
                    </div>

                </div>
            </footer>
        </div>

        <!-- Custom template | don't include it in your project! -->
        <div class="custom-template">
            <div class="title">Settings</div>
            <div class="custom-content">
                <div class="switcher">
                    <div class="switch-block">
                        <h4>Logo Header</h4>
                        <div class="btnSwitch">
                            <button type="button" class="selected changeLogoHeaderColor" data-color="dark"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="blue"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="purple"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="light-blue"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="green"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="orange"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="red"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="white"></button>
                            <br />
                            <button type="button" class="changeLogoHeaderColor" data-color="dark2"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="blue2"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="purple2"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="light-blue2"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="green2"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="orange2"></button>
                            <button type="button" class="changeLogoHeaderColor" data-color="red2"></button>
                        </div>
                    </div>
                    <div class="switch-block">
                        <h4>Navbar Header</h4>
                        <div class="btnSwitch">
                            <button type="button" class="changeTopBarColor" data-color="dark"></button>
                            <button type="button" class="changeTopBarColor" data-color="blue"></button>
                            <button type="button" class="changeTopBarColor" data-color="purple"></button>
                            <button type="button" class="changeTopBarColor" data-color="light-blue"></button>
                            <button type="button" class="changeTopBarColor" data-color="green"></button>
                            <button type="button" class="changeTopBarColor" data-color="orange"></button>
                            <button type="button" class="changeTopBarColor" data-color="red"></button>
                            <button type="button" class="selected changeTopBarColor" data-color="white"></button>
                            <br />
                            <button type="button" class="changeTopBarColor" data-color="dark2"></button>
                            <button type="button" class="changeTopBarColor" data-color="blue2"></button>
                            <button type="button" class="changeTopBarColor" data-color="purple2"></button>
                            <button type="button" class="changeTopBarColor" data-color="light-blue2"></button>
                            <button type="button" class="changeTopBarColor" data-color="green2"></button>
                            <button type="button" class="changeTopBarColor" data-color="orange2"></button>
                            <button type="button" class="changeTopBarColor" data-color="red2"></button>
                        </div>
                    </div>
                    <div class="switch-block">
                        <h4>Sidebar</h4>
                        <div class="btnSwitch">
                            <button type="button" class="changeSideBarColor" data-color="white"></button>
                            <button type="button" class="selected changeSideBarColor" data-color="dark"></button>
                            <button type="button" class="changeSideBarColor" data-color="dark2"></button>
                        </div>
                    </div>
                </div>
            </div>
            <div class="custom-toggle">
                <i class="icon-settings"></i>
            </div>
        </div>
        <!-- End Custom template -->
    </div>
    <!--   Core JS Files   -->
    <script src="{{ asset('asset/js/core/jquery-3.7.1.min.js') }}"></script>
    <script src="{{ asset('asset/js/core/popper.min.js') }}"></script>
    <script src="{{ asset('asset/js/core/bootstrap.min.js') }}"></script>
    <script src="{{ asset('asset/js/plugin/jquery-scrollbar/jquery.scrollbar.min.js') }}"></script>
    <script src="{{ asset('asset/js/kaiadmin.min.js') }}"></script>
    <script src="{{ asset('asset/js/plugin/select2/select2.full.min.js') }}"></script>
    <script>
        (function ($) {
            if (!$ || !$.fn || !$.fn.select2) return;

            window.initAdminSearchableSelect = function (target, customOpts) {
                var $els;
                if (!target) {
                    $els = $('select.js-searchable-select');
                } else if (target instanceof Element || typeof target === 'string') {
                    var $t = $(target);
                    $els = $t.is('select') ? $t : $t.find('select.js-searchable-select');
                } else {
                    $els = $(target);
                }

                $els.each(function () {
                    var $el = $(this);
                    if ($el.data('select2')) {
                        return; // prevent duplicate initialization
                    }
                    var $modal = $el.closest('.modal');
                    var placeholder = $el.data('placeholder') || $el.find('option[value=""]').first().text() || 'Search & select...';
                    var allowClear = $el.data('allow-clear') !== undefined
                        ? Boolean($el.data('allow-clear'))
                        : ($el.find('option[value=""]').length > 0 && !$el.prop('required'));

                    var opts = $.extend({
                        width: '100%',
                        placeholder: placeholder,
                        allowClear: allowClear,
                        language: {
                            noResults: function () { return 'No Results Found'; }
                        }
                    }, customOpts || {});

                    if ($modal.length && !opts.dropdownParent) {
                        opts.dropdownParent = $modal;
                    }

                    $el.select2(opts);
                });
            };

            window.refreshAdminSearchableSelect = function (target) {
                var $els = $(target);
                $els.each(function () {
                    var $el = $(this);
                    if ($el.data('select2')) {
                        $el.select2('destroy');
                    }
                    window.initAdminSearchableSelect($el);
                });
            };

            // Ensure Select2 search input receives focus when opened (Bootstrap 5 modal compatibility)
            $(document).on('select2:open', function () {
                setTimeout(function () {
                    var searchField = document.querySelector('.select2-container--open .select2-search__field');
                    if (searchField) searchField.focus();
                }, 10);
            });

            $(function () {
                window.initAdminSearchableSelect();
            });
        })(window.jQuery);
    </script>

    @include('partials.notifications')
    @stack('scripts')
</body>

</html>