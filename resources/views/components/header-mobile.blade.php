<!-- Header mobile (Optimized for iOS notch & modern Android) -->
<header class="lg:hidden sticky top-0 z-40 flex items-center justify-between px-4 py-3 bg-panel/90 backdrop-blur-md border-b border-line shadow-xs" style="padding-top:max(0.75rem, env(safe-area-inset-top));">
    <div class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-acc to-amber-600 flex items-center justify-center text-white shadow-sm shrink-0">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
            </svg>
        </div>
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
