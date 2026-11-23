<!-- ============ VIEW: RUTE PENGANGKUTAN ============ -->
<section id="v-rute" class="view space-y-6">
    <div class="max-w-2xl">
        <div class="flex items-center gap-2 mb-2">
            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-700 border border-emerald-500/20 tracking-normal">
                Rute Armada Pengangkutan
            </span>
            <span class="text-xs text-mut">Tujuan TPST Bantargebang</span>
        </div>
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
            Rute Pengangkutan Armada ke TPST Bantargebang
        </h1>
        <p class="text-xs sm:text-sm text-mut mt-1">
            Visualisasi peta GIS interaktif urutan titik lokasi aliran sungai yang dikunjungi truk pengangkut dari wilayah asal menuju tempat pemrosesan akhir TPST Bantargebang.
        </p>
    </div>

    <!-- Filter Wilayah Rute -->
    <div class="flex flex-wrap gap-1.5 sm:gap-2" id="chipsM" role="group" aria-label="Pilih wilayah rute"></div>

    <div class="grid lg:grid-cols-5 gap-6">
        <!-- Peta GIS Interaktif / Skematik Rute DKI Jakarta -->
        <div class="lg:col-span-3 rounded-3xl bg-panel border border-line p-4 sm:p-6 shadow-subtle flex flex-col justify-between">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-3 px-1">
                <div class="flex items-center gap-2">
                    <span class="text-xs font-bold text-mut uppercase tracking-wider">Tampilan Jalur:</span>
                    <!-- Mode Switch Toggle: GIS vs Skematik -->
                    <div class="inline-flex rounded-xl bg-surface p-0.5 border border-line text-xs font-bold" id="mapModeToggle">
                        <button type="button" id="btnModeGis" onclick="setMapMode('gis')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition active:scale-95 bg-panel text-ink shadow-xs border border-line/60">
                            <svg class="w-3.5 h-3.5 text-acc" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            <span>Peta GIS Armada</span>
                        </button>
                        <button type="button" id="btnModeSchematic" onclick="setMapMode('schematic')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg transition active:scale-95 text-mut hover:text-ink">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                            <span>Skematik</span>
                        </button>
                    </div>
                </div>

                <span class="text-xs text-emerald-600 font-bold flex items-center gap-2 bg-emerald-500/10 px-2.5 py-1 rounded-full border border-emerald-500/20">
                    <span class="relative flex h-2 w-2">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                    </span>
                    Truk Bergerak
                </span>
            </div>
            
            <!-- 1. Peta GIS Interaktif (Leaflet) -->
            <div id="gisMapContainer" class="w-full h-[380px] sm:h-[430px] rounded-2xl overflow-hidden border border-line relative z-0">
                <div id="leafletMap" class="w-full h-full"></div>
            </div>

            <!-- 2. Peta Skematik Vektor (Fallback / Alternatif) -->
            <div id="schematicContainer" class="p-2 sm:p-4 rounded-2xl bg-surface/60 border border-line items-center justify-center overflow-hidden hidden">
                <svg id="map" viewBox="0 0 620 390" class="w-full h-auto" role="img" aria-label="Peta skematik rute pengangkutan sampah DKI Jakarta"></svg>
            </div>

            <div class="mt-4 pt-3 border-t border-line flex flex-wrap items-center justify-between text-xs text-mut gap-2">
                <span id="mapHintText">💡 Klik nomor pin di peta untuk info titik aliran sungai & ritase muatan</span>
                <span class="font-semibold text-ink flex items-center gap-1.5">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-600 inline-block"></span>
                    Titik akhir: TPST Bantargebang
                </span>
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
                Estimasi ritase didasarkan pada kapasitas muat bak truk konveksi 16 ton dengan kecepatan tempuh rata-rata arteri Jakarta menuju TPST Bantargebang.
            </div>
        </div>
    </div>
</section>
