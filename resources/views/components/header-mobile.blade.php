<!-- Header mobile -->
<header class="lg:hidden sticky top-0 z-20 flex items-center justify-between px-4 py-3 bg-panel/90 backdrop-blur border-b border-line" style="padding-top:calc(.75rem + env(safe-area-inset-top,0px));margin-top:calc(-1*env(safe-area-inset-top,0px))">
    <div class="flex items-center gap-2.5">
        <svg width="28" height="28" viewBox="0 0 34 34" aria-hidden="true">
            <rect width="34" height="34" rx="9" fill="var(--acc)"/>
            <path d="M7 20h13v-8h-9l-4 4zM20 14h5l3 4v2h-8z" fill="#fff"/>
        </svg>
        <div>
            <span class="font-head font-extrabold text-base leading-none text-ink">SiPeka</span>
            <span class="text-[10px] text-mut block" id="mobileRoleBadge">Petugas UPK</span>
        </div>
    </div>

    <div class="flex items-center gap-2">
        <span class="text-xs text-mut num hidden sm:inline" id="todayM"></span>
        <button type="button" onclick="openLoginModal()" class="text-xs px-2.5 py-1 rounded-lg bg-bg border border-line font-medium text-ink flex items-center gap-1.5">
            <span class="w-1.5 h-1.5 rounded-full bg-acc"></span>
            <span id="mobileRoleBtn">Sesi</span>
        </button>
    </div>
</header>
