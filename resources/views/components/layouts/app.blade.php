<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'SiPeka – Sistem Prediksi Volume Pengangkutan Sampah DKI Jakarta' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Sistem Informasi Prediksi Pengangkutan Sampah Badan Air di Wilayah DKI Jakarta">
    <meta name="color-scheme" content="light">

    <!-- Favicon: Official SiPeka Squircle Logo -->
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">

    <!-- Fonts: Plus Jakarta Sans (Clean, Modern, Humanist Enterprise & SaaS Typography) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,400;0,500;0,600;0,700;0,800;1,400;1,600;1,700&display=swap" rel="stylesheet">

    <!-- Leaflet GIS Map Assets (Lightweight Open-Source Mapping) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

    <!-- Tailwind CSS (CDN with comprehensive modern token config) -->
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            darkMode: false,
            theme: {
                extend: {
                    colors: {
                        bg: 'var(--bg)',
                        panel: 'var(--panel)',
                        ink: 'var(--ink)',
                        mut: 'var(--mut)',
                        line: 'var(--line)',
                        acc: 'var(--acc)',
                        sun: 'var(--sun)',
                        grn: 'var(--grn)',
                        surface: 'var(--surface)',
                    },
                    fontFamily: {
                        head: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                        sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif']
                    },
                    boxShadow: {
                        'subtle': '0 1px 3px 0 rgba(0, 0, 0, 0.04), 0 1px 2px -1px rgba(0, 0, 0, 0.03)',
                        'elevated': '0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.03)',
                    }
                }
            }
        };
    </script>

    <style>
        :root {
            --bg: #EDF1EC;
            --panel: #FBFCFA;
            --surface: #E3EAE4;
            --ink: #14211C;
            --mut: #5E6D66;
            --line: #D6DFD8;
            --acc: #E8590C;
            --sun: #E8590C;
            --grn: #1F6F54;
            --acc-soft: rgba(232, 89, 12, 0.12);
            --grn-soft: rgba(31, 111, 84, 0.12);
            --band: rgba(232, 89, 12, 0.14);
            color-scheme: light;
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
        }

        /* Custom Leaflet Map Styling for SiPeka */
        .leaflet-container {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif !important;
            background: #E8EFEA !important;
        }
        .leaflet-popup-content-wrapper {
            background: var(--panel) !important;
            color: var(--ink) !important;
            border: 1px solid var(--line) !important;
            border-radius: 18px !important;
            box-shadow: 0 12px 30px -6px rgba(0, 0, 0, 0.12) !important;
            padding: 2px !important;
        }
        .leaflet-popup-tip {
            background: var(--panel) !important;
        }
        .leaflet-bar {
            border: 1px solid var(--line) !important;
            border-radius: 12px !important;
            overflow: hidden !important;
            box-shadow: 0 4px 12px rgba(0,0,0,0.06) !important;
        }
        .leaflet-bar a {
            background-color: var(--panel) !important;
            color: var(--ink) !important;
            border-bottom: 1px solid var(--line) !important;
            transition: all .15s ease !important;
        }
        .leaflet-bar a:hover {
            background-color: var(--surface) !important;
            color: var(--acc) !important;
        }

        /* macOS & Retina Smooth Font Smoothing */
        html {
            scroll-padding-top: env(safe-area-inset-top, 0px);
            scroll-behavior: smooth;
            -webkit-text-size-adjust: 100%;
        }

        body {
            background: var(--bg);
            color: var(--ink);
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            overflow-x: hidden;
            letter-spacing: -0.011em;
            transition: background .4s, color .4s;
        }

        h1, h2, h3, h4, h5, h6, .font-head {
            font-family: "Plus Jakarta Sans", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            letter-spacing: -0.024em;
            font-weight: 800;
        }

        .tracking-tight {
            letter-spacing: -0.024em;
        }

        /* Modern subtle scrollbar */
        ::-webkit-scrollbar {
            width: 7px;
            height: 7px;
        }
        ::-webkit-scrollbar-track {
            background: transparent;
        }
        ::-webkit-scrollbar-thumb {
            background: color-mix(in srgb, var(--mut) 30%, transparent);
            border-radius: 999px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: color-mix(in srgb, var(--mut) 50%, transparent);
        }

        /* Utility to hide scrollbars cleanly */
        .no-scrollbar::-webkit-scrollbar,
        .scrollbar-none::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar,
        .scrollbar-none {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }

        .num { font-variant-numeric: tabular-nums; font-feature-settings: 'tnum'; }

        /* Smooth number input without awkward cut-off spin buttons */
        input[type="number"]::-webkit-outer-spin-button,
        input[type="number"]::-webkit-inner-spin-button {
            opacity: 0.25;
            margin-left: 2px;
        }

        /* Static lightweight ambient background gradient (no continuous GPU blur animation) */
        .bgfx {
            position: fixed;
            inset: 0;
            z-index: -1;
            overflow: hidden;
            pointer-events: none;
            background:
                radial-gradient(60% 50% at 0% 0%, rgba(31, 111, 84, 0.10), transparent 70%),
                radial-gradient(50% 45% at 100% 30%, rgba(232, 89, 12, 0.08), transparent 70%),
                radial-gradient(45% 45% at 45% 100%, rgba(58, 168, 200, 0.08), transparent 70%);
        }
        .blob { display: none; }

        /* Official SiPeka Interactive Smooth Animated Logo */
        .logo-sipeka {
            display: inline-block;
            flex-shrink: 0;
            animation: sipekaFloat 3.8s ease-in-out infinite alternate;
            transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.3s ease;
            will-change: transform;
            cursor: pointer;
        }
        .logo-sipeka:hover {
            transform: scale(1.1) rotate(-3deg);
            filter: drop-shadow(0 6px 18px rgba(234, 88, 12, 0.45));
        }
        @keyframes sipekaFloat {
            0% {
                transform: translateY(0px) rotate(0deg);
                filter: drop-shadow(0 2px 6px rgba(234, 88, 12, 0.22));
            }
            50% {
                transform: translateY(-4px) rotate(1.5deg);
                filter: drop-shadow(0 8px 16px rgba(234, 88, 12, 0.38));
            }
            100% {
                transform: translateY(1.5px) rotate(-1deg);
                filter: drop-shadow(0 3px 8px rgba(234, 88, 12, 0.26));
            }
        }

        /* Crisp lightweight panel & card surfaces (avoids 30x backdrop-filter lag) */
        .panel, .card-lift {
            position: relative;
            background: var(--panel);
            border: 1px solid var(--line);
        }

        /* Fast snappy view transitions */
        .view { display: none; }
        .view.on {
            display: block;
            animation: cascadeSmooth .22s cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        @keyframes cascadeSmooth {
            0% {
                opacity: 0;
                transform: translateY(8px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Smooth Fluid Micro-Interactions & Transitions */
        button, a, input, select, textarea, .navb, .chip, .spot-card, .card-lift, .row-hover {
            transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1);
        }

        button:not(:disabled):active, 
        .btn-tactile:active,
        .chip:active,
        .navb:active,
        .bn:active {
            transform: scale(0.96);
            transition: transform 0.12s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .bn {
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .bn.on {
            color: var(--acc);
        }
        .bn svg {
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .bn.on svg {
            transform: translateY(-2px) scale(1.12);
        }

        .card-lift {
            transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.25s ease;
        }
        .card-lift:hover {
            transform: translateY(-3px);
            box-shadow: 0 14px 30px -6px rgba(0, 0, 0, 0.08), 0 6px 12px -4px rgba(0, 0, 0, 0.04);
            border-color: color-mix(in srgb, var(--acc) 35%, var(--line));
        }

        .row-hover {
            transition: background-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .row-hover:hover {
            background-color: color-mix(in srgb, var(--surface) 80%, transparent);
        }

        .animate-card-spawn {
            animation: cardSpawn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes cardSpawn {
            from {
                opacity: 0;
                transform: translateY(-14px) scale(0.97);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .radar-beacon {
            animation: beaconPulse 1.8s infinite cubic-bezier(0.4, 0, 0.6, 1);
        }
        @keyframes beaconPulse {
            0% {
                box-shadow: 0 0 0 0 rgba(234, 88, 12, 0.65);
            }
            70% {
                box-shadow: 0 0 0 7px rgba(234, 88, 12, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(234, 88, 12, 0);
            }
        }

        /* Tactile interactive elements */
        .navb {
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            color: var(--mut);
        }
        .navb:hover:not(.on) {
            background: rgba(20, 33, 28, 0.05);
            color: var(--ink);
        }
        .navb.on {
            background: rgba(232, 89, 12, 0.10);
            color: var(--acc);
            font-weight: 700;
            border: 1px solid rgba(232, 89, 12, 0.22);
            box-shadow: 0 2px 10px -2px rgba(232, 89, 12, 0.14);
        }
        .navb.on svg {
            color: var(--acc);
            stroke-width: 2.3;
        }

        .chip {
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            border: 1px solid var(--line);
        }
        .chip:hover:not(.on) {
            border-color: var(--ink);
        }
        .chip.on {
            background: var(--acc);
            color: #FFFFFF;
            border-color: var(--acc);
            box-shadow: 0 4px 12px -2px rgba(234, 88, 12, 0.35);
        }

        /* SVG chart & path animation */
        .bar { transition: height .7s cubic-bezier(.2, .7, .2, 1); height: 0; }
        .line-h {
            stroke-dasharray: 1;
            stroke-dashoffset: 1;
            transition: stroke-dashoffset 1.2s cubic-bezier(.4, 0, .2, 1);
        }
        .line-h.go { stroke-dashoffset: 0; }
        .fade-p { opacity: 0; transition: opacity .6s .7s; }
        .fade-p.go { opacity: 1; }

        .zone {
            fill: var(--panel);
            stroke: var(--line);
            stroke-width: 1.5;
            transition: fill .3s, stroke .3s;
        }
        .zone.on {
            fill: var(--band);
            stroke: var(--acc);
        }

        .flow {
            stroke-dasharray: 8 6;
            animation: flowAnim 1.4s linear infinite;
        }
        @keyframes flowAnim { to { stroke-dashoffset: -14; } }

        /* Radar pulse for emergency state */
        .radar-beacon {
            position: relative;
        }
        .radar-beacon::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 9999px;
            border: 2px solid currentColor;
            opacity: 0.7;
            animation: radarPulse 1.8s cubic-bezier(0.24, 0, 0.38, 1) infinite;
        }
        @keyframes radarPulse {
            0% { transform: scale(0.8); opacity: 0.8; }
            100% { transform: scale(2.2); opacity: 0; }
        }

        :focus-visible {
            outline: 2px solid var(--acc);
            outline-offset: 2px;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation: none !important;
                transition: none !important;
            }
            .line-h { stroke-dashoffset: 0; }
            .fade-p { opacity: 1; }
        }
    </style>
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
    <div id="toast" class="fixed bottom-20 lg:bottom-6 right-4 sm:right-6 z-[10000] transform translate-y-12 opacity-0 pointer-events-none transition-all duration-300 flex items-center gap-3 px-4 py-3 rounded-2xl bg-ink/95 backdrop-blur-md text-bg shadow-2xl text-xs sm:text-sm font-semibold border border-line/20">
        <span id="toastIcon" class="shrink-0"></span>
        <span id="toastMsg">Notifikasi</span>
    </div>

    @stack('scripts')
</body>
</html>
