<!-- ============ VIEW: PREDIKSI SAMPAH ============ -->
<section id="v-prediksi" class="view space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
                Prediksi Volume Sampah & Alokasi Armada
            </h1>
            <p class="text-xs sm:text-sm text-mut mt-1">
                Estimasi hasil model Big Data ({{ $mlMeta['model'] ?? 'LinearRegression' }} {{ $mlMeta['versi_fitur'] ?? 'v2' }}) untuk menentukan kebutuhan armada truk dan personil UPK Badan Air. Asumsi dasar 1 unit truk = 16 m³/hari, 3 personil/truk.
            </p>
        </div>

        <!-- Filter Rentang Waktu (Desain Modern Segmented Tabs dengan Ikon & Indikator Aktif) -->
        <div class="shrink-0 self-start lg:self-auto">
            <div class="inline-flex items-center gap-1.5 p-1.5 rounded-2xl bg-panel border border-line select-none shadow-subtle" role="group" aria-label="Pilih Rentang Waktu">
                <button type="button" onclick="setTimeframe('daily')" class="tf-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 whitespace-nowrap active:scale-95 bg-acc text-white shadow-md shadow-acc/25 on" data-tf="daily">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><rect width="18" height="18" x="3" y="4" rx="2" ry="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                    <span>Harian</span>
                    <span class="tf-badge text-[10px] font-semibold opacity-90 px-1.5 py-0.5 rounded-md bg-white/20">7 Hari</span>
                </button>
                <button type="button" onclick="setTimeframe('weekly')" class="tf-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 whitespace-nowrap active:scale-95 bg-surface/70 text-mut border border-line/60 hover:bg-surface hover:text-ink hover:border-line hover:shadow-2xs" data-tf="weekly">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                    <span>Mingguan</span>
                    <span class="tf-badge text-[10px] font-semibold opacity-75 px-1.5 py-0.5 rounded-md bg-ink/5">4 Pekan</span>
                </button>
                <button type="button" onclick="setTimeframe('monthly')" class="tf-btn inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all duration-200 whitespace-nowrap active:scale-95 bg-surface/70 text-mut border border-line/60 hover:bg-surface hover:text-ink hover:border-line hover:shadow-2xs" data-tf="monthly">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/></svg>
                    <span>Bulanan</span>
                    <span class="tf-badge text-[10px] font-semibold opacity-75 px-1.5 py-0.5 rounded-md bg-ink/5">6 Bulan</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Grafik Visualisasi Tren Prediksi Utama (Interactive Multi-Wilayah & Timeframe) -->
    <div class="rounded-3xl bg-panel border border-line p-5 sm:p-7 shadow-subtle flex flex-col justify-between">
        <div>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-3">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-acc shadow-xs shrink-0"></span>
                        <h2 class="font-head font-extrabold text-lg sm:text-xl text-ink tracking-tight" id="predChartTitle">
                            Grafik Tren Proyeksi Volume Sampah
                        </h2>
                    </div>
                    <p class="text-xs text-mut mt-0.5" id="predChartSubtitle">
                        Proyeksi estimasi volume sampah per wilayah DKI Jakarta berdasarkan model Machine Learning.
                    </p>
                </div>
                
                <!-- Chips Pemilihan / Sorot Wilayah pada Grafik -->
                <div class="flex flex-wrap items-center gap-1.5 select-none" id="predRegionChips" role="group" aria-label="Pilih wilayah untuk sorot grafik"></div>
            </div>

            <!-- SVG Container Grafik Prediksi Interaktif -->
            <div class="relative mt-3" id="predChartBox">
                <svg id="predChartSvg" viewBox="0 0 760 280" class="w-full h-auto touch-pan-y" role="img" aria-label="Grafik tren proyeksi volume sampah"></svg>
                <!-- Floating Interactive Tooltip -->
                <div id="predTip" class="chart-tooltip pointer-events-none absolute hidden -translate-x-1/2 rounded-xl bg-[#14211C]/95 backdrop-blur-md text-[#FBFCFA] text-xs px-3.5 py-2.5 shadow-2xl whitespace-nowrap z-20 border border-white/15 transition-all"></div>
            </div>
        </div>

        <!-- Legend & Keterangan Grafik -->
        <div class="pt-4 mt-2 border-t border-line flex flex-wrap items-center justify-between gap-3 text-xs text-mut">
            <div class="flex flex-wrap items-center gap-3.5 text-xs font-semibold" id="predChartLegend">
                <!-- Dynamic legend with colors -->
            </div>
            <div class="flex items-center gap-2 text-[11px] text-mut">
                <span>Klik chip wilayah atau baris tabel di bawah untuk menyorot kurva spesifik.</span>
            </div>
        </div>
    </div>

    <!-- Tabel Prediksi per Wilayah Kota Administrasi -->
    <div class="rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[760px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-surface/50">
                    <tr>
                        <th class="p-4 font-bold">Wilayah Kota</th>
                        <th class="p-4 font-bold">Tren Prediksi</th>
                        <th class="p-4 font-bold text-right" id="thAvg">Rata-rata (m³/hari)</th>
                        <th class="p-4 font-bold text-right">Perubahan</th>
                        <th class="p-4 font-bold text-right">Kebutuhan Truk</th>
                        <th class="p-4 font-bold text-right">Petugas UPK</th>
                        <th class="p-4 font-bold">Status Kedaruratan</th>
                    </tr>
                </thead>
                <tbody id="tbodyPrediksi">
                    <!-- Dynamic rendering via JavaScript drawP() -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kotak Analisis & Rekomendasi Resource Model -->
    <div class="grid sm:grid-cols-3 gap-5" id="recsPrediksi">
        <!-- Dynamic rendering via drawP() -->
    </div>
</section>
