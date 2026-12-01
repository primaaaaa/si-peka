<!-- Header mobile (Optimized for iOS notch & modern Android) -->
<header class="lg:hidden sticky top-0 z-40 flex items-center justify-between px-4 py-3 border-b border-line shadow-xs glass-header-mobile">
    <div class="flex items-center gap-2.5 min-w-0">
        <a href="#ringkasan" onclick="go('ringkasan'); return false;" class="flex items-center px-2 py-1 rounded-xl bg-white/95 border border-line/70 shadow-2xs shrink-0" title="SiPeka — UPK Badan Air Jakarta">
            <img src="{{ asset('img/logo-sipeka-full.png') }}?v={{ file_exists(public_path('img/logo-sipeka-full.png')) ? filemtime(public_path('img/logo-sipeka-full.png')) : time() }}" alt="SiPeka UPK Badan Air Jakarta" class="logo-sipeka h-8 w-auto object-contain">
        </a>
        <span class="hidden xs:inline-block text-[10px] text-mut font-semibold truncate px-2 py-0.5 rounded-full bg-surface border border-line" id="mobileRoleBadge">Petugas Lapangan</span>
    </div>

    <div class="flex items-center gap-2">
        <span class="text-xs text-mut num hidden sm:inline" id="todayM"></span>
        <button type="button" onclick="openLoginModal()" class="text-xs px-2.5 py-1.5 rounded-xl bg-surface border border-line font-bold text-ink hover:border-acc flex items-center gap-1.5 transition active:scale-95 shadow-2xs">
            <span class="w-1.5 h-1.5 rounded-full bg-acc"></span>
            <span id="mobileRoleBtn">Sesi</span>
        </button>
    </div>
</header>
