<!-- ============ VIEW: TITIK & KEDARURATAN (FR05, FR06, FR07, FR08) ============ -->
<section id="v-titik-pantau" class="view">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div class="max-w-2xl">
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
                Titik Pantau Sungai & Saluran PHB
            </h1>
            <p class="text-xs sm:text-sm text-mut">
                Pantau status kedaruratan volume tumpukan sampah pada saluran badan air di Jakarta. Total titik terdaftar: <span class="font-bold text-ink">{{ $totalSpots }} titik</span>.
            </p>
        </div>
        <!-- Tombol Tambah Titik yang Ingin Diprediksi (FR06) -->
        <x-button variant="primary" onclick="openModal('modalTambahPantau')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Titik Pantau
        </x-button>
    </div>

    <!-- Filter & Pencarian Titik Lokasi (FR07) -->
    <div class="p-4 rounded-2xl bg-panel border border-line mb-6 flex flex-col sm:flex-row gap-3 items-center justify-between">
        <div class="relative w-full sm:w-80">
            <svg class="absolute left-3.5 top-3 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="searchSpotInput" oninput="filterSpotCards()" placeholder="Cari nama kali, sungai, atau LPS..." class="w-full pl-10 pr-4 py-2 text-sm rounded-xl bg-bg border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition">
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto overflow-x-auto pb-1 sm:pb-0">
            <button type="button" onclick="filterByWilayah('SEMUA')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold bg-acc text-white border border-acc" data-wil="SEMUA">Semua</button>
            <button type="button" onclick="filterByWilayah('JAKARTA PUSAT')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold bg-bg text-mut border border-line hover:border-ink" data-wil="JAKARTA PUSAT">Pusat</button>
            <button type="button" onclick="filterByWilayah('JAKARTA UTARA')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold bg-bg text-mut border border-line hover:border-ink" data-wil="JAKARTA UTARA">Utara</button>
            <button type="button" onclick="filterByWilayah('JAKARTA BARAT')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold bg-bg text-mut border border-line hover:border-ink" data-wil="JAKARTA BARAT">Barat</button>
            <button type="button" onclick="filterByWilayah('JAKARTA SELATAN')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold bg-bg text-mut border border-line hover:border-ink" data-wil="JAKARTA SELATAN">Selatan</button>
            <button type="button" onclick="filterByWilayah('JAKARTA TIMUR')" class="spot-filter-chip px-3 py-1 rounded-full text-xs font-semibold bg-bg text-mut border border-line hover:border-ink" data-wil="JAKARTA TIMUR">Timur</button>
        </div>
    </div>

    <!-- Grid Kartu Titik Lokasi dengan Status Kedaruratan (FR05, FR08) -->
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4" id="spotCardsGrid">
        @foreach($sampleSpots as $spot)
            @php
                // Tentukan status kedaruratan berdasar ID untuk demonstrasi AI prediction
                $statusKedaruratan = ($spot->id_spot % 7 === 0) ? 'siaga' : (($spot->id_spot % 3 === 0) ? 'waspada' : 'normal');
                $statusLabel = match($statusKedaruratan) {
                    'siaga' => 'Siaga Lonjakan',
                    'waspada' => 'Waspada',
                    default => 'Normal',
                };
                $prediksiBesok = round(12 + (($spot->id_spot * 17) % 35), 1);
                $kebutuhanTruk = ceil($prediksiBesok / 16);
            @endphp
            <div class="spot-card rounded-2xl bg-panel border border-line p-5 flex flex-col justify-between hover:border-ink/40 transition shadow-sm"
                 data-name="{{ strtolower($spot->lps) }}"
                 data-wil="{{ strtoupper($spot->wilayah_grup) }}"
                 data-kec="{{ strtolower($spot->kec ?? '') }}">
                <div>
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <span class="text-[11px] font-bold text-mut px-2 py-0.5 rounded-md bg-bg border border-line">
                            #{{ $spot->id_spot }} · {{ $spot->kec ?? $spot->wilayah_grup }}
                        </span>
                        <x-badge :variant="$statusKedaruratan">
                            {{ $statusLabel }}
                        </x-badge>
                    </div>

                    <h3 class="font-head font-bold text-base text-ink mb-1 line-clamp-1" title="{{ $spot->lps }}">
                        {{ $spot->lps }}
                    </h3>
                    <p class="text-xs text-mut mb-4 flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-mut shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>{{ $spot->kel }}, {{ $spot->kab }}</span>
                    </p>

                    <!-- Indikator Metrik Prediksi Titik -->
                    <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-bg border border-line text-xs mb-4">
                        <div>
                            <span class="text-mut text-[10px] block">Prediksi Sampah:</span>
                            <span class="font-bold text-ink num text-sm">{{ $prediksiBesok }} ton</span>
                        </div>
                        <div>
                            <span class="text-mut text-[10px] block">Armada Truk:</span>
                            <span class="font-bold text-ink num text-sm">{{ $kebutuhanTruk }} unit</span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-line flex items-center justify-between text-xs">
                    <span class="text-mut truncate max-w-[170px]" title="{{ $spot->nama_koordinator ?? 'Tim UPK BA' }}">
                        Koord: <strong class="text-ink">{{ $spot->nama_koordinator ?? 'Tim UPK BA' }}</strong>
                    </span>
                    <button type="button" onclick="cekKedaruratanModal('{{ addslashes($spot->lps) }}', '{{ $statusLabel }}', '{{ $statusKedaruratan }}', '{{ $prediksiBesok }}', '{{ $kebutuhanTruk }}', '{{ $spot->lat }}', '{{ $spot->lng }}')" class="font-semibold text-acc hover:underline flex items-center gap-1">
                        Detail Cek &rarr;
                    </button>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Modal Tambah Titik Pantau (FR06) -->
    <x-modal id="modalTambahPantau" title="Tambah Titik Lokasi untuk Diprediksi">
        <form id="formTambahTitikPantau" onsubmit="handleTambahTitikPantau(event)" class="space-y-4">
            <x-input label="Pilih Lokasi Aliran Sungai / LPS" id="tambah_spot_id" type="select" required>
                <option value="">-- Pilih dari database master titik --</option>
                @foreach($sampleSpots as $spot)
                    <option value="{{ $spot->id_spot }}">{{ $spot->lps }} ({{ $spot->kec ?? $spot->kab }})</option>
                @endforeach
            </x-input>
            <x-input label="Rentang Waktu Prediksi Awal" id="tambah_rentang" type="select">
                <option value="harian">Harian (7 Hari ke depan)</option>
                <option value="mingguan">Mingguan (4 Pekan ke depan)</option>
                <option value="bulanan">Bulanan (6 Bulan ke depan)</option>
            </x-input>
            <x-input label="Catatan Kondisi Lapangan Terkini" id="tambah_catatan" type="textarea" placeholder="Contoh: Terjadi penyumbatan sampah styrofoam di bawah jembatan..." rows="3"></x-input>
            <div class="flex justify-end gap-2 pt-3">
                <x-button variant="secondary" onclick="closeModal('modalTambahPantau')">Batal</x-button>
                <x-button variant="primary" type="submit">Tambahkan ke Pantauan</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Cek Status Kedaruratan (FR08) -->
    <x-modal id="modalDetailKedaruratan" title="Status Kedaruratan Titik">
        <div class="space-y-4">
            <div class="flex items-center justify-between pb-3 border-b border-line">
                <div class="font-head font-bold text-base text-ink" id="cekNamaTitik">-</div>
                <div id="cekBadgeStatus"></div>
            </div>
            <div class="grid grid-cols-2 gap-3 text-xs">
                <div class="p-3 rounded-xl bg-bg border border-line">
                    <span class="text-mut block">Estimasi Volume Sampah:</span>
                    <span class="font-head font-extrabold text-xl text-ink num mt-1" id="cekVolume">-</span>
                </div>
                <div class="p-3 rounded-xl bg-bg border border-line">
                    <span class="text-mut block">Kebutuhan Truk Angkut:</span>
                    <span class="font-head font-extrabold text-xl text-acc num mt-1" id="cekTruk">-</span>
                </div>
            </div>
            <div class="p-3 rounded-xl bg-bg border border-line text-xs">
                <div class="text-mut mb-1">Koordinat GPS Titik:</div>
                <div class="font-mono text-ink" id="cekKoordinat">-</div>
            </div>
            <div class="p-3.5 rounded-xl bg-panel border border-line text-xs text-mut leading-relaxed">
                <strong class="text-ink">Rekomendasi Tindakan Cepat:</strong><br>
                Jika status <span class="text-acc font-semibold">Siaga</span>, jadwalkan alat berat excavator mini dan sediakan minimal 2 ritase pengangkutan menuju pool sebelum air kiriman hulu tiba.
            </div>
        </div>
        <x-slot:footer>
            <x-button variant="secondary" onclick="closeModal('modalDetailKedaruratan')">Tutup</x-button>
        </x-slot:footer>
    </x-modal>
</section>
