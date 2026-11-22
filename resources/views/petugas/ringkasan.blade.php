<!-- ============ VIEW: RINGKASAN ============ -->
<section id="v-ringkasan" class="view on">
    <!-- Header Hero Ringkasan -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
        <div class="max-w-2xl">
            <p class="text-xs sm:text-sm text-mut mb-1.5" id="heroDate"></p>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink" id="heroH"></h1>
        </div>
        <!-- Chips Pemilihan Wilayah -->
        <div class="flex flex-wrap gap-2" id="chipsR" role="group" aria-label="Pilih wilayah Jakarta"></div>
    </div>

    <!-- KPI Strip (4 Kolom) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 rounded-2xl bg-panel border border-line overflow-hidden mb-6 shadow-sm">
        <x-kpi-card
            label="Terangkut kemarin"
            id="k1"
            value="0"
            unit=" ton"
            class="border-b lg:border-b-0 border-r"
        />
        <x-kpi-card
            label="Prediksi besok"
            id="k2"
            value="0"
            unit=" ton"
            color="text-acc"
            class="border-b lg:border-b-0 lg:border-r"
        />
        <x-kpi-card
            label="Truk dibutuhkan besok"
            id="k3"
            value="0"
            unit=" unit"
            class="border-r"
        />
        <x-kpi-card
            label="Petugas dijadwalkan"
            id="k4"
            value="0"
            unit=" orang"
        />
    </div>

    <!-- Charts Grid: Tren Harian (Aktual vs Prediksi) & Pola Mingguan -->
    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Grafik Utama Volume Harian -->
        <div class="lg:col-span-2 rounded-2xl bg-panel border border-line p-4 sm:p-6 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                <h2 class="font-head font-bold text-base sm:text-lg text-ink">Volume Harian: 30 Hari Terakhir & 7 Hari ke Depan</h2>
                <div class="flex items-center gap-4 text-xs text-mut">
                    <span class="flex items-center gap-1.5"><i class="w-3.5 h-0.5 bg-grn inline-block rounded"></i>Aktual</span>
                    <span class="flex items-center gap-1.5"><i class="w-3.5 h-0 border-t-2 border-dashed border-acc inline-block"></i>Prediksi Model</span>
                </div>
            </div>
            <p class="text-xs sm:text-sm text-mut mb-4">Dalam ton per hari. Area oranye tipis merepresentasikan batas interval kepercayaan prediksi AI.</p>
            <div class="relative" id="chartBox">
                <svg id="chart" viewBox="0 0 720 280" class="w-full h-auto touch-pan-y" role="img" aria-label="Grafik volume sampah aktual dan prediksi"></svg>
                <div id="tip" class="pointer-events-none absolute hidden -translate-x-1/2 rounded-lg bg-ink text-bg text-xs px-3 py-2 shadow-xl whitespace-nowrap z-10 transition-all"></div>
            </div>
        </div>

        <!-- Pola Mingguan Bar Chart -->
        <div class="rounded-2xl bg-panel border border-line p-4 sm:p-6 shadow-sm flex flex-col justify-between">
            <div>
                <h2 class="font-head font-bold text-base sm:text-lg text-ink">Pola Mingguan</h2>
                <p class="text-xs sm:text-sm text-mut mb-6">Rata-rata volume sampah terangkut per hari dalam sepekan.</p>
                <div class="flex items-end justify-between gap-2 h-44" id="week"></div>
            </div>
            <p class="text-xs sm:text-sm mt-5 leading-relaxed text-ink/80 bg-bg p-3 rounded-xl border border-line" id="weekNote"></p>
        </div>
    </div>
</section>
