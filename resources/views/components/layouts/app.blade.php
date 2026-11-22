<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title ?? 'SiPeka – Sistem Prediksi Volume Pengangkutan Sampah DKI Jakarta' }}</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="Sistem Informasi Prediksi Pengangkutan Sampah Badan Air di Wilayah DKI Jakarta">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Instrument+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS (CDN for instant dev rendering + custom config) -->
    <script src="https://cdn.tailwindcss.com/3.4.17"></script>
    <script>
        tailwind.config = {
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
                    },
                    fontFamily: {
                        head: ['"Bricolage Grotesque"', 'system-ui', 'sans-serif'],
                        sans: ['"Instrument Sans"', 'system-ui', 'sans-serif']
                    }
                }
            }
        };
    </script>

    <style>
        :root {
            --bg: #EDF1EC;
            --panel: #FBFCFA;
            --ink: #14211C;
            --mut: #5E6D66;
            --line: #D6DFD8;
            --acc: #E8590C;
            --grn: #1F6F54;
            --band: rgba(232, 89, 12, .14);
            color-scheme: light;
            box-sizing: border-box;
            padding-top: env(safe-area-inset-top, 0px);
        }
        @media (prefers-color-scheme: dark) {
            :root:not([data-theme="light"]) {
                --bg: #0F1714;
                --panel: #16211D;
                --ink: #E7EFEA;
                --mut: #93A59C;
                --line: #26362F;
                --acc: #FF8A4C;
                --grn: #4FB38A;
                --band: rgba(255, 138, 76, .16);
                color-scheme: dark;
            }
        }
        :root[data-theme="dark"] {
            --bg: #0F1714;
            --panel: #16211D;
            --ink: #E7EFEA;
            --mut: #93A59C;
            --line: #26362F;
            --acc: #FF8A4C;
            --grn: #4FB38A;
            --band: rgba(255, 138, 76, .16);
            color-scheme: dark;
        }
        html {
            scroll-padding-top: env(safe-area-inset-top, 0px);
            scroll-behavior: smooth;
        }
        body {
            background: var(--bg);
            color: var(--ink);
            font-family: "Instrument Sans", system-ui, sans-serif;
            min-height: 100vh;
            -webkit-font-smoothing: antialiased;
        }
        .num { font-variant-numeric: tabular-nums; }
        .view { display: none; }
        .view.on { display: block; animation: viewIn .4s cubic-bezier(.2, .7, .2, 1); }
        @keyframes viewIn { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
        .navb { transition: background .18s, color .18s; }
        .navb.on { background: var(--ink); color: var(--bg); }
        .chip { transition: all .18s; border: 1px solid var(--line); }
        .chip.on { background: var(--acc); color: #fff; border-color: var(--acc); }
        .bar { transition: height .7s cubic-bezier(.2, .7, .2, 1); height: 0; }
        .line-h { stroke-dasharray: 1; stroke-dashoffset: 1; transition: stroke-dashoffset 1.3s cubic-bezier(.4, 0, .2, 1); }
        .line-h.go { stroke-dashoffset: 0; }
        .fade-p { opacity: 0; transition: opacity .7s .8s; }
        .fade-p.go { opacity: 1; }
        .zone { fill: var(--panel); stroke: var(--line); stroke-width: 1.5; transition: fill .3s, stroke .3s; }
        .zone.on { fill: var(--band); stroke: var(--acc); }
        .flow { stroke-dasharray: 7 7; animation: flowAnim 1.2s linear infinite; }
        @keyframes flowAnim { to { stroke-dashoffset: -14; } }
        .row-hover { transition: background .15s; }
        .row-hover:hover { background: color-mix(in srgb, var(--ink) 4%, var(--panel)); }
        :focus-visible { outline: 2px solid var(--acc); outline-offset: 2px; }
        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation: none !important; transition: none !important; }
            .line-h { stroke-dashoffset: 0; }
            .fade-p { opacity: 1; }
        }
    </style>
</head>
<body class="flex flex-col min-h-screen">
    <!-- Desktop Sidebar Component -->
    @include('components.sidebar')

    <!-- Mobile Header Component -->
    @include('components.header-mobile')

    <!-- Main Content Area -->
    <main class="lg:ml-64 px-4 sm:px-6 lg:px-10 pt-5 lg:pt-8 pb-28 lg:pb-12 max-w-[1360px] flex-1">
        {{ $slot }}
    </main>

    <!-- Mobile Bottom Navigation Component -->
    @include('components.bottom-nav')

    <!-- Modal Login / Ganti Role (FR10, FR21) -->
    @include('auth.login-modal')

    <!-- Toast Notification (Clean feedback) -->
    <div id="toast" class="fixed bottom-20 lg:bottom-6 right-6 z-50 transform translate-y-12 opacity-0 pointer-events-none transition-all duration-300 flex items-center gap-3 px-4 py-3 rounded-xl bg-ink text-bg shadow-xl text-sm font-medium">
        <span id="toastIcon"></span>
        <span id="toastMsg">Notifikasi</span>
    </div>

    @stack('scripts')
</body>
</html>
