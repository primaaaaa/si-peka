<!-- ============ VIEW: TITIK & KEDARURATAN ============ -->
<section id="v-titik-pantau" class="view space-y-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
                Titik Pantau Saluran PHB & Kedaruratan
            </h1>
            <p class="text-xs sm:text-sm text-mut mt-1">
                Pantau status kedaruratan volume tumpukan sampah pada saluran badan air di Jakarta. Total titik terdaftar: <span class="font-bold text-ink" id="totalSpotsCount">{{ $totalSpots }} titik</span>.
            </p>
        </div>

        <!-- Tab Switcher & Tombol Tambah Titik -->
        <div class="flex flex-wrap items-center gap-3 shrink-0 self-start md:self-auto">
            <div class="inline-flex items-center gap-1.5 p-1.5 rounded-2xl bg-panel border border-line select-none shadow-subtle" role="tablist" aria-label="Mode tampilan titik kedaruratan">
                <button type="button" onclick="switchSpotTab('list')" role="tab" aria-selected="true" class="spot-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all duration-200 whitespace-nowrap active:scale-95 bg-acc text-white shadow-md shadow-acc/25" data-spot-tab="list">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                    <span>Daftar Titik</span>
                </button>
                <button type="button" onclick="switchSpotTab('map')" role="tab" aria-selected="false" class="spot-tab-btn inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold transition-all duration-200 whitespace-nowrap active:scale-95 bg-surface/70 text-mut border border-line/60 hover:bg-surface hover:text-ink hover:border-line" data-spot-tab="map">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
                    <span>Peta Kedaruratan</span>
                </button>
            </div>

            <button type="button" onclick="openModal('modalTambahPantau')" class="px-4 py-2.5 rounded-2xl bg-acc hover:bg-acc/90 text-white font-bold text-xs sm:text-sm shadow-md shadow-acc/20 flex items-center gap-2 transition active:scale-95 shrink-0">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Titik Pantau
            </button>
        </div>
    </div>

    <!-- TAB 1: DAFTAR TITIK PANTAU -->
    <div id="spotTabList" class="space-y-6">
    <!-- Filter & Pencarian Titik Lokasi (Statis dalam flow agar scroll mulus tanpa ngadet) -->
    <div id="spotListFilterCard" class="p-4 sm:p-5 rounded-3xl bg-panel border border-line shadow-subtle space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative w-full sm:w-96">
                <svg class="absolute left-3.5 top-3 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="searchSpotInput" oninput="filterSpotCards(this.value)" placeholder="Cari nama kali, saluran PHB, atau kelurahan..." class="w-full pl-10 pr-4 py-2 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
            </div>

            <div class="text-xs text-mut font-medium flex items-center gap-2 self-start sm:self-auto">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface border border-line">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span>Monitoring <strong class="text-ink font-bold">{{ $totalSpots }} Titik</strong></span>
                </span>
            </div>
        </div>

        <div class="pt-3 border-t border-line/60 flex flex-wrap items-center gap-2 select-none">
            <span class="text-xs font-bold text-mut mr-1">Filter Wilayah:</span>
            <button type="button" onclick="filterByWilayah('SEMUA')" class="spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold bg-acc text-white border border-acc shadow-2xs transition active:scale-95 whitespace-nowrap" data-wil="SEMUA">Semua Wilayah</button>
            <button type="button" onclick="filterByWilayah('JAKARTA PUSAT')" class="spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition active:scale-95 whitespace-nowrap" data-wil="JAKARTA PUSAT">Jakarta Pusat</button>
            <button type="button" onclick="filterByWilayah('JAKARTA UTARA')" class="spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition active:scale-95 whitespace-nowrap" data-wil="JAKARTA UTARA">Jakarta Utara</button>
            <button type="button" onclick="filterByWilayah('JAKARTA BARAT')" class="spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition active:scale-95 whitespace-nowrap" data-wil="JAKARTA BARAT">Jakarta Barat</button>
            <button type="button" onclick="filterByWilayah('JAKARTA SELATAN')" class="spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition active:scale-95 whitespace-nowrap" data-wil="JAKARTA SELATAN">Jakarta Selatan</button>
            <button type="button" onclick="filterByWilayah('JAKARTA TIMUR')" class="spot-filter-chip px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition active:scale-95 whitespace-nowrap" data-wil="JAKARTA TIMUR">Jakarta Timur</button>
        </div>
    </div>

    <!-- Floating Bar Tab + Pencarian + Filter Daftar Titik (Solid bg-[#FBFCFA], bebas ngadet) -->
    <div id="spotListFloatingOverlay" class="hidden fixed top-[70px] lg:top-3 inset-x-0 lg:left-64 z-[35] px-4 sm:px-6 lg:px-10 pointer-events-none">
        <div class="max-w-[1320px] mx-auto pointer-events-auto">
            <div class="rounded-2xl bg-[#FBFCFA] border border-line shadow-xl px-3.5 sm:px-4 py-2.5 space-y-2.5">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5">
                    <div class="flex items-center gap-2 flex-wrap">
                        <!-- Switch Tab -->
                        <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-surface border border-line select-none" role="tablist" aria-label="Mode tampilan titik kedaruratan">
                            <button type="button" onclick="switchSpotTab('list')" role="tab" aria-selected="true" class="spot-tab-btn inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap bg-acc text-white shadow-sm" data-spot-tab="list">
                                <span>Daftar Titik</span>
                            </button>
                            <button type="button" onclick="switchSpotTab('map')" role="tab" aria-selected="false" class="spot-tab-btn inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap bg-surface text-mut hover:text-ink" data-spot-tab="map">
                                <span>Peta Kedaruratan</span>
                            </button>
                        </div>

                        <span id="spotListFilterSummaryWil" class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-surface text-ink border border-line">Semua Wilayah</span>
                    </div>

                    <div class="flex items-center gap-2 flex-1 md:max-w-md justify-end">
                        <div class="relative flex-1">
                            <svg class="absolute left-3 top-2 w-3.5 h-3.5 text-mut pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            <input type="text" id="searchSpotInputFloat" oninput="filterSpotCards(this.value)" placeholder="Cari nama kali, PHB, kelurahan..."
                                class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc outline-none">
                        </div>
                        <button type="button" id="btnToggleSpotListFilter" onclick="toggleSpotListFilterExpand()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-acc hover:bg-acc/90 text-white font-bold text-xs transition shrink-0">
                            <span id="btnToggleSpotListFilterLabel">Filter</span>
                            <svg id="btnToggleSpotListFilterIcon" class="w-3.5 h-3.5 transition-transform duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>
                </div>

                <!-- Expanded Wilayah Chips Inside Solid Floating Card -->
                <div id="spotListFloatingExpanded" class="hidden pt-2.5 border-t border-line flex flex-wrap items-center gap-1.5 select-none">
                    <span class="text-xs font-bold text-mut mr-1">Wilayah:</span>
                    <button type="button" onclick="filterByWilayah('SEMUA')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-bold bg-acc text-white border border-acc transition whitespace-nowrap" data-wil="SEMUA">Semua</button>
                    <button type="button" onclick="filterByWilayah('JAKARTA PUSAT')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition whitespace-nowrap" data-wil="JAKARTA PUSAT">Pusat</button>
                    <button type="button" onclick="filterByWilayah('JAKARTA UTARA')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition whitespace-nowrap" data-wil="JAKARTA UTARA">Utara</button>
                    <button type="button" onclick="filterByWilayah('JAKARTA BARAT')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition whitespace-nowrap" data-wil="JAKARTA BARAT">Barat</button>
                    <button type="button" onclick="filterByWilayah('JAKARTA SELATAN')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition whitespace-nowrap" data-wil="JAKARTA SELATAN">Selatan</button>
                    <button type="button" onclick="filterByWilayah('JAKARTA TIMUR')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink transition whitespace-nowrap" data-wil="JAKARTA TIMUR">Timur</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Grid Kartu Titik Lokasi dengan Status Kedaruratan -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5" id="spotCardsGrid">
        @foreach($sampleSpots as $spot)
            @php
                $statusKedaruratan = $spot->ml_status ?? 'normal';
                $statusLabel = match($statusKedaruratan) {
                    'siaga' => 'Siaga Lonjakan',
                    'waspada' => 'Waspada',
                    default => 'Normal',
                };
                $prediksiBesok = $spot->ml_prediksi_m3 ?? 1.1;
                $kebutuhanTruk = $spot->ml_truk ?? max(1, (int) ceil($prediksiBesok / 16));
                $bebanPersen = $spot->ml_beban_persen ?? 28;
            @endphp
            <div class="spot-card card-lift rounded-3xl bg-panel border border-line p-5 sm:p-6 flex flex-col justify-between shadow-subtle"
                 data-name="{{ strtolower($spot->lps) }}"
                 data-wil="{{ strtoupper($spot->wilayah_grup) }}"
                 data-kec="{{ strtolower($spot->kec ?? '') }}">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <span class="text-[11px] font-bold text-mut px-2.5 py-1 rounded-lg bg-surface border border-line font-mono">
                            #{{ $spot->id_spot }} · {{ $spot->kec ?? $spot->wilayah_grup }}
                        </span>
                        <x-badge :variant="$statusKedaruratan" :dot="false">
                            {{ $statusLabel }}
                        </x-badge>
                    </div>

                    <h3 class="font-head font-extrabold text-base text-ink mb-1 line-clamp-1 tracking-tight" title="{{ $spot->lps }}">
                        {{ $spot->lps }}
                    </h3>
                    <p class="text-xs text-mut mb-4 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-mut shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span class="truncate">{{ $spot->kel }}, {{ $spot->kab }}</span>
                    </p>

                    <!-- Indikator Metrik Prediksi Titik -->
                    <div class="p-3.5 rounded-2xl bg-surface border border-line text-xs mb-4 space-y-2.5">
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <span class="text-mut text-[10px] block font-medium">Prediksi Sampah:</span>
                                <span class="font-extrabold text-ink num text-sm">{{ $prediksiBesok }} m³</span>
                            </div>
                            <div>
                                <span class="text-mut text-[10px] block font-medium">Armada Truk:</span>
                                <span class="font-extrabold text-ink num text-sm">{{ $kebutuhanTruk }} unit</span>
                            </div>
                        </div>
                        <!-- Beban Kapasitas Aliran -->
                        <div>
                            <div class="flex justify-between items-center text-[10px] text-mut mb-1 font-semibold">
                                <span>Beban Kapasitas Aliran</span>
                                <span class="{{ $statusKedaruratan === 'siaga' ? 'text-acc font-bold' : ($statusKedaruratan === 'waspada' ? 'text-amber-500 font-bold' : 'text-emerald-600') }}">
                                    {{ $bebanPersen }}% ({{ $statusKedaruratan === 'siaga' ? 'Tinggi' : ($statusKedaruratan === 'waspada' ? 'Sedang' : 'Lancar') }})
                                </span>
                            </div>
                            <div class="w-full bg-line/60 h-1.5 rounded-full overflow-hidden">
                                <div class="h-full rounded-full transition-all duration-500 {{ $statusKedaruratan === 'siaga' ? 'bg-acc' : ($statusKedaruratan === 'waspada' ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $bebanPersen }}%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                @php
                    $rawKoord = $spot->nama_koordinator ?? 'Tim UPK BA';
                    $splitKoord = preg_split('/[-|–]|(?:\bno\s*tlp\b)/i', $rawKoord);
                    $cleanKoordName = trim($splitKoord[0]);
                    if (empty($cleanKoordName) || in_array(strtolower($cleanKoordName), ['tidak ada', 'null', '-'])) {
                        $cleanKoordName = 'Tim UPK BA';
                    } else {
                        $cleanKoordName = ucwords(strtolower($cleanKoordName));
                    }
                    $initialKoord = strtoupper(substr($cleanKoordName, 0, 1));
                @endphp
                <div class="pt-3.5 border-t border-line flex items-center justify-between gap-2.5 text-xs">
                    <div class="flex items-center gap-2 min-w-0" title="Koordinator: {{ $rawKoord }}">
                        <div class="w-7 h-7 rounded-full bg-acc/10 text-acc flex items-center justify-center font-bold text-[11px] shrink-0 border border-acc/20 shadow-2xs">
                            {{ $initialKoord }}
                        </div>
                        <div class="min-w-0">
                            <span class="text-[10px] text-mut block font-semibold leading-none">Koordinator</span>
                            <span class="text-ink font-bold text-xs truncate block mt-0.5 max-w-[130px] sm:max-w-[150px]">
                                {{ $cleanKoordName }}
                            </span>
                        </div>
                    </div>
                    <button type="button"
                        onclick="triggerCekSpot(this)"
                        data-name="{{ htmlspecialchars($spot->lps, ENT_QUOTES) }}"
                        data-status-label="{{ htmlspecialchars($statusLabel, ENT_QUOTES) }}"
                        data-status-kedaruratan="{{ htmlspecialchars($statusKedaruratan, ENT_QUOTES) }}"
                        data-volume="{{ htmlspecialchars($prediksiBesok, ENT_QUOTES) }}"
                        data-truk="{{ htmlspecialchars($kebutuhanTruk, ENT_QUOTES) }}"
                        data-lat="{{ $spot->lat }}"
                        data-lng="{{ $spot->lng }}"
                        data-koord="{{ htmlspecialchars($rawKoord, ENT_QUOTES) }}"
                        class="shrink-0 px-3 py-1.5 rounded-xl bg-acc/10 hover:bg-acc text-acc hover:text-white font-bold text-xs transition-all active:scale-95 flex items-center gap-1.5 shadow-2xs">
                        <span>Detail</span>
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Lazy Loading Sentinel (Auto Scroll Trigger) -->
    <div id="spotLazySentinel" class="h-4 w-full pointer-events-none opacity-0"></div>

    <!-- Kontrol Pagination Titik Pantau -->
    <div id="spotPaginationBar" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-1">
        <span class="text-xs text-mut font-medium" id="spotPaginationInfo">
            Menampilkan {{ $sampleSpots->count() }} dari {{ $totalSpots }} titik
        </span>
        <div class="flex items-center gap-2">
            <button type="button" id="btnLoadMoreSpots" onclick="loadMoreSpots()" class="px-4 py-2 rounded-2xl bg-panel border border-line hover:border-acc text-ink hover:text-acc font-bold text-xs transition active:scale-95 shadow-2xs">
                Muat 24 Titik Lagi
            </button>
            <button type="button" id="btnShowAllSpots" onclick="loadAllSpots()" class="px-4 py-2 rounded-2xl bg-surface border border-line hover:border-ink text-mut hover:text-ink font-bold text-xs transition active:scale-95">
                Tampilkan Semua
            </button>
        </div>
    </div>
    </div>

    <!-- TAB 2: PETA KEDARURATAN -->
    <div id="spotTabMap" class="hidden space-y-5">
        <!-- Panel Filter Peta Kedaruratan (Statis dalam flow agar scroll mulus tanpa ngadet) -->
        <div id="mapFilterCard" class="p-4 sm:p-5 rounded-3xl bg-panel border border-line shadow-subtle space-y-3.5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2 select-none">
                    <span class="text-xs font-bold text-mut mr-1">Filter Status Peta:</span>
                    <button type="button" onclick="filterMapByStatus('darurat')" class="spot-map-status-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-acc text-white border border-acc shadow-2xs transition active:scale-95 whitespace-nowrap" data-map-status="darurat">
                        Darurat (Siaga)
                    </button>
                    <button type="button" onclick="filterMapByStatus('siaga_waspada')" class="spot-map-status-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-status="siaga_waspada">
                        Siaga &amp; Waspada
                    </button>
                    <button type="button" onclick="filterMapByStatus('semua')" class="spot-map-status-btn px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-status="semua">
                        Semua Titik
                    </button>
                </div>

                <div class="text-xs text-mut font-medium flex items-center gap-2 self-start sm:self-auto">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-surface border border-line">
                        <span class="w-2 h-2 rounded-full bg-[#DC2626]"></span>
                        <span>Menampilkan <strong class="text-ink font-bold" id="mapSpotsCount">0</strong> titik</span>
                    </span>
                </div>
            </div>

            <!-- Filter Badges Berdasarkan Kabupaten / Kota Administrasi -->
            <div class="pt-3 border-t border-line/60 flex flex-wrap items-center gap-2 select-none">
                <span class="text-xs font-bold text-mut mr-1">Filter Kabupaten:</span>
                <button type="button" onclick="filterMapByKabupaten('SEMUA')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-acc text-white border border-acc shadow-2xs transition active:scale-95 whitespace-nowrap" data-map-kab="SEMUA">
                    <span>Semua Wilayah</span>
                    <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white">-</span>
                </button>
                <button type="button" onclick="filterMapByKabupaten('JAKARTA PUSAT')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA PUSAT">
                    <span class="map-kab-dot w-2.5 h-2.5 rounded-full shrink-0" style="background:#2563EB"></span>
                    <span>Jakarta Pusat</span>
                    <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                </button>
                <button type="button" onclick="filterMapByKabupaten('JAKARTA UTARA')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA UTARA">
                    <span class="map-kab-dot w-2.5 h-2.5 rounded-full shrink-0" style="background:#0D9488"></span>
                    <span>Jakarta Utara</span>
                    <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                </button>
                <button type="button" onclick="filterMapByKabupaten('JAKARTA BARAT')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA BARAT">
                    <span class="map-kab-dot w-2.5 h-2.5 rounded-full shrink-0" style="background:#9333EA"></span>
                    <span>Jakarta Barat</span>
                    <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                </button>
                <button type="button" onclick="filterMapByKabupaten('JAKARTA SELATAN')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA SELATAN">
                    <span class="map-kab-dot w-2.5 h-2.5 rounded-full shrink-0" style="background:#DB2777"></span>
                    <span>Jakarta Selatan</span>
                    <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                </button>
                <button type="button" onclick="filterMapByKabupaten('JAKARTA TIMUR')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA TIMUR">
                    <span class="map-kab-dot w-2.5 h-2.5 rounded-full shrink-0" style="background:#92400E"></span>
                    <span>Jakarta Timur</span>
                    <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                </button>
            </div>
        </div>

        <!-- Floating Filter Bar Overlay (Fixed solid bg-[#FBFCFA], tanpa glassmorphism & tanpa ngadet) -->
        <div id="mapFilterFloatingOverlay" class="hidden fixed top-[70px] lg:top-3 inset-x-0 lg:left-64 z-[35] px-4 sm:px-6 lg:px-10 pointer-events-none">
            <div class="max-w-[1320px] mx-auto pointer-events-auto">
                <div class="rounded-2xl bg-[#FBFCFA] border border-line shadow-xl px-4 py-2.5">
                    <div class="flex items-center justify-between gap-2.5 flex-wrap">
                        <div class="flex items-center gap-2 flex-wrap min-w-0">
                            <!-- Switch Tab -->
                            <div class="inline-flex items-center gap-1 p-1 rounded-xl bg-surface border border-line select-none" role="tablist" aria-label="Mode tampilan titik kedaruratan">
                                <button type="button" onclick="switchSpotTab('list')" role="tab" aria-selected="false" class="spot-tab-btn inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap bg-surface text-mut hover:text-ink" data-spot-tab="list">
                                    <span>Daftar Titik</span>
                                </button>
                                <button type="button" onclick="switchSpotTab('map')" role="tab" aria-selected="true" class="spot-tab-btn inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg text-xs font-bold transition whitespace-nowrap bg-acc text-white shadow-sm" data-spot-tab="map">
                                    <span>Peta Kedaruratan</span>
                                </button>
                            </div>
                            <span id="mapFilterSummaryStatus" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-acc/12 text-acc border border-acc/25">Darurat (Siaga)</span>
                            <span id="mapFilterSummaryKab" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-surface text-ink border border-line">Semua Wilayah</span>
                            <span id="mapFilterSummaryCount" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-surface text-mut border border-line num">0 titik</span>
                        </div>

                        <button type="button" id="btnToggleMapFilterExpand" onclick="toggleMapFilterExpand()" class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-acc hover:bg-acc/90 text-white font-bold text-xs shadow-sm shadow-acc/20 transition active:scale-95 shrink-0">
                            <span id="btnToggleMapFilterExpandLabel">Buka Filter</span>
                            <svg id="btnToggleMapFilterExpandIcon" class="w-3.5 h-3.5 transition-transform duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                    </div>

                    <!-- Expanded Filter Inside Solid Floating Card -->
                    <div id="mapFilterFloatingExpanded" class="hidden pt-3 mt-2.5 border-t border-line space-y-2.5">
                        <div class="flex flex-wrap items-center gap-2 select-none">
                            <span class="text-xs font-bold text-mut mr-1">Status:</span>
                            <button type="button" onclick="filterMapByStatus('darurat')" class="spot-map-status-btn px-3 py-1 rounded-full text-xs font-bold bg-acc text-white border border-acc transition active:scale-95 whitespace-nowrap" data-map-status="darurat">Darurat (Siaga)</button>
                            <button type="button" onclick="filterMapByStatus('siaga_waspada')" class="spot-map-status-btn px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-status="siaga_waspada">Siaga &amp; Waspada</button>
                            <button type="button" onclick="filterMapByStatus('semua')" class="spot-map-status-btn px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-status="semua">Semua Titik</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-1.5 select-none">
                            <span class="text-xs font-bold text-mut mr-1">Kabupaten:</span>
                            <button type="button" onclick="filterMapByKabupaten('SEMUA')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-acc text-white border border-acc transition active:scale-95 whitespace-nowrap" data-map-kab="SEMUA">
                                <span>Semua</span>
                                <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-white/20 text-white">-</span>
                            </button>
                            <button type="button" onclick="filterMapByKabupaten('JAKARTA PUSAT')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA PUSAT">
                                <span class="map-kab-dot w-2 h-2 rounded-full shrink-0" style="background:#2563EB"></span>
                                <span>Pusat</span>
                                <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                            </button>
                            <button type="button" onclick="filterMapByKabupaten('JAKARTA UTARA')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA UTARA">
                                <span class="map-kab-dot w-2 h-2 rounded-full shrink-0" style="background:#0D9488"></span>
                                <span>Utara</span>
                                <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                            </button>
                            <button type="button" onclick="filterMapByKabupaten('JAKARTA BARAT')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA BARAT">
                                <span class="map-kab-dot w-2 h-2 rounded-full shrink-0" style="background:#9333EA"></span>
                                <span>Barat</span>
                                <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                            </button>
                            <button type="button" onclick="filterMapByKabupaten('JAKARTA SELATAN')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA SELATAN">
                                <span class="map-kab-dot w-2 h-2 rounded-full shrink-0" style="background:#DB2777"></span>
                                <span>Selatan</span>
                                <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                            </button>
                            <button type="button" onclick="filterMapByKabupaten('JAKARTA TIMUR')" class="spot-map-kab-badge inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-surface text-mut border border-line hover:border-ink hover:text-ink transition active:scale-95 whitespace-nowrap" data-map-kab="JAKARTA TIMUR">
                                <span class="map-kab-dot w-2 h-2 rounded-full shrink-0" style="background:#92400E"></span>
                                <span>Timur</span>
                                <span class="map-kab-count px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-ink/10 text-ink">-</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kontainer Peta GIS Leaflet -->
        <div class="rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
            <div class="kedaruratan-map-wrap relative z-0 isolate">
                <div id="kedaruratanMap" class="w-full h-[460px] sm:h-[560px] bg-surface" aria-label="Peta sebaran titik kedaruratan sampah DKI Jakarta"></div>

                <!-- Overlay Loading Peta -->
                <div id="kedaruratanMapLoading" class="hidden absolute inset-0 z-[500] bg-panel/85 flex flex-col items-center justify-center gap-3 text-xs sm:text-sm text-mut font-semibold">
                    <svg class="w-7 h-7 animate-spin text-acc" viewBox="0 0 24 24" fill="none" stroke="currentColor">
                        <circle cx="12" cy="12" r="10" stroke-width="4" class="opacity-25"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                    </svg>
                    <span>Memuat koordinat titik kedaruratan...</span>
                </div>

                <!-- Banner Non-Blocking Jika Filter Menghasilkan 0 Titik -->
                <div id="kedaruratanMapEmpty" class="hidden pointer-events-none absolute bottom-4 left-1/2 -translate-x-1/2 z-[450] px-4 py-2 rounded-2xl bg-panel/95 border border-line shadow-lg text-center max-w-[90%]">
                    <span class="text-xs font-bold text-ink block">0 titik pantau yang sesuai filter pada wilayah ini</span>
                    <span class="text-[11px] text-mut">Area batas administrasi tetap dapat di-hover untuk melihat detail daerah.</span>
                </div>
            </div>

            <!-- Footer Legenda & Kontrol Peta -->
            <div class="px-4 sm:px-6 py-3.5 border-t border-line bg-surface/40 space-y-2.5 text-xs">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-1.5 font-semibold text-ink">
                            <span class="w-3 h-3 rounded-full bg-[#DC2626] ring-2 ring-[#DC2626]/30 shrink-0"></span>
                            <span>Siaga Lonjakan (Darurat ≥ 2,2 m³)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-mut">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#EAB308] shrink-0"></span>
                            <span>Waspada (1,5 – 2,19 m³)</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5 font-medium text-mut">
                            <span class="w-2.5 h-2.5 rounded-full bg-[#16A34A] shrink-0"></span>
                            <span>Normal (&lt; 1,5 m³)</span>
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" id="btnToggleBoundaries" onclick="toggleMapBoundaries()" class="px-3 py-1.5 rounded-xl bg-acc/10 border border-acc/30 text-acc text-xs font-bold transition active:scale-95">
                            Batas Wilayah: Aktif
                        </button>
                        <button type="button" onclick="resetKedaruratanMapView()" class="px-3 py-1.5 rounded-xl bg-panel border border-line hover:border-acc text-xs font-bold text-ink hover:text-acc transition active:scale-95">
                            Reset Zoom DKI
                        </button>
                    </div>
                </div>

                <!-- Legenda Warna Batas Wilayah Kabupaten/Kota -->
                <div class="pt-2.5 border-t border-line/60 flex flex-wrap items-center gap-x-4 gap-y-1.5 text-[11px] text-mut">
                    <span class="font-bold text-ink">Warna Batas Wilayah:</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs border" style="background:rgba(37,99,235,0.28);border-color:#2563EB"></span>Jakarta Pusat</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs border" style="background:rgba(13,148,136,0.28);border-color:#0D9488"></span>Jakarta Utara</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs border" style="background:rgba(147,51,234,0.28);border-color:#9333EA"></span>Jakarta Barat</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs border" style="background:rgba(219,39,119,0.28);border-color:#DB2777"></span>Jakarta Selatan</span>
                    <span class="inline-flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs border" style="background:rgba(146,64,14,0.28);border-color:#92400E"></span>Jakarta Timur</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah Titik Pantau -->
    <x-modal id="modalTambahPantau" title="Tambah Titik Lokasi untuk Diprediksi">
        <form id="formTambahTitikPantau" onsubmit="handleTambahTitikPantau(event)" class="space-y-4">
            <div>
                <label for="tambah_spot_id" class="block text-xs font-bold text-ink mb-1.5">Pilih Lokasi Aliran Sungai / LPS</label>
                <select id="tambah_spot_id" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                    <option value="">-- Pilih dari database master titik ({{ $totalSpots }} titik) --</option>
                </select>
            </div>

            <div>
                <label for="tambah_alasan" class="block text-xs font-bold text-ink mb-1.5">Alasan Prioritas Pemantauan</label>
                <select id="tambah_alasan" class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                    <option value="Sering Terjadi Sedimentasi">Sering Terjadi Sedimentasi / Luapan</option>
                    <option value="Jalur Vital Arteri Ibu Kota">Jalur Vital Arteri Ibu Kota</option>
                    <option value="Permintaan Khusus UPK Badan Air">Permintaan Khusus Tim Operasional Lapangan</option>
                </select>
            </div>

            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalTambahPantau')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-xs shadow-sm shadow-acc/20 active:scale-95">
                    Tambahkan Titik
                </button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Cek Status Kedaruratan -->
    <x-modal id="modalDetailKedaruratan" title="Informasi Kedaruratan & Rekomendasi Titik">
        <div class="space-y-4">
            <div class="p-4 rounded-2xl bg-surface border border-line flex items-center justify-between">
                <div>
                    <span class="text-[10px] font-bold text-mut uppercase">Nama Lokasi Aliran</span>
                    <h4 class="font-head font-extrabold text-base text-ink" id="cekNamaTitik">-</h4>
                </div>
                <div id="cekBadgeStatus"></div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="p-3.5 rounded-2xl bg-surface border border-line">
                    <span class="text-mut text-[10px] block font-medium">Prediksi Tumpukan:</span>
                    <span class="font-head font-extrabold text-xl text-ink num" id="cekVolume">0 m³</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-surface border border-line">
                    <span class="text-mut text-[10px] block font-medium">Kebutuhan Armada:</span>
                    <span class="font-head font-extrabold text-xl text-ink num" id="cekTruk">0 Truk</span>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                <div class="p-3.5 rounded-2xl bg-surface border border-line">
                    <span class="text-mut text-[10px] block font-medium mb-1">Koordinat GPS Saluran Air:</span>
                    <span class="font-mono text-ink font-bold" id="cekKoordinat">-6.2088, 106.8456</span>
                </div>
                <div class="p-3.5 rounded-2xl bg-surface border border-line">
                    <span class="text-mut text-[10px] block font-medium mb-1">Koordinator & Kontak Lapangan:</span>
                    <span class="text-ink font-bold truncate block" id="cekKoordinator">Tim UPK BA</span>
                </div>
            </div>

            <div class="p-3.5 rounded-2xl bg-acc/10 border border-acc/20 text-xs text-ink/90 leading-relaxed">
                <strong>Rekomendasi Operasional:</strong> Armada pengangkut dijadwalkan tiba pada shift pagi (07:30 - 11:00 WIB) untuk menghindari penumpukan di pintu air.
            </div>

            <div class="flex justify-end pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalDetailKedaruratan')" class="px-4 py-2 rounded-xl bg-ink text-bg font-bold text-xs">
                    Tutup
                </button>
            </div>
        </div>
    </x-modal>
</section>
