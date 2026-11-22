<!-- Sidebar desktop -->
<aside class="hidden lg:flex fixed inset-y-0 left-0 w-64 flex-col justify-between p-5 border-r border-line bg-panel z-30 select-none">
    <div>
        <!-- Logo & Brand -->
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-line">
            <div class="flex items-center gap-3">
                <svg width="36" height="36" viewBox="0 0 34 34" aria-hidden="true" class="shrink-0">
                    <rect width="34" height="34" rx="10" fill="var(--acc)"/>
                    <path d="M7 20h13v-8h-9l-4 4zM20 14h5l3 4v2h-8z" fill="#fff"/>
                    <circle cx="12" cy="23" r="2.4" fill="#fff" stroke="var(--acc)" stroke-width="1.5"/>
                    <circle cx="24" cy="23" r="2.4" fill="#fff" stroke="var(--acc)" stroke-width="1.5"/>
                </svg>
                <div>
                    <div class="font-head font-extrabold text-xl leading-none text-ink">SiPeka</div>
                    <div class="text-[11px] text-mut mt-1">UPK Badan Air Jakarta</div>
                </div>
            </div>
        </div>

        <!-- Role Selector Card (Petugas / Admin) -->
        <div class="p-3 mb-6 rounded-xl bg-bg border border-line flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-lg bg-panel border border-line flex items-center justify-center text-xs font-bold text-ink" id="roleAvatar">
                    BA
                </div>
                <div>
                    <div class="text-xs font-semibold leading-tight text-ink" id="roleLabel">Petugas Lapangan</div>
                    <div class="text-[10px] text-mut" id="roleCode">Petugas UPK BA</div>
                </div>
            </div>
            <button type="button" onclick="openLoginModal()" class="text-xs font-semibold text-acc hover:underline flex items-center gap-1 p-1" title="Ganti Sesi Pengguna">
                Ubah
            </button>
        </div>

        <!-- Navigation (Petugas Section) -->
        <div id="navGroupPetugas" class="space-y-1">
            <div class="px-3 py-1 text-[11px] font-semibold tracking-wider uppercase text-mut">Menu Operasional</div>
            <button data-t="ringkasan" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>
                </svg>
                Ringkasan
            </button>
            <button data-t="prediksi" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/>
                </svg>
                Prediksi Sampah
            </button>
            <button data-t="titik-pantau" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                </svg>
                Titik & Kedaruratan
            </button>
            <button data-t="laporan" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
                </svg>
                Input Laporan
            </button>
            <button data-t="rute" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="6" cy="19" r="3"/><path d="M9 19h8.5a3.5 3.5 0 0 0 0-7h-11a3.5 3.5 0 0 1 0-7H15"/><circle cx="18" cy="5" r="3"/>
                </svg>
                Rute Angkut
            </button>
        </div>

        <!-- Navigation (Admin Section) -->
        <div id="navGroupAdmin" class="space-y-1 hidden">
            <div class="px-3 py-1 text-[11px] font-semibold tracking-wider uppercase text-mut">Manajemen Data (Admin)</div>
            <button data-t="master-lokasi" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="18" height="18" x="3" y="3" rx="2"/><path d="m9 9 6 6m0-6-6 6"/>
                </svg>
                Master Data Titik
            </button>
            <button data-t="data-laporan" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect width="8" height="4" x="8" y="2" rx="1"/>
                </svg>
                Verifikasi Laporan
            </button>
            <button data-t="master-petugas" class="navb w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-sm font-medium text-left">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                </svg>
                Master Petugas UPK
            </button>
        </div>
    </div>

    <!-- Sidebar Footer -->
    <div class="pt-4 border-t border-line text-xs text-mut">
        <div class="flex items-center justify-between mb-1.5">
            <span class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-grn animate-pulse"></span>
                <span class="font-medium text-ink">FastAPI Server</span>
            </span>
            <span class="text-[10px] px-1.5 py-0.5 rounded bg-bg text-mut border border-line">Ready</span>
        </div>
        <p class="text-[11px] text-mut leading-tight">Client: Laravel & TailwindCSS. Server: FastAPI.</p>
    </div>
</aside>
