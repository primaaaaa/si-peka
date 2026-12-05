<!-- ============ VIEW: CEK RUTE KUNJUNGAN ============ -->
<section id="v-cek-rute" class="view space-y-5">
    <div class="max-w-2xl">
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl leading-tight text-ink tracking-tight">
            Cek Rute Kunjungan
        </h1>
        <p class="text-xs sm:text-sm text-mut mt-1">
            Pilih atau cari titik saluran PHB yang akan dikunjungi, lalu klik submit untuk melihat ringkasan status kedaruratannya.
        </p>
    </div>

    <div class="grid lg:grid-cols-12 gap-5 items-start">
        <!-- Panel Pilih & Cari Titik Rute -->
        <div class="lg:col-span-5 rounded-2xl bg-panel border border-line p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-2">
                <h2 class="font-head font-bold text-sm sm:text-base text-ink">Pilih Titik Tujuan</h2>
                <span id="ruteSelectedCounter" class="text-xs font-bold text-acc">0 dipilih</span>
            </div>

            <div class="space-y-2">
                <select id="ruteKotaFilter" onchange="renderCekRuteSpotList()" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc outline-none">
                    <option value="">Semua Kota Jakarta</option>
                    <option value="JAKARTA PUSAT">Jakarta Pusat</option>
                    <option value="JAKARTA UTARA">Jakarta Utara</option>
                    <option value="JAKARTA BARAT">Jakarta Barat</option>
                    <option value="JAKARTA SELATAN">Jakarta Selatan</option>
                    <option value="JAKARTA TIMUR">Jakarta Timur</option>
                </select>

                <div class="relative">
                    <svg class="absolute left-3 top-2.5 w-4 h-4 text-mut pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text" id="ruteSearchInput" oninput="renderCekRuteSpotList()" placeholder="Cari nama kali, PHB, atau kecamatan..."
                        class="w-full pl-9 pr-3 py-2 text-xs sm:text-sm rounded-xl bg-surface border border-line text-ink placeholder:text-mut/70 focus:border-acc focus:ring-1 focus:ring-acc outline-none">
                </div>
            </div>

            <!-- Daftar Pilihan Titik -->
            <div id="ruteSpotList" class="max-h-[210px] overflow-y-auto rounded-xl border border-line bg-surface divide-y divide-line/60">
                <div class="px-4 py-6 text-center text-xs text-mut">Memuat daftar titik...</div>
            </div>

            <!-- Aksi Submit & Reset di Bawah Form -->
            <div class="flex items-center gap-2 pt-0.5">
                <button type="button" id="btnSubmitCekRute" onclick="handleSubmitCekRute()"
                    class="flex-1 py-2.5 px-4 rounded-xl bg-acc hover:bg-acc/90 text-white font-bold text-xs sm:text-sm transition active:scale-[0.99]">
                    Cek Status Rute
                </button>
                <button type="button" id="btnResetCekRute" onclick="resetCekRuteSelection()"
                    class="hidden py-2.5 px-3.5 rounded-xl bg-surface border border-line hover:border-ink text-xs font-bold text-mut hover:text-ink transition">
                    Reset
                </button>
            </div>
        </div>

        <!-- Panel Ringkasan Status Kedaruratan Rute -->
        <div class="lg:col-span-7 rounded-2xl bg-panel border border-line p-4 sm:p-5 space-y-4">
            <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                <div>
                    <h2 class="font-head font-bold text-sm sm:text-base text-ink">Ringkasan Status Kedaruratan</h2>
                    <p id="ruteResultSubtitle" class="text-xs text-mut mt-0.5">Daftar titik yang dipilih akan muncul di sini.</p>
                </div>
            </div>

            <!-- Empty State -->
            <div id="ruteResultEmpty" class="py-10 text-center text-xs sm:text-sm text-mut">
                Pilih minimal 1 titik di sebelah kiri lalu klik <strong class="text-ink">Cek Status Rute</strong>.
            </div>

            <!-- Result Content -->
            <div id="ruteResultContent" class="hidden space-y-4">
                <!-- Ringkasan Angka Sederhana -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                    <div class="p-3 rounded-xl bg-surface border border-line">
                        <span class="text-[11px] text-mut block">Total Titik</span>
                        <span id="ruteSumTotal" class="text-lg font-extrabold text-ink num">0</span>
                    </div>
                    <div class="p-3 rounded-xl bg-surface border border-line">
                        <span class="text-[11px] text-mut block">Siaga Lonjakan</span>
                        <span id="ruteSumSiaga" class="text-lg font-extrabold text-[#DC2626] num">0</span>
                    </div>
                    <div class="p-3 rounded-xl bg-surface border border-line">
                        <span class="text-[11px] text-mut block">Waspada</span>
                        <span id="ruteSumWaspada" class="text-lg font-extrabold text-amber-600 num">0</span>
                    </div>
                    <div class="p-3 rounded-xl bg-surface border border-line">
                        <span class="text-[11px] text-mut block">Est. Volume</span>
                        <span id="ruteSumVolume" class="text-lg font-extrabold text-ink num">0 m³</span>
                    </div>
                </div>

                <!-- Daftar Tempat yang Dipilih (Scrollable) -->
                <div id="ruteResultList" class="max-h-[260px] overflow-y-auto divide-y divide-line border border-line rounded-xl bg-surface"></div>
            </div>
        </div>
    </div>
</section>
