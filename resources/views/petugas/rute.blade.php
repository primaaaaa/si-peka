<!-- ============ VIEW: RUTE PENGANGKUTAN ============ -->
<section id="v-rute" class="view">
    <div class="mb-6 max-w-2xl">
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
            Rute Pengangkutan Armada ke TPST Bantargebang
        </h1>
        <p class="text-xs sm:text-sm text-mut">
            Urutan titik lokasi penanganan sampah yang dikunjungi truk pengangkut dari wilayah asal menuju tempat pemrosesan akhir TPST Bantargebang.
        </p>
    </div>

    <!-- Filter Wilayah Rute -->
    <div class="flex flex-wrap gap-2 mb-6" id="chipsM" role="group" aria-label="Pilih wilayah rute"></div>

    <div class="grid lg:grid-cols-5 gap-6">
        <!-- Peta Skematik Rute DKI Jakarta dengan Animasi Truk -->
        <div class="lg:col-span-3 rounded-2xl bg-panel border border-line p-3 sm:p-5 shadow-sm">
            <div class="flex items-center justify-between mb-3 px-2">
                <span class="text-xs font-semibold text-mut uppercase tracking-wider">Visualisasi Peta Skematik Jalur</span>
                <span class="text-xs text-grn flex items-center gap-1.5"><i class="w-2 h-2 rounded-full bg-grn animate-pulse"></i>Truk Bergerak</span>
            </div>
            <svg id="map" viewBox="0 0 620 390" class="w-full h-auto" role="img" aria-label="Peta skematik rute pengangkutan sampah DKI Jakarta"></svg>
        </div>

        <!-- Timeline Perjalanan LPS & Jadwal Tiba -->
        <div class="lg:col-span-2 rounded-2xl bg-panel border border-line p-5 sm:p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-baseline justify-between mb-5 pb-3 border-b border-line">
                    <h2 class="font-head font-bold text-lg text-ink" id="routeT">-</h2>
                    <span class="text-xs text-mut num font-semibold" id="routeS">-</span>
                </div>
                <ol class="relative space-y-4" id="stops"></ol>
            </div>
            <div class="mt-6 p-3 rounded-xl bg-bg border border-line text-xs text-mut">
                Estimasi ritase didasarkan pada kapasitas muat bak truk konveksi 16 ton dengan kecepatan tempuh rata-rata arteri Jakarta.
            </div>
        </div>
    </div>
</section>
