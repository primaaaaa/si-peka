<!-- Sidebar desktop -->
<aside class="hidden lg:flex fixed inset-y-0 left-0 w-64 flex-col justify-between p-5 border-r border-line z-30 select-none shadow-sm" style="background:color-mix(in srgb,var(--panel) 86%,transparent);backdrop-filter:blur(16px);-webkit-backdrop-filter:blur(16px)">
    <div>
        <!-- Logo & Brand Header -->
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-line">
            <div class="flex items-center gap-3">
                <span class="logo-sipeka">
                    <svg viewBox="0 0 100 100" fill="none" preserveAspectRatio="none">
                        <rect width="100" height="100" rx="28" fill="url(#sipekaGradSide)"/>
                        <defs>
                            <linearGradient id="sipekaGradSide" x1="0" y1="0" x2="100" y2="100" gradientUnits="userSpaceOnUse">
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
                    <div class="font-head font-extrabold text-xl tracking-tight leading-none text-ink flex items-center gap-1.5">
                        SiPeka
                        <span class="text-[10px] font-bold px-1.5 py-0.5 rounded-full bg-acc/10 text-acc border border-acc/20">v1.0</span>
                    </div>
                    <div class="text-[11px] text-mut mt-1 font-medium">UPK Badan Air Jakarta</div>
                </div>
            </div>
        </div>

        <!-- Role Selector Card (Petugas / Admin) -->
        <div class="p-3 mb-6 rounded-2xl bg-surface border border-line flex items-center justify-between transition-all">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-xl bg-panel border border-line flex items-center justify-center text-xs font-bold text-ink shadow-sm" id="roleAvatar">
                    BA
                </div>
                <div>
                    <div class="text-xs font-bold leading-tight text-ink" id="roleLabel">Petugas Lapangan</div>
                    <div class="text-[10px] text-mut font-medium" id="roleCode">Petugas UPK BA</div>
                </div>
            </div>
            <button type="button" onclick="openLoginModal()" class="text-xs font-bold text-acc hover:text-acc/80 bg-acc/10 px-2 py-1 rounded-lg border border-acc/20 flex items-center gap-1 transition" title="Ganti Sesi Pengguna">
                Ubah
            </button>
        </div>

        <!-- Navigation: Petugas Section -->
        <div id="navGroupPetugas" class="space-y-1">
            <div class="px-3 py-1 text-[10px] font-bold tracking-wider uppercase text-mut">Operasional Lapangan</div>
            
            <button data-t="ringkasan" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>
                </svg>
                Ringkasan
            </button>
            
            <button data-t="prediksi" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                </svg>
                Prediksi Sampah
            </button>
            
            <button data-t="titik-pantau" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                </svg>
                Titik & Kedaruratan
            </button>
            
            <button data-t="laporan" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/>
                </svg>
                Input Laporan
            </button>
            
            <button data-t="rute" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>
                </svg>
                Rute Angkut
            </button>
        </div>

        <!-- Navigation: Admin Section -->
        <div id="navGroupAdmin" class="space-y-1 hidden">
            <div class="px-3 py-1 text-[10px] font-bold tracking-wider uppercase text-acc">Manajemen Data (Admin)</div>
            
            <button data-t="master-lokasi" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 9 6 6m0-6-6 6"/>
                </svg>
                Master Data Titik
            </button>
            
            <button data-t="data-laporan" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="8" y="2" rx="1"/>
                </svg>
                Verifikasi Laporan
            </button>
            
            <button data-t="master-petugas" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="shrink-0">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                Master Petugas UPK
            </button>
        </div>
    </div>

    <!-- Sidebar Footer & FastAPI Server Status Indicator -->
    <div class="pt-4 border-t border-line text-xs">
        <div class="p-3 rounded-2xl bg-surface border border-line">
            <div class="flex items-center justify-between mb-1.5">
                <div class="flex items-center gap-2">
                    <span id="fastApiIndicator" class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    <span class="font-bold text-ink text-[11px]" id="fastApiTitle">FastAPI Backend</span>
                </div>
                <span class="text-[9px] font-bold px-1.5 py-0.5 rounded-full bg-emerald-500/10 text-emerald-600 border border-emerald-500/20" id="fastApiBadge">Ready</span>
            </div>
            <p class="text-[10px] text-mut leading-tight" id="fastApiDesc">Model ML Dandi & FastAPI server auto-detection siap terhubung.</p>
        </div>
    </div>
</aside>
