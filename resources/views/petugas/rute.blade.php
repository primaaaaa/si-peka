<!-- ============ VIEW: RUTE PENGANGKUTAN ============ -->
<section id="v-rute" class="view space-y-6">
    <div class="max-w-2xl">
        <div class="flex items-center gap-2 mb-2">
            <span class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 border border-emerald-500/20 uppercase tracking-wide">
                Logistik & Disposisi
            </span>
            <span class="text-xs text-mut">Jalur Armada DKI Jakarta</span>
        </div>
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
            Rute Pengangkutan Armada ke TPST Bantargebang
        </h1>
        <p class="text-xs sm:text-sm text-mut mt-1">
            Visualisasi skematik urutan titik lokasi aliran sungai yang dikunjungi truk pengangkut dari wilayah asal menuju tempat pemrosesan akhir TPST Bantargebang.
        </p>
    </div>

    <!-- Filter Wilayah Rute -->
    <div class="flex flex-wrap gap-1.5 sm:gap-2" id="chipsM" role="group" aria-label="Pilih wilayah rute"></div>

    <div class="grid lg:grid-cols-5 gap-6">
        <!-- Peta Skematik Rute DKI Jakarta dengan Animasi Truk -->
        <div class="lg:col-span-3 rounded-3xl bg-panel border border-line p-4 sm:p-6 shadow-subtle flex flex-col justify-between">
            <div class="flex items-center justify-between mb-3 px-1">
                <span class="text-xs font-bold text-mut uppercase tracking-wider">Visualisasi Peta Skematik Jalur</span>
                <span class="text-xs text-emerald-600 font-bold flex items-center gap-2 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    Truk Bergerak
                </span>
            </div>
            
            <div class="p-2 sm:p-4 rounded-2xl bg-surface/60 border border-line flex items-center justify-center overflow-hidden">
                <svg id="map" viewBox="0 0 620 390" class="w-full h-auto" role="img" aria-label="Peta skematik rute pengangkutan sampah DKI Jakarta"></svg>
            </div>

            <div class="mt-4 pt-3 border-t border-line flex items-center justify-between text-xs text-mut">
                <span>Indikator titik: 1 - 4 urutan pengambilan sampah</span>
                <span class="font-semibold text-ink">Titik akhir: TPST Bantargebang</span>
            </div>
        </div>

        <!-- Timeline Perjalanan LPS & Jadwal Tiba -->
        <div class="lg:col-span-2 rounded-3xl bg-panel border border-line p-5 sm:p-7 shadow-subtle flex flex-col justify-between">
            <div>
                <div class="flex items-baseline justify-between mb-5 pb-3 border-b border-line">
                    <h2 class="font-head font-extrabold text-xl text-ink tracking-tight" id="routeT">-</h2>
                    <span class="text-xs font-bold text-mut num" id="routeS">-</span>
                </div>
                <ol class="relative space-y-4" id="stops"></ol>
            </div>
            
            <div class="mt-6 p-4 rounded-2xl bg-surface border border-line text-xs text-mut leading-relaxed">
                Estimasi ritase didasarkan pada kapasitas muat bak truk konveksi 16 ton dengan kecepatan tempuh rata-rata arteri Jakarta.
            </div>
        </div>
    </div>
</section>
