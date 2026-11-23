<!-- Header mobile (Optimized for iOS notch & modern Android) -->
<header class="lg:hidden sticky top-0 z-40 flex items-center justify-between px-4 py-3 border-b border-line shadow-xs" style="padding-top:max(0.75rem, env(safe-area-inset-top));background:color-mix(in srgb,var(--panel) 88%,transparent);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);">
    <div class="flex items-center gap-2.5">
        <span class="logo-sipeka !w-8 !h-8 !rounded-lg shrink-0">
            <svg viewBox="0 0 100 100" fill="none" preserveAspectRatio="none">
                <rect width="100" height="100" rx="28" fill="url(#sipekaGradMob)"/>
                <defs>
                    <linearGradient id="sipekaGradMob" x1="0" y1="0" x2="100" y2="100" gradientUnits="userSpaceOnUse">
                        <stop offset="0%" stop-color="#FB923C"/>
                        <stop offset="100%" stop-color="#EA580C"/>
                    </linearGradient>
                </defs>
                <g class="wave-flow">
                    <path d="M0 54 C12.5 62, 22.5 46, 35 54 C47.5 62, 57.5 46, 70 54 C82.5 62, 92.5 46, 105 54 C117.5 62, 127.5 46, 140 54 C152.5 62, 162.5 46, 175 54 V100 H0 Z" fill="#FFFFFF"/>
                </g>
            </svg>
        </span>
        <div>
            <div class="flex items-center gap-1.5">
                <span class="font-head font-extrabold text-base tracking-tight leading-none text-ink">SiPeka</span>
                <span class="text-[9px] font-bold px-1.5 py-0.2 rounded-full bg-acc/10 text-acc">DKI</span>
            </div>
            <span class="text-[10px] text-mut font-medium block" id="mobileRoleBadge">Petugas Lapangan</span>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <span class="text-xs text-mut num hidden sm:inline" id="todayM"></span>
        <button type="button" onclick="openLoginModal()" class="text-xs px-2.5 py-1.5 rounded-xl bg-surface border border-line font-bold text-ink hover:border-acc flex items-center gap-1.5 transition active:scale-95 shadow-2xs">
            <span class="w-1.5 h-1.5 rounded-full bg-acc"></span>
            <span id="mobileRoleBtn">Sesi</span>
        </button>
    </div>
</header>
