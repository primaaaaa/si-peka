<!-- ============ VIEW: TITIK & KEDARURATAN ============ -->
<section id="v-titik-pantau" class="view space-y-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-lg bg-emerald-500/10 text-emerald-700 border border-emerald-500/20 tracking-normal">
                    Pemantauan Titik Kali
                </span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
                Titik Pantau Saluran PHB & Kedaruratan
            </h1>
            <p class="text-xs sm:text-sm text-mut mt-1">
                Pantau status kedaruratan volume tumpukan sampah pada saluran badan air di Jakarta. Total titik terdaftar: <span class="font-bold text-ink" id="totalSpotsCount">{{ $totalSpots }} titik</span>.
            </p>
        </div>

        <!-- Tombol Tambah Titik yang Ingin Diprediksi -->
        <button type="button" onclick="openModal('modalTambahPantau')" class="px-4 py-2.5 rounded-2xl bg-acc hover:bg-acc/90 text-white font-bold text-xs sm:text-sm shadow-md shadow-acc/20 flex items-center gap-2 transition active:scale-95 shrink-0">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Titik Pantau
        </button>
    </div>

    <!-- Filter & Pencarian Titik Lokasi (Rapih, Bersih, Tanpa Scrollbar Geser) -->
    <div class="p-4 sm:p-5 rounded-3xl bg-panel border border-line shadow-subtle space-y-3.5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="relative w-full sm:w-96">
                <svg class="absolute left-3.5 top-3 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                <input type="text" id="searchSpotInput" oninput="filterSpotCards()" placeholder="Cari nama kali, saluran PHB, atau kelurahan..." class="w-full pl-10 pr-4 py-2 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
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

    <!-- Modal Tambah Titik Pantau -->
    <x-modal id="modalTambahPantau" title="Tambah Titik Lokasi untuk Diprediksi">
        <form id="formTambahTitikPantau" onsubmit="handleTambahTitikPantau(event)" class="space-y-4">
            <div>
                <label for="tambah_spot_id" class="block text-xs font-bold text-ink mb-1.5">Pilih Lokasi Aliran Sungai / LPS</label>
                <select id="tambah_spot_id" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                    <option value="">-- Pilih dari database master titik (974 titik) --</option>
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
