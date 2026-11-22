<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'SiPeka – Sistem Prediksi Volume Pengangkutan Sampah DKI Jakarta' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Sistem Informasi Prediksi Pengangkutan Sampah Badan Air di Wilayah DKI Jakarta">

    <!-- Fonts: Plus Jakarta Sans (Clean, Unified, Modern Enterprise Typography) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400;1,600;1,700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (CDN with comprehensive modern token config) -->
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
            darkMode: ['class', '[data-theme="dark"]'],
            theme: {
                extend: {
                    colors: {
                        bg: 'var(--bg)',
                        panel: 'var(--panel)',
                        ink: 'var(--ink)',
                        mut: 'var(--mut)',
                        line: 'var(--line)',
                        acc: 'var(--acc)',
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
            --bg: #F8FAF8;
            --panel: #FFFFFF;
            --surface: #F0F4F1;
            --ink: #0F1715;
            --mut: #596B64;
            --line: #E2E8E4;
            --acc: #EA580C;
            --acc-soft: rgba(234, 88, 12, 0.12);
            --grn: #059669;
            --grn-soft: rgba(5, 150, 105, 0.12);
            --band: rgba(234, 88, 12, 0.13);
            color-scheme: light;
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
        }

        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                --bg: #0B110F;
                --panel: #131C18;
                --surface: #1B2621;
                --ink: #F0F5F2;
                --mut: #8E9F97;
                --line: #22312A;
                --acc: #FB923C;
                --acc-soft: rgba(251, 146, 60, 0.15);
                --grn: #34D399;
                --grn-soft: rgba(52, 211, 153, 0.15);
                --band: rgba(251, 146, 60, 0.18);
                color-scheme: dark;
            }
        }

        :root[data-theme="dark"] {
            --bg: #0B110F;
            --panel: #131C18;
            --surface: #1B2621;
            --ink: #F0F5F2;
            --mut: #8E9F97;
            --line: #22312A;
            --acc: #FB923C;
            --acc-soft: rgba(251, 146, 60, 0.15);
            --grn: #34D399;
            --grn-soft: rgba(52, 211, 153, 0.15);
            --band: rgba(251, 146, 60, 0.18);
            color-scheme: dark;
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
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            text-rendering: optimizeLegibility;
            overflow-x: hidden;
            letter-spacing: -0.006em;
        }

        h1, h2, h3, h4, h5, h6, .font-head {
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            letter-spacing: -0.022em;
        }

        .tracking-tight {
            letter-spacing: -0.022em;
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

        .num { font-variant-numeric: tabular-nums; font-feature-settings: 'tnum'; }

        /* Silky View Transitions (ZERO transform on .view so fixed modals never get trapped) */
        .view { display: none; }
        .view.on {
            display: block;
            animation: viewFadeIn .22s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }
        @keyframes viewFadeIn {
            from {
                opacity: 0;
            }
            to {
                opacity: 1;
            }
        }

        /* Smooth Fluid Micro-Interactions */
        .card-lift {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.22s ease;
        }
        .card-lift:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 28px -6px rgba(0, 0, 0, 0.07), 0 6px 12px -4px rgba(0, 0, 0, 0.04);
            border-color: color-mix(in srgb, var(--acc) 30%, var(--line));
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

        button:active, .btn-tactile:active {
            transform: scale(0.965);
            transition: transform 0.1s ease;
        }

        .row-hover {
            transition: background-color 0.18s ease, transform 0.18s ease;
        }
        .row-hover:hover {
            background-color: color-mix(in srgb, var(--surface) 60%, transparent);
        }

        /* Tactile interactive elements */
        .navb {
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .navb:hover:not(.on) {
            background: color-mix(in srgb, var(--ink) 5%, transparent);
        }
        .navb.on {
            background: var(--ink);
            color: var(--bg);
            box-shadow: 0 4px 12px -2px rgba(15, 23, 21, 0.2);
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

        /* Card lift animation */
        .card-lift {
            transition: transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.22s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.22s;
        }
        .card-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -4px rgba(0, 0, 0, 0.06);
            border-color: color-mix(in srgb, var(--ink) 25%, var(--line));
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

        .row-hover {
            transition: background .15s ease;
        }
        .row-hover:hover {
            background: color-mix(in srgb, var(--ink) 3.5%, var(--panel));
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
