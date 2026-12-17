<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0d6efd">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="GrandStay">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="icon" type="image/svg+xml" href="/icons/icon-192.svg">
    <title>@yield('title', 'Dashboard') - {{ $globalHotel->name ?? config('app.name') }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/css/app.css" rel="stylesheet">
</head>
<body>
<div class="d-flex">
    <!-- Desktop Sidebar -->
    <aside class="hms-sidebar d-none d-lg-flex flex-column p-3 no-print">
        <a href="{{ route('dashboard') }}" class="d-flex align-items-center gap-2 mb-4 text-decoration-none">
            <span class="bg-primary text-white rounded-3 px-2 py-1 fw-bold">GS</span>
            <span class="fs-5 fw-bold text-dark">{{ $globalHotel->name ?? 'GrandStay HMS' }}</span>
        </a>
        @include('layouts.partials.nav')
    </aside>

    <!-- Mobile Offcanvas Sidebar -->
    <div class="offcanvas offcanvas-start no-print" tabindex="-1" id="mobileSidebar">
        <div class="offcanvas-header border-bottom">
            <h5 class="offcanvas-title fw-bold text-primary">{{ $globalHotel->name ?? 'GrandStay HMS' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body">
            @include('layouts.partials.nav')
        </div>
    </div>

    <!-- Main Content -->
    <div class="flex-grow-1 d-flex flex-column min-vh-100 min-w-0">
        <header class="hms-main-header bg-white border-bottom px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between no-print">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileSidebar" aria-label="Toggle Menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="h5 mb-0 fw-semibold text-truncate">@yield('page_title', 'Dashboard')</h1>
            </div>
            <div class="d-flex align-items-center gap-2 gap-md-3">
                <button id="pwaInstallBtn" type="button" class="btn btn-outline-primary btn-sm d-none">
                    <i class="bi bi-download me-1"></i><span class="d-none d-sm-inline">Install App</span>
                </button>
                <button id="iosInstallBtn" type="button" class="btn btn-outline-secondary btn-sm d-none" data-bs-toggle="modal" data-bs-target="#iosInstallModal">
                    <i class="bi bi-phone me-1"></i><span class="d-none d-sm-inline">Install on iOS</span>
                </button>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle text-primary"></i>
                        <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                        <li class="dropdown-header small text-muted">
                            Role: {{ auth()->user()->roles->pluck('name')->join(', ') }}
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i>Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show shadow-sm no-print" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger alert-dismissible fade show shadow-sm no-print" role="alert">
                    <ul class="mb-0 ps-3">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<!-- Offline Status Banner -->
<div id="offlineBanner" class="offline-banner badge bg-warning text-dark px-3 py-2 shadow d-none no-print">
    <i class="bi bi-wifi-off me-1"></i> Offline — Server connection required for live bookings &amp; payments
</div>

<!-- iOS Install Modal -->
<div class="modal fade no-print" id="iosInstallModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold">Install GrandStay HMS</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body small">
                <p class="mb-2">To install this app on your iPhone or iPad:</p>
                <ol class="ps-3 mb-0">
                    <li>Tap the <strong>Share</strong> icon in Safari's toolbar.</li>
                    <li>Scroll down and tap <strong>Add to Home Screen</strong>.</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/sw.js').catch(() => {});
}

(() => {
    let deferredPrompt = null;
    const installBtn = document.getElementById('pwaInstallBtn');
    const iosBtn = document.getElementById('iosInstallBtn');
    const offlineBanner = document.getElementById('offlineBanner');

    const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const isIOS = /iphone|ipad|ipod/i.test(window.navigator.userAgent);

    if (!isStandalone && isIOS && iosBtn) {
        iosBtn.classList.remove('d-none');
    }

    window.addEventListener('beforeinstallprompt', (e) => {
        if (isStandalone) return;
        e.preventDefault();
        deferredPrompt = e;
        installBtn?.classList.remove('d-none');
        iosBtn?.classList.add('d-none');
    });

    window.addEventListener('appinstalled', () => {
        deferredPrompt = null;
        installBtn?.classList.add('d-none');
        iosBtn?.classList.add('d-none');
    });

    installBtn?.addEventListener('click', async () => {
        if (!deferredPrompt) return;
        deferredPrompt.prompt();
        await deferredPrompt.userChoice;
        deferredPrompt = null;
        installBtn.classList.add('d-none');
    });

    const syncOnlineState = () => {
        if (!offlineBanner) return;
        offlineBanner.classList.toggle('d-none', navigator.onLine);
    };
    window.addEventListener('online', syncOnlineState);
    window.addEventListener('offline', syncOnlineState);
    syncOnlineState();
})();
</script>
@stack('scripts')
</body>
</html>
