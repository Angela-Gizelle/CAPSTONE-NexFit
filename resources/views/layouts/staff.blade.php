<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', 'NexFit') — Fit Urban Staff Portal</title>

    {{-- Google Fonts: Inter --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    {{-- Bootstrap 5 CSS (CDN) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    {{-- Bootstrap Icons (CDN) --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    {{-- NexFit custom design system --}}
    <link href="{{ asset('css/nexfit.css') }}" rel="stylesheet">

    @stack('styles')
</head>
<body class="nf-body">

    <div class="nf-wrapper d-flex">

        @include('layouts.sidebar')

        <div class="nf-main flex-grow-1 d-flex flex-column">

            {{-- Top bar --}}
            <div class="nf-topbar d-flex align-items-center justify-content-between">
                <div class="d-flex flex-column">
                    <span class="nf-breadcrumb-prefix">STAFF PORTAL &nbsp;/&nbsp; <span class="nf-breadcrumb-title">@yield('breadcrumb', 'DASHBOARD')</span></span>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="nf-clock" id="nfClock">--:--:--</span>
                    <button type="button" class="nf-icon-btn border-0 bg-transparent">
                        <i class="bi bi-bell"></i>
                    </button>
                </div>
            </div>

            {{-- Page content --}}
            <div class="nf-content container-fluid px-4 py-4 flex-grow-1">

                @if (session('success'))
                    <div class="alert nf-alert-success d-flex align-items-center gap-2 mb-3" role="alert">
                        <i class="bi bi-check-circle-fill"></i>
                        <span>{{ session('success') }}</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert nf-alert-danger mb-3" role="alert">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')

            </div>

        </div>

    </div>

    {{-- Bootstrap 5 JS Bundle (CDN) — needed for modals, dropdowns used across module views --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Live clock in the top bar (matches the staff-portal screenshot)
        function nfUpdateClock() {
            const el = document.getElementById('nfClock');
            if (!el) return;
            const now = new Date();
            const pad = (n) => String(n).padStart(2, '0');
            el.textContent = `${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
        }
        nfUpdateClock();
        setInterval(nfUpdateClock, 1000);
    </script>

    @stack('scripts')

</body>
</html>
