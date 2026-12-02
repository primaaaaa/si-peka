<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'SiPeka – Sistem Prediksi Volume Pengangkutan Sampah DKI Jakarta' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Sistem Informasi Prediksi Pengangkutan Sampah Badan Air di Wilayah DKI Jakarta">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Favicon: Official SiPeka Icon -->
    <link rel="icon" type="image/png" sizes="256x256" href="{{ asset('favicon.png') }}?v={{ file_exists(public_path('favicon.png')) ? filemtime(public_path('favicon.png')) : time() }}">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ file_exists(public_path('favicon.ico')) ? filemtime(public_path('favicon.ico')) : time() }}">
    <link rel="apple-touch-icon" href="{{ asset('img/logo-sipeka.png') }}">

    <!-- Fonts: Plus Jakarta Sans (Clean, Modern, Humanist Enterprise & SaaS Typography) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600;1,700&display=swap" rel="stylesheet">

    <!-- Leaflet GIS Map Assets (Lightweight Open-Source Mapping) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Tailwind CSS (CDN with modular theme configuration) -->
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script src="{{ asset('js/tailwind.config.js') }}?v={{ file_exists(public_path('js/tailwind.config.js')) ? filemtime(public_path('js/tailwind.config.js')) : time() }}"></script>

    <!-- SiPeka Master Modular Stylesheet (Tokens, Components, Leaflet Map) -->
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ file_exists(public_path('css/app.css')) ? filemtime(public_path('css/app.css')) : time() }}">
</head>
<body class="flex flex-col min-h-screen selection:bg-acc selection:text-white">
    <!-- Ambient Floating Background Blobs (Reference HTML .bgfx) -->
    <div class="bgfx" aria-hidden="true">
        <i class="blob b1"></i>
        <i class="blob b2"></i>
        <i class="blob b3"></i>
    </div>

    <!-- Desktop Sidebar Component -->
    @include('components.sidebar')

    <!-- Mobile Header Component -->
    @include('components.header-mobile')

    <!-- Main Content Area -->
    <main class="lg:ml-64 px-4 sm:px-6 lg:px-10 pt-5 lg:pt-8 pb-28 lg:pb-12 max-w-[1400px] flex-1">
        {{ $slot }}
    </main>

    <!-- Mobile Bottom Navigation Component -->
    @include('components.bottom-nav')

    <!-- Modal Login / Ganti Sesi Role -->
    @include('auth.login-modal')

    <!-- Glassmorphic Toast Notification -->
    <div id="toast" class="toast-dark fixed bottom-20 lg:bottom-6 right-4 sm:right-6 z-[10000] transform translate-y-12 opacity-0 pointer-events-none transition-all duration-300 flex items-center gap-3 px-4 py-3 rounded-2xl bg-[#14211C]/95 backdrop-blur-md text-[#FBFCFA] shadow-2xl text-xs sm:text-sm font-semibold border border-white/15">
        <span id="toastIcon" class="shrink-0"></span>
        <span id="toastMsg">Notifikasi</span>
    </div>

    @stack('scripts')
</body>
</html>
