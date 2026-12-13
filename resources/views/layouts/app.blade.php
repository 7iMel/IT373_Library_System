<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Library System')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        @include('partials.button-styles')
        body { min-height:100vh; display:flex; flex-direction:column; background:#f5f5f5; color:var(--btn-primary); }
        .navbar-dark { background:var(--btn-primary) !important; }
        .page-content { flex:1 0 auto; }
        .ls-footer { background:var(--btn-primary); color:#fff; flex-shrink:0; }
        .auth-page { height:100vh; overflow:hidden; }
        .auth-card { max-width:420px; width:100%; }
        .ls-bell { width:44px; height:44px; padding:.5rem; position:relative; }
        .ls-bell-count { position:absolute; top:0; right:0; font-size:.65rem; }
        .ls-guest-actions { display:flex; align-items:center; gap:.5rem; flex-shrink:0; }
        .ls-guest-actions .btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]) { border-radius:999px; }
        .book-cover-frame { aspect-ratio:2 / 3; background:#e9ecef; }
        .book-cover-image { display:block; width:100%; height:100%; object-fit:cover; }
        .book-cover-placeholder { width:100%; height:100%; display:flex; align-items:center; justify-content:center; color:#6c757d; font-size:2rem; font-weight:700; letter-spacing:.08em; }
        @media (min-width: 992px) {
            .navbar-expand-lg .navbar-toggler.btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]) { display:none; }
        }
        @media (max-width: 991.98px) {
            .ls-navbar-auth { width:100%; margin:.35rem 0 !important; }
            .ls-navbar-auth form, .ls-navbar-auth button, .ls-navbar-auth.btn { width:100%; }
        }
        @media (max-width: 575.98px) {
            .ls-guest-actions { gap:.35rem; }
            .ls-guest-actions .btn:not(.btn-close):not(.alert-close):not(.close):not([aria-label="Close"]) { padding:.5rem .65rem; font-size:.875rem; }
        }
        #catalogResults.catalog-list > [class*="col-"] { width:100%; }
        #catalogResults.catalog-list article { flex-direction:row; }
        #catalogResults.catalog-list article .book-cover-frame { width:160px; min-width:160px; flex-shrink:0; }
        #catalogResults.catalog-list article .card-body { flex:1; }
    </style>
    @stack('styles')
</head>
<body class="{{ request()->routeIs('login', 'register') ? 'auth-page' : '' }}">
    @unless(request()->routeIs('login', 'register'))
        <nav class="navbar navbar-expand-lg navbar-dark sticky-top">
            <div class="container">
                <div class="d-flex align-items-center">
                    <a class="navbar-brand fw-bold" href="{{ route('books.index') }}">Library System</a>
                    @guest
                        <div class="ls-guest-actions">
                            <a class="btn btn-login" href="{{ route('login') }}">Login</a>
                            <a class="btn btn-positive rounded-pill" href="{{ route('register') }}">Register</a>
                        </div>
                    @endguest
                </div>
                @auth
                    <button class="navbar-toggler btn btn-dropdown" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="mainNavbar">
                        <ul class="navbar-nav me-auto">
                            @if(auth()->user()->isAdmin())
                                <li class="nav-item dropdown">
                                    <a class="nav-link dropdown-toggle btn btn-dropdown" href="#" role="button" data-bs-toggle="dropdown">Manage</a>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                                        <li><a class="dropdown-item" href="{{ route('books.index') }}">Manage Books</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.loans') }}">Manage Loans</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.scan') }}">Scan Check-in / Out</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.categories.index') }}">Manage Categories</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.members.index') }}">Manage Members</a></li>
                                        <li><a class="dropdown-item" href="{{ route('fines.index') }}">Manage Fines</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.reports') }}">Reports</a></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.activity') }}">Activity Log</a></li>
                                        <li><a class="dropdown-item" href="{{ route('books.create') }}">Add Book</a></li>
                                    </ul>
                                </li>
                            @endif
                            <li class="nav-item"><a class="nav-link" href="{{ route('loans.index') }}">My Loans</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('reservations.index') }}">My Reservations</a></li>
                            <li class="nav-item"><a class="nav-link" href="{{ route('favorites.index') }}">Favorites</a></li>
                        </ul>
                        <div class="dropdown me-2">
                            <button class="btn btn-dropdown ls-bell dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-label="Notifications">
                                <span aria-hidden="true">&#128276;</span>
                                @if(auth()->user()->unreadNotifications()->count())
                                    <span class="ls-bell-count badge rounded-pill bg-danger">{{ auth()->user()->unreadNotifications()->count() }}</span>
                                @endif
                            </button>
                            <div class="dropdown-menu dropdown-menu-end p-2" style="width:320px;max-width:calc(100vw - 1rem)">
                                <div class="d-flex justify-content-between align-items-center px-2">
                                    <strong>Notifications</strong>
                                    <form method="POST" action="{{ route('notifications.read-all') }}">
                                        @csrf
                                        <button class="btn btn-positive btn-sm" type="submit">Mark all as read</button>
                                    </form>
                                </div>
                                @forelse(auth()->user()->notifications()->latest()->limit(5)->get() as $notification)
                                    <a class="dropdown-item text-wrap {{ $notification->read_at ? '' : 'bg-light' }}" href="{{ $notification->data['url'] ?? route('loans.index') }}">
                                        <strong>{{ $notification->data['title'] ?? 'Library System' }}</strong>
                                        <div class="small">{{ $notification->data['message'] ?? '' }}</div>
                                    </a>
                                @empty
                                    <div class="dropdown-item text-secondary">No notifications</div>
                                @endforelse
                                <a class="dropdown-item text-center" href="{{ route('profile.notifications') }}">View all notifications</a>
                            </div>
                        </div>
                        <div class="dropdown">
                            <button class="btn btn-dropdown dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                {{ auth()->user()->name }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><a class="dropdown-item" href="{{ route('profile.show') }}">My Profile</a></li>
                                @if(!auth()->user()->isAdmin())
                                    <li><a class="dropdown-item" href="{{ route('loans.index') }}">My Loans</a></li>
                                    <li><a class="dropdown-item" href="{{ route('reservations.index') }}">My Reservations</a></li>
                                    <li><a class="dropdown-item" href="{{ route('fines.index') }}">My Fines</a></li>
                                    <li><a class="dropdown-item" href="{{ route('favorites.index') }}">Favorites</a></li>
                                    <li><a class="dropdown-item" href="{{ route('profile.history') }}">Reading History</a></li>
                                    <li><a class="dropdown-item" href="{{ route('profile.recommendations') }}">Recommendations</a></li>
                                    <li><a class="dropdown-item" href="{{ route('profile.notifications') }}">Notifications</a></li>
                                @else
                                    <li><a class="dropdown-item" href="{{ route('fines.index') }}">Manage Fines</a></li>
                                @endif
                            </ul>
                        </div>
                        <form class="ms-2 ls-navbar-auth" method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="btn btn-logout" type="submit">Logout</button>
                        </form>
                    </div>
                @endauth
            </div>
        </nav>
    @endunless

    <main class="page-content {{ request()->routeIs('login', 'register') ? 'h-100 d-flex align-items-center' : 'container py-4' }}">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif
        @if(session('error'))
            <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>

    @unless(request()->routeIs('login', 'register'))
        <footer class="ls-footer text-center py-3 mt-auto">Library System</footer>
    @endunless

    <div class="modal fade" id="confirmDeleteModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Are you sure?</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">This action cannot be undone.</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-safe" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteButton">Yes, delete</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        let pendingDeleteForm = null;
        let pendingActionForm = null;
        document.querySelectorAll('.confirm-delete').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                pendingDeleteForm = form;
                bootstrap.Modal.getOrCreateInstance(document.getElementById('confirmDeleteModal')).show();
            });
        });
        document.querySelectorAll('.confirm-action').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm('Are you sure you want to continue?')) {
                    event.preventDefault();
                }
            });
        });
        document.getElementById('confirmDeleteButton').addEventListener('click', function () {
            if (pendingDeleteForm) pendingDeleteForm.submit();
        });
        document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.passwordToggle);
                const show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                button.textContent = show ? 'Hide' : 'Show';
            });
        });
        document.querySelectorAll('[data-catalog-view]').forEach(function (button) {
            button.addEventListener('click', function () {
                const results = document.getElementById('catalogResults');
                if (!results) return;
                document.querySelectorAll('[data-catalog-view]').forEach((item) => item.classList.remove('active'));
                button.classList.add('active');
                results.classList.toggle('catalog-list', button.dataset.catalogView === 'list');
                localStorage.setItem('catalogView', button.dataset.catalogView);
            });
        });
        document.querySelectorAll('#mainNavbar .nav-link:not([data-bs-toggle="dropdown"])').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.matchMedia('(max-width: 991.98px)').matches) {
                    bootstrap.Collapse.getOrCreateInstance(document.getElementById('mainNavbar')).hide();
                }
            });
        });
        const savedCatalogView = localStorage.getItem('catalogView');
        if (savedCatalogView === 'list') {
            const listButton = document.querySelector('[data-catalog-view="list"]');
            if (listButton) listButton.click();
        }
    </script>
</body>
</html>
