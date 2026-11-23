<!-- ============ VIEW: RINGKASAN (EXECUTIVE OVERVIEW) ============ -->
<section id="v-ringkasan" class="view on space-y-6">
    <!-- Header Hero Ringkasan -->
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-700 border border-emerald-500/20 tracking-normal">
                    Ringkasan Operasional
                </span>
                <span class="text-xs text-mut" id="heroDate"></span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight" id="heroH">
                Memuat data estimasi sampah DKI Jakarta...
            </h1>
        </div>

        <!-- Chips Pemilihan Wilayah -->
        <div class="flex flex-wrap gap-1.5 sm:gap-2 self-start lg:self-auto" id="chipsR" role="group" aria-label="Pilih wilayah Jakarta"></div>
    </div>

    <!-- KPI Strip (4 Kolom dengan Card Lift & Micro Elevation) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
        <div class="p-4 sm:p-6 border-b sm:border-b-0 border-r border-line flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-mut">Terangkut Kemarin</span>
                <span class="w-7 h-7 rounded-lg bg-surface flex items-center justify-center text-mut text-xs">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20v-6M6 20V10M18 20V4"/></svg>
                </span>
            </div>
            <div>
                <div class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl text-ink num tracking-tight">
                    <span id="k1">0</span>
                    <span class="text-sm font-bold text-mut">m³</span>
                </div>
                <div class="text-[11px] text-mut mt-1">Estimasi baseline kemarin</div>
            </div>
        </div>

        <div class="p-4 sm:p-6 border-b sm:border-b-0 lg:border-r border-line bg-acc/[0.02] flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-acc">Prediksi Besok</span>
                <span class="w-7 h-7 rounded-lg bg-acc/10 flex items-center justify-center text-acc text-xs">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
                </span>
            </div>
            <div>
                <div class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl text-acc num tracking-tight">
                    <span id="k2">0</span>
                    <span class="text-sm font-bold text-acc/80">m³</span>
                </div>
                <div class="text-[11px] text-acc/80 mt-1 font-medium">Model ML (.pkl / .h5)</div>
            </div>
        </div>

        <div class="p-4 sm:p-6 border-r border-line flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-mut">Kebutuhan Truk</span>
                <span class="w-7 h-7 rounded-lg bg-surface flex items-center justify-center text-mut text-xs">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="16" height="10" x="2" y="7" rx="2"/><circle cx="6" cy="19" r="2"/><circle cx="14" cy="19" r="2"/></svg>
                </span>
            </div>
            <div>
                <div class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl text-ink num tracking-tight">
                    <span id="k3">0</span>
                    <span class="text-sm font-bold text-mut">unit</span>
                </div>
                <div class="text-[11px] text-mut mt-1">Armada 16 m³/rit</div>
            </div>
        </div>

        <div class="p-4 sm:p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-2">
                <span class="text-xs font-semibold text-mut">Personil UPK BA</span>
                <span class="w-7 h-7 rounded-lg bg-surface flex items-center justify-center text-mut text-xs">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                </span>
            </div>
            <div>
                <div class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl text-ink num tracking-tight">
                    <span id="k4">0</span>
                    <span class="text-sm font-bold text-mut">orang</span>
                </div>
                <div class="text-[11px] text-mut mt-1">Rotasi 3 kru / armada</div>
            </div>
        </div>
    </div>

    <!-- Charts Grid: Tren Harian (Aktual vs Prediksi) & Pola Mingguan -->
    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Grafik Utama Volume Harian (2 Kolom) -->
        <div class="lg:col-span-2 rounded-3xl bg-panel border border-line p-5 sm:p-7 shadow-subtle flex flex-col justify-between">
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3 mb-2">
                    <div>
                        <h2 class="font-head font-extrabold text-lg sm:text-xl text-ink tracking-tight">
                            Tren Volume Harian: 30 Hari Historis & 7 Hari Prediksi
                        </h2>
                        <p class="text-xs text-mut mt-0.5">
                            Dalam satuan meter kubik (m³) per hari. Area oranye transparan merepresentasikan rentang interval kepercayaan 95%.
                        </p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-semibold">
                        <span class="flex items-center gap-1.5 text-mut">
                            <i class="w-3.5 h-1 bg-emerald-600 rounded-full inline-block"></i>
                            Aktual Lapangan
                        </span>
                        <span class="flex items-center gap-1.5 text-acc">
                            <i class="w-3.5 h-0 border-t-2 border-dashed border-acc inline-block"></i>
                            Prediksi AI
                        </span>
                    </div>
                </div>

                <div class="relative mt-4" id="chartBox">
                    <svg id="chart" viewBox="0 0 720 280" class="w-full h-auto touch-pan-y" role="img" aria-label="Grafik volume sampah aktual dan prediksi"></svg>
                    <!-- Floating Interactive Tooltip -->
                    <div id="tip" class="pointer-events-none absolute hidden -translate-x-1/2 rounded-xl bg-ink/95 backdrop-blur-md text-bg text-xs px-3.5 py-2.5 shadow-2xl whitespace-nowrap z-20 border border-line/20 transition-all"></div>
                </div>
            </div>
            
            <div class="pt-4 border-t border-line flex flex-wrap items-center justify-between gap-2 text-xs text-mut">
                <span id="mlModelFooter">Model aktif: {{ $mlMeta['model'] ?? 'LinearRegression' }} ({{ $mlMeta['versi_fitur'] ?? 'v2' }}) · {{ $mlMeta['model_version'] ?? '-' }}</span>
                <span class="font-semibold text-ink">Format: {{ strtoupper(implode(', ', $mlMeta['available_formats'] ?? ['pkl', 'h5'])) }}</span>
            </div>
        </div>

        <!-- Pola Mingguan Bar Chart (1 Kolom) -->
        <div class="rounded-3xl bg-panel border border-line p-5 sm:p-7 shadow-subtle flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-1">
                    <h2 class="font-head font-extrabold text-lg text-ink tracking-tight">Pola Ritase Mingguan</h2>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-surface text-mut uppercase">7 Hari</span>
                </div>
                <p class="text-xs text-mut mb-6">Distribusi rata-rata volume sampah per hari dalam seminggu.</p>
                <div class="flex items-end justify-between gap-2 h-44 pb-2" id="week"></div>
            </div>
            
            <div class="mt-5 p-3.5 rounded-2xl bg-surface border border-line text-xs leading-relaxed text-ink/80 flex items-start gap-2.5">
                <svg class="w-4 h-4 text-acc shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <p id="weekNote" class="text-[11px] leading-relaxed">Menganalisis pola lonjakan mingguan...</p>
            </div>
        </div>
    </div>
</section>
