<!-- ============ VIEW: LAPORAN OBSERVASI / PENGANGKUTAN (FR03, FR04) ============ -->
<section id="v-laporan" class="view">
    <div class="mb-6 max-w-2xl">
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
            Laporan Lapangan Petugas UPK BA
        </h1>
        <p class="text-xs sm:text-sm text-mut">
            Input data besaran sampah yang diobservasi atau diangkut di lokasi sungai/saluran air untuk memperbarui dan mengkalibrasi model prediksi AI Big Data.
        </p>
    </div>

    <div class="grid lg:grid-cols-3 gap-6">
        <!-- Form Input Laporan Lapangan (FR03) -->
        <div class="lg:col-span-1 rounded-2xl bg-panel border border-line p-5 sm:p-6 shadow-sm">
            <h2 class="font-head font-bold text-lg text-ink mb-1">Form Input Laporan</h2>
            <p class="text-xs text-mut mb-5">Masukkan data hasil observasi titik.</p>

            <form id="formInputLaporan" onsubmit="handleSimpanLaporan(event)" class="space-y-4">
                <x-input label="Pilih Titik Lokasi / LPS" id="lap_titik" type="select" required>
                    <option value="">-- Pilih Titik Kali/Sungai --</option>
                    @foreach($sampleSpots as $spot)
                        <option value="{{ $spot->lps }}">{{ $spot->lps }} ({{ $spot->kab }})</option>
                    @endforeach
                </x-input>

                <div class="grid grid-cols-2 gap-3">
                    <x-input label="Estimasi Tonase" id="lap_tonase" type="number" step="0.1" placeholder="Misal: 15.5" required hint="Satuan: Ton"></x-input>
                    <x-input label="Jumlah Ritase" id="lap_ritase" type="number" placeholder="Misal: 2" required hint="Satuan: Truk"></x-input>
                </div>

                <x-input label="Nama Petugas Pelapor" id="lap_petugas" type="text" placeholder="Nama Petugas Lapangan" required value="Budi Santoso"></x-input>

                <x-input label="Kondisi Sampah & Cuaca" id="lap_kondisi" type="select">
                    <option value="Normal">Normal (Aliran Lancar)</option>
                    <option value="Sedimen Tebal">Sedimen Tebal / Ranting Kayu</option>
                    <option value="Tumpukan Padat Plastik">Tumpukan Padat Plastik</option>
                    <option value="Siaga Luapan">Siaga Luapan Pasca Hujan</option>
                </x-input>

                <x-input label="Catatan Tambahan" id="lap_catatan" type="textarea" rows="3" placeholder="Deskripsikan kebutuhan alat berat atau kendala akses jika ada..."></x-input>

                <x-button variant="primary" type="submit" class="w-full mt-2">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m5 12 5 5L20 7"/></svg>
                    Kirim Laporan Observasi
                </x-button>
            </form>
        </div>

        <!-- Tabel Riwayat Laporan Petugas (FR04) -->
        <div class="lg:col-span-2 rounded-2xl bg-panel border border-line p-5 sm:p-6 shadow-sm flex flex-col justify-between">
            <div>
                <div class="flex items-center justify-between mb-4 pb-2 border-b border-line">
                    <div>
                        <h2 class="font-head font-bold text-lg text-ink">Riwayat Laporan Hari Ini</h2>
                        <p class="text-xs text-mut">Data observasi lapangan yang telah dicatat.</p>
                    </div>
                    <span class="text-xs px-2.5 py-1 rounded-full bg-bg border border-line font-medium text-mut" id="countLaporan">
                        {{ count($sampleReports) }} laporan
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm min-w-[550px]">
                        <thead class="text-left text-mut text-xs border-b border-line bg-bg/50">
                            <tr>
                                <th class="p-3 font-semibold">Titik Lokasi</th>
                                <th class="p-3 font-semibold">Petugas</th>
                                <th class="p-3 font-semibold text-right">Volume</th>
                                <th class="p-3 font-semibold text-right">Ritase</th>
                                <th class="p-3 font-semibold">Status</th>
                                <th class="p-3 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyLaporanPetugas">
                            @foreach($sampleReports as $rep)
                                <tr class="row-hover border-b border-line last:border-0" id="row-laporan-{{ $rep['id'] }}">
                                    <td class="p-3">
                                        <div class="font-semibold text-ink line-clamp-1">{{ $rep['spot_name'] }}</div>
                                        <div class="text-[11px] text-mut">{{ $rep['waktu'] }} · {{ $rep['wilayah'] }}</div>
                                    </td>
                                    <td class="p-3 text-xs text-ink">{{ $rep['petugas'] }}</td>
                                    <td class="p-3 text-right font-semibold text-ink num">{{ $rep['volume_ton'] }} ton</td>
                                    <td class="p-3 text-right num text-mut">{{ $rep['ritase'] }} rit</td>
                                    <td class="p-3">
                                        <x-badge :variant="strtolower($rep['status']) === 'siaga' ? 'siaga' : (strtolower($rep['status']) === 'pending' ? 'pending' : 'terverifikasi')">
                                            {{ $rep['status'] }}
                                        </x-badge>
                                    </td>
                                    <td class="p-3 text-right">
                                        <!-- Tombol Edit Laporan (FR04) -->
                                        <button type="button" onclick="editLaporanModal('{{ $rep['id'] }}', '{{ addslashes($rep['spot_name']) }}', '{{ $rep['volume_ton'] }}', '{{ $rep['ritase'] }}', '{{ addslashes($rep['catatan']) }}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-ink hover:border-acc hover:text-acc font-medium transition">
                                            Edit
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="mt-5 p-3.5 rounded-xl bg-bg border border-line text-xs text-mut flex items-center gap-2">
                <svg class="w-4 h-4 text-acc shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                <span>Laporan yang baru diinput akan diverifikasi oleh Admin dan otomatis masuk ke dalam antrean inferensi model Big Data.</span>
            </div>
        </div>
    </div>

    <!-- Modal Edit Laporan (FR04) -->
    <x-modal id="modalEditLaporan" title="Edit Laporan Observasi Lapangan">
        <form id="formEditLaporan" onsubmit="handleUpdateLaporan(event)" class="space-y-4">
            <input type="hidden" id="edit_lap_id">
            <x-input label="Titik Lokasi" id="edit_lap_titik" type="text" readonly></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Volume Sampah (Ton)" id="edit_lap_tonase" type="number" step="0.1" required></x-input>
                <x-input label="Ritase Truk" id="edit_lap_ritase" type="number" required></x-input>
            </div>
            <x-input label="Catatan Lapangan" id="edit_lap_catatan" type="textarea" rows="3"></x-input>
            <div class="flex justify-end gap-2 pt-3">
                <x-button variant="secondary" onclick="closeModal('modalEditLaporan')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan Perubahan</x-button>
            </div>
        </form>
    </x-modal>
</section>
