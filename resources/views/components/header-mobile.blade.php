<!-- Header mobile (Optimized for iOS notch & modern Android) -->
<header class="lg:hidden sticky top-0 z-40 flex items-center justify-between px-4 py-3 border-b border-line shadow-xs" style="padding-top:max(0.75rem, env(safe-area-inset-top));background:color-mix(in srgb,var(--panel) 88%,transparent);backdrop-filter:blur(14px);-webkit-backdrop-filter:blur(14px);">
    <div class="flex items-center gap-2.5">
        <img src="{{ asset('img/logo-sipeka.png') }}" alt="SiPeka Logo" class="logo-sipeka w-8 h-8 rounded-xl object-contain shrink-0">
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
