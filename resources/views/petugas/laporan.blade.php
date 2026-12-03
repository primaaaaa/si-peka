<!-- ============ VIEW: LAPORAN OBSERVASI / PENGANGKUTAN ============ -->
<section id="v-laporan" class="view space-y-6">
    <div class="max-w-2xl">
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
            Laporan Lapangan Petugas UPK BA
        </h1>
        <p class="text-xs sm:text-sm text-mut mt-1">
            Input data besaran sampah yang diobservasi atau diangkut di lokasi sungai/saluran air untuk memperbarui dan mengkalibrasi model prediksi AI Big Data.
        </p>
    </div>

    <div class="grid lg:grid-cols-12 gap-6">
        <!-- Form Input Laporan Lapangan -->
        <div class="lg:col-span-5 xl:col-span-4 rounded-3xl bg-panel border border-line p-5 sm:p-6 shadow-subtle flex flex-col justify-between">
            <div>
                <h2 class="font-head font-extrabold text-lg text-ink mb-1">Form Input Laporan</h2>
                <p class="text-xs text-mut mb-5">Masukkan data hasil observasi dan penimbangan ritase.</p>

                <form id="formInputLaporan" onsubmit="handleSimpanLaporan(event)" class="space-y-4">
                    <!-- 1. Pilih Kota Jakarta dulu, baru 2. Pilih Kecamatan (Atas-Bawah) -->
                    <div class="space-y-3">
                        <div>
                            <label for="lap_kota" class="block text-xs font-bold text-ink mb-1.5">1. Pilih Kota Jakarta</label>
                            <select id="lap_kota" onchange="onLapKotaChange()" class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                                <option value="">-- Pilih Kota Jakarta --</option>
                                <option value="JAKARTA PUSAT">Jakarta Pusat</option>
                                <option value="JAKARTA UTARA">Jakarta Utara</option>
                                <option value="JAKARTA BARAT">Jakarta Barat</option>
                                <option value="JAKARTA SELATAN">Jakarta Selatan</option>
                                <option value="JAKARTA TIMUR">Jakarta Timur</option>
                            </select>
                        </div>
                        <div>
                            <label for="lap_kecamatan" class="block text-xs font-bold text-ink mb-1.5">2. Pilih Kecamatan</label>
                            <select id="lap_kecamatan" disabled onchange="onLapKecamatanChange()" class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none disabled:opacity-55 disabled:cursor-not-allowed">
                                <option value="">-- Pilih Kota Terlebih Dahulu --</option>
                            </select>
                        </div>
                    </div>

                    <!-- 3. Searchable Dropdown Nama Kali / Saluran PHB / LPS -->
                    <div class="space-y-1.5" id="lap_titik_combobox">
                        <div class="flex items-center justify-between gap-2">
                            <label for="lap_titik_trigger" class="block text-xs font-bold text-ink">3. Nama Kali / Saluran PHB / LPS</label>
                            <span id="lap_titik_count" class="text-[10px] font-bold text-mut px-2 py-0.5 rounded-full bg-surface border border-line num">{{ $totalSpots }} titik</span>
                        </div>
                        <input type="hidden" id="lap_titik" value="">
                        <input type="hidden" id="lap_titik_id" value="">
                        <input type="hidden" id="lap_titik_wil" value="">
                        <div class="relative">
                            <button type="button" id="lap_titik_trigger" onclick="toggleLapTitikDropdown()" aria-haspopup="listbox" aria-expanded="false"
                                class="w-full px-3.5 py-2.5 text-left text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink hover:border-acc/60 focus:border-acc focus:ring-1 focus:ring-acc transition outline-none flex items-center justify-between gap-2">
                                <span id="lap_titik_display" class="truncate text-mut">-- Pilih Nama Kali / Saluran PHB --</span>
                                <svg id="lap_titik_chevron" class="w-4 h-4 text-mut shrink-0 transition-transform duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div id="lap_titik_dropdown" class="hidden absolute left-0 right-0 mt-1.5 z-40 rounded-2xl bg-[#FBFCFA] border border-line shadow-xl overflow-hidden">
                                <div class="p-2 border-b border-line bg-surface">
                                    <div class="relative">
                                        <svg class="absolute left-3 top-2.5 w-3.5 h-3.5 text-mut pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                        <input type="text" id="lap_titik_search" oninput="filterLapSpotOptions()" placeholder="Ketik nama PHB, kali, atau kelurahan..."
                                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-[#FBFCFA] border border-line text-ink placeholder:text-mut/70 focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                                    </div>
                                </div>
                                <div id="lap_titik_list" role="listbox" class="max-h-60 overflow-y-auto divide-y divide-line/50">
                                    @foreach($sampleSpots as $s)
                                        <button type="button" onclick="selectLapSpotOption('{{ addslashes($s->lps) }}', {{ $s->id_spot }}, '{{ addslashes($s->wilayah_grup) }}')"
                                            class="w-full text-left px-3.5 py-2.5 hover:bg-surface transition flex flex-col gap-0.5">
                                            <span class="text-xs font-bold text-ink">{{ $s->lps }}</span>
                                            <span class="text-[11px] text-mut">{{ $s->kec ? $s->kec . ' · ' : '' }}{{ $s->wilayah_grup }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="lap_tonase" class="block text-xs font-bold text-ink mb-1.5">Tonase (Ton)</label>
                            <input type="number" step="0.1" id="lap_tonase" placeholder="15.5" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none num placeholder:text-mut/50">
                        </div>
                        <div>
                            <label for="lap_ritase" class="block text-xs font-bold text-ink mb-1.5">Ritase (Rit)</label>
                            <input type="number" id="lap_ritase" placeholder="2" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none num placeholder:text-mut/50">
                        </div>
                    </div>

                    <!-- Petugas Pelapor (Searchable Dropdown + Enter nama sendiri) -->
                    <div class="space-y-1.5" id="lap_petugas_combobox">
                        <label for="lap_petugas_trigger" class="block text-xs font-bold text-ink">Petugas Pelapor</label>
                        <input type="hidden" id="lap_petugas" value="">
                        <div class="relative">
                            <button type="button" id="lap_petugas_trigger" onclick="toggleLapPetugasDropdown()" aria-haspopup="listbox" aria-expanded="false"
                                class="w-full px-3.5 py-2.5 text-left text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink hover:border-acc/60 focus:border-acc focus:ring-1 focus:ring-acc transition outline-none flex items-center justify-between gap-2">
                                <span id="lap_petugas_display" class="truncate text-mut">-- Pilih atau Ketik Nama Petugas --</span>
                                <svg id="lap_petugas_chevron" class="w-4 h-4 text-mut shrink-0 transition-transform duration-150" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <div id="lap_petugas_dropdown" class="hidden absolute left-0 right-0 mt-1.5 z-40 rounded-2xl bg-[#FBFCFA] border border-line shadow-xl overflow-hidden">
                                <div class="p-2 border-b border-line bg-surface">
                                    <div class="relative">
                                        <svg class="absolute left-3 top-2.5 w-3.5 h-3.5 text-mut pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                                        <input type="text" id="lap_petugas_search" oninput="filterLapPetugasOptions()" onkeydown="handleLapPetugasSearchKeydown(event)" placeholder="Cari nama petugas atau ketik nama sendiri lalu Enter..."
                                            class="w-full pl-8 pr-3 py-1.5 text-xs rounded-xl bg-[#FBFCFA] border border-line text-ink placeholder:text-mut/70 focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                                    </div>
                                </div>
                                <div id="lap_petugas_list" role="listbox" class="max-h-56 overflow-y-auto divide-y divide-line/50">
                                    @foreach($samplePetugas as $p)
                                        <button type="button" data-nama="{{ $p->nama ?? $p['nama'] }}" data-posko="{{ $p->posko ?? $p['posko'] }}"
                                            onclick="selectLapPetugasOption('{{ addslashes($p->nama ?? $p['nama']) }}')"
                                            class="lap-petugas-opt w-full text-left px-3.5 py-2.5 hover:bg-surface transition flex flex-col gap-0.5">
                                            <span class="text-xs font-bold text-ink">{{ $p->nama ?? $p['nama'] }}</span>
                                            <span class="text-[11px] text-mut">{{ $p->posko ?? $p['posko'] }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="lap_kondisi" class="block text-xs font-bold text-ink mb-1.5">Kondisi Aliran & Sampah</label>
                        <select id="lap_kondisi" class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
                            <option value="Normal">Normal (Aliran Lancar)</option>
                            <option value="Sedimen Tebal">Sedimen Tebal / Ranting Kayu</option>
                            <option value="Tumpukan Padat Plastik">Tumpukan Padat Plastik</option>
                            <option value="Siaga Luapan">Siaga Luapan Pasca Hujan Hulu</option>
                        </select>
                    </div>

                    <div>
                        <label for="lap_catatan" class="block text-xs font-bold text-ink mb-1.5">Catatan Tambahan Lapangan</label>
                        <textarea id="lap_catatan" rows="3" placeholder="Deskripsikan kebutuhan alat berat atau hambatan rute jalan..." class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none resize-none"></textarea>
                    </div>

                    <button type="submit" class="w-full py-2.5 rounded-2xl bg-acc hover:bg-acc/90 text-white font-bold text-xs sm:text-sm shadow-md shadow-acc/20 flex items-center justify-center gap-2 transition active:scale-95">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m5 12 5 5L20 7"/></svg>
                        Kirim Laporan Observasi
                    </button>
                </form>
            </div>
        </div>

        <!-- Tabel Riwayat Laporan Petugas -->
        <div class="lg:col-span-7 xl:col-span-8 rounded-3xl bg-panel border border-line p-4 sm:p-6 shadow-subtle flex flex-col justify-between overflow-hidden">
            <div>
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-line">
                    <div>
                        <h2 class="font-head font-extrabold text-lg text-ink">Riwayat Laporan Hari Ini</h2>
                        <p class="text-xs text-mut">Data observasi lapangan yang telah dicatat petugas.</p>
                    </div>
                    <span class="text-xs px-3 py-1 rounded-full bg-surface border border-line font-bold text-mut font-mono" id="countLaporan">
                        {{ count($sampleReports) }} laporan
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-xs sm:text-sm">
                        <thead class="text-left text-mut text-xs border-b border-line bg-surface/50">
                            <tr>
                                <th class="py-3 px-3 font-bold">Titik Lokasi</th>
                                <th class="py-3 px-2 font-bold hidden sm:table-cell">Petugas</th>
                                <th class="py-3 px-2 font-bold text-right sm:text-left">Muatan</th>
                                <th class="py-3 px-2 font-bold">Status</th>
                                <th class="py-3 px-2 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyLaporanPetugas">
                            @foreach($sampleReports as $rep)
                                <tr class="row-hover border-b border-line last:border-0" id="row-laporan-{{ $rep['id'] }}">
                                    <td class="py-3 px-3">
                                        <div class="font-bold text-ink line-clamp-1 text-xs sm:text-sm">{{ $rep['spot_name'] }}</div>
                                        <div class="text-[11px] text-mut">{{ $rep['waktu'] }} · {{ $rep['wilayah'] }}</div>
                                    </td>
                                    <td class="py-3 px-2 text-xs text-ink font-medium hidden sm:table-cell whitespace-nowrap">{{ $rep['petugas'] }}</td>
                                    <td class="py-3 px-2 whitespace-nowrap text-right sm:text-left">
                                        <div class="font-extrabold text-ink num text-xs sm:text-sm">{{ $rep['volume_ton'] }} ton</div>
                                        <div class="text-[11px] text-mut num font-medium">{{ $rep['ritase'] }} rit</div>
                                    </td>
                                    <td class="py-3 px-2 whitespace-nowrap">
                                        <x-badge :variant="strtolower($rep['status']) === 'siaga' ? 'siaga' : (strtolower($rep['status']) === 'pending' ? 'pending' : 'terverifikasi')">
                                            {{ $rep['status'] }}
                                        </x-badge>
                                    </td>
                                    <td class="py-3 px-2 text-right whitespace-nowrap">
                                        <!-- Tombol Edit Laporan -->
                                        <button type="button"
                                            onclick="triggerEditLaporan(this)"
                                            data-id="{{ $rep['id'] }}"
                                            data-titik="{{ htmlspecialchars($rep['spot_name'], ENT_QUOTES) }}"
                                            data-tonase="{{ $rep['volume_ton'] }}"
                                            data-ritase="{{ $rep['ritase'] }}"
                                            data-catatan="{{ htmlspecialchars($rep['catatan'], ENT_QUOTES) }}"
                                            class="px-2.5 py-1 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs">
                                            Edit
                                        </button>
                                        <!-- Tombol Hapus Laporan -->
                                        <button type="button"
                                            onclick="hapusLaporanPetugas('{{ $rep['id'] }}')"
                                            class="ml-1 px-2.5 py-1 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-6 p-4 rounded-2xl bg-surface border border-line text-xs text-mut flex items-center gap-2.5">
                <svg class="w-4 h-4 text-acc shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Laporan yang baru diinput akan diverifikasi oleh Admin dan otomatis diikutsertakan dalam pelatihan berkala model Big Data.</span>
            </div>
        </div>
    </div>

    <!-- Modal Edit Laporan -->
    <x-modal id="modalEditLaporan" title="Edit Laporan Observasi Lapangan">
        <form id="formEditLaporan" onsubmit="handleUpdateLaporan(event)" class="space-y-4">
            <input type="hidden" id="edit_lap_id">
            <div>
                <label class="block text-xs font-bold text-ink mb-1.5">Titik Lokasi</label>
                <input type="text" id="edit_lap_titik" readonly class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface/60 border border-line text-mut font-semibold">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-ink mb-1.5">Volume Sampah (Ton)</label>
                    <input type="number" step="0.1" id="edit_lap_tonase" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none num">
                </div>
                <div>
                    <label class="block text-xs font-bold text-ink mb-1.5">Ritase Truk</label>
                    <input type="number" id="edit_lap_ritase" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none num">
                </div>
            </div>
            <div>
                <label class="block text-xs font-bold text-ink mb-1.5">Catatan Lapangan Tambahan</label>
                <textarea id="edit_lap_catatan" rows="3" class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none resize-none"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-2 border-t border-line">
                <button type="button" onclick="closeModal('modalEditLaporan')" class="px-4 py-2 text-xs font-bold text-mut hover:text-ink transition">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white text-xs font-bold hover:bg-acc/90 transition shadow-xs">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </x-modal>
</section>
