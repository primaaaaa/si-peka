<!-- ============ VIEW ADMIN: MASTER DATA LOKASI (FR11, FR12, FR13, FR14) ============ -->
<section id="v-master-lokasi" class="view">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-bold text-acc px-2 py-0.5 rounded bg-acc/10 border border-acc/20 uppercase tracking-wide">Panel Administrator</span>
                <span class="text-xs text-mut">FR11 - FR14</span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
                Master Data Titik Lokasi Sungai & Saluran Air
            </h1>
            <p class="text-xs sm:text-sm text-mut">
                Kelola data titik penanganan sampah (LPS), koordinat geospasial, luas lahan, dan koordinator lapangan di seluruh DKI Jakarta (Total: <span class="font-bold text-ink" id="adminTotalSpots">{{ $totalSpots }} titik</span>).
            </p>
        </div>
        <!-- Tombol Tambah Data Master Lokasi (FR12) -->
        <x-button variant="primary" onclick="openModal('modalTambahLokasi')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Lokasi Baru
        </x-button>
    </div>

    <!-- Search & Filter Bar -->
    <div class="p-4 rounded-2xl bg-panel border border-line mb-5 flex flex-col sm:flex-row gap-3 items-center justify-between shadow-sm">
        <div class="relative w-full sm:w-80">
            <svg class="absolute left-3.5 top-3 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="adminSearchSpot" oninput="adminFilterSpots()" placeholder="Cari nama kali, kelurahan, atau koordinator..." class="w-full pl-10 pr-4 py-2 text-sm rounded-xl bg-bg border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition">
        </div>
        <div class="text-xs text-mut flex items-center gap-2 w-full sm:w-auto justify-end">
            <span>Filter Wilayah:</span>
            <select id="adminWilFilter" onchange="adminFilterSpots()" class="px-3 py-1.5 rounded-xl bg-bg border border-line text-ink text-xs focus:border-acc font-medium">
                <option value="">Semua Wilayah</option>
                <option value="JAKARTA PUSAT">Jakarta Pusat</option>
                <option value="JAKARTA UTARA">Jakarta Utara</option>
                <option value="JAKARTA BARAT">Jakarta Barat</option>
                <option value="JAKARTA SELATAN">Jakarta Selatan</option>
                <option value="JAKARTA TIMUR">Jakarta Timur</option>
            </select>
        </div>
    </div>

    <!-- Tabel Master Data Lokasi (FR11) -->
    <div class="rounded-2xl bg-panel border border-line overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[900px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-bg/50">
                    <tr>
                        <th class="p-3.5 font-semibold">ID</th>
                        <th class="p-3.5 font-semibold">Nama Sungai / Titik LPS</th>
                        <th class="p-3.5 font-semibold">Wilayah & Kelurahan</th>
                        <th class="p-3.5 font-semibold">Status Lahan</th>
                        <th class="p-3.5 font-semibold text-right">Luas (m²)</th>
                        <th class="p-3.5 font-semibold">Alat Berat</th>
                        <th class="p-3.5 font-semibold">Koordinator Lapangan</th>
                        <th class="p-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdminSpots">
                    @foreach($sampleSpots as $spot)
                        <tr class="admin-spot-row row-hover border-b border-line last:border-0"
                            id="admin-row-spot-{{ $spot->id_spot }}"
                            data-name="{{ strtolower($spot->lps) }} {{ strtolower($spot->kel) }} {{ strtolower($spot->nama_koordinator ?? '') }}"
                            data-wil="{{ strtoupper($spot->wilayah_grup) }}">
                            <td class="p-3.5 font-mono text-xs text-mut font-semibold">#{{ $spot->id_spot }}</td>
                            <td class="p-3.5 font-semibold text-ink">
                                <div>{{ $spot->lps }}</div>
                                <div class="text-[11px] text-mut font-mono">{{ $spot->lat }}, {{ $spot->lng }}</div>
                            </td>
                            <td class="p-3.5 text-xs">
                                <div class="text-ink font-medium">{{ $spot->wilayah_grup }}</div>
                                <div class="text-mut">{{ $spot->kec ?? '-' }}, {{ $spot->kel }}</div>
                            </td>
                            <td class="p-3.5">
                                <x-badge :variant="$spot->status_lahan === 'Pemda' ? 'normal' : 'info'" :dot="false">
                                    {{ $spot->status_lahan ?? 'Pemda' }}
                                </x-badge>
                            </td>
                            <td class="p-3.5 text-right num text-ink font-semibold">
                                {{ $spot->luas_lahan ? number_format($spot->luas_lahan, 0, ',', '.') : '-' }}
                            </td>
                            <td class="p-3.5 text-xs text-mut">
                                <span class="px-2 py-0.5 rounded bg-bg border border-line">{{ $spot->alat_berat }}</span>
                            </td>
                            <td class="p-3.5 text-xs text-ink">
                                {{ $spot->nama_koordinator ?? '-' }}
                            </td>
                            <td class="p-3.5 text-right whitespace-nowrap">
                                <!-- Edit (FR13) -->
                                <button type="button" onclick="editMasterLokasiModal('{{ $spot->id_spot }}', '{{ addslashes($spot->lps) }}', '{{ $spot->kode_kab }}', '{{ addslashes($spot->wilayah_grup) }}', '{{ addslashes($spot->kab) }}', '{{ addslashes($spot->kec ?? '') }}', '{{ addslashes($spot->kel) }}', '{{ $spot->status_lahan }}', '{{ $spot->luas_lahan }}', '{{ $spot->alat_berat }}', '{{ $spot->truk }}', '{{ addslashes($spot->nama_koordinator ?? '') }}', '{{ $spot->lat }}', '{{ $spot->lng }}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-ink hover:border-acc hover:text-acc font-medium transition mr-1.5">
                                    Edit
                                </button>
                                <!-- Hapus (FR14) -->
                                <button type="button" onclick="hapusMasterLokasiModal('{{ $spot->id_spot }}', '{{ addslashes($spot->lps) }}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-red-600 hover:bg-red-500 hover:text-white font-medium transition">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Master Lokasi (FR12) -->
    <x-modal id="modalTambahLokasi" title="Tambah Data Master Lokasi Baru" maxWidth="max-w-2xl">
        <form id="formTambahLokasi" onsubmit="handleAdminTambahLokasi(event)" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-input label="Nama Saluran / LPS" id="ml_nama" required placeholder="Contoh: Kali Krukut Segmen Sudirman"></x-input>
                <x-input label="Wilayah Grup" id="ml_wilayah" type="select" required>
                    <option value="KOTA ADM. JAKARTA PUSAT">Jakarta Pusat</option>
                    <option value="KOTA ADM. JAKARTA UTARA">Jakarta Utara</option>
                    <option value="KOTA ADM. JAKARTA BARAT">Jakarta Barat</option>
                    <option value="KOTA ADM. JAKARTA SELATAN">Jakarta Selatan</option>
                    <option value="KOTA ADM. JAKARTA TIMUR">Jakarta Timur</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Kecamatan" id="ml_kec" required placeholder="Kecamatan"></x-input>
                <x-input label="Kelurahan" id="ml_kel" required placeholder="Kelurahan"></x-input>
                <x-input label="Status Lahan" id="ml_status_lahan" type="select">
                    <option value="Pemda">Pemda</option>
                    <option value="Pengembang">Pengembang</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Luas Lahan (m²)" id="ml_luas" type="number" placeholder="Contoh: 500"></x-input>
                <x-input label="Ketersediaan Alat Berat" id="ml_alat_berat" type="select">
                    <option value="Tidak">Tidak</option>
                    <option value="Ya">Ya</option>
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                </x-input>
                <x-input label="Ketersediaan Truk" id="ml_truk" type="select">
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                    <option value="Ya">Ya</option>
                    <option value="Tidak">Tidak</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Koordinator Lapangan" id="ml_koord" placeholder="Nama & No HP"></x-input>
                <x-input label="Latitude" id="ml_lat" step="any" placeholder="-6.2088" required></x-input>
                <x-input label="Longitude" id="ml_lng" step="any" placeholder="106.8456" required></x-input>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <x-button variant="secondary" onclick="closeModal('modalTambahLokasi')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan Titik Lokasi</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Edit Master Lokasi (FR13) -->
    <x-modal id="modalEditLokasi" title="Edit Data Master Lokasi" maxWidth="max-w-2xl">
        <form id="formEditLokasi" onsubmit="handleAdminUpdateLokasi(event)" class="space-y-4">
            <input type="hidden" id="edit_ml_id">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-input label="Nama Saluran / LPS" id="edit_ml_nama" required></x-input>
                <x-input label="Wilayah Grup" id="edit_ml_wilayah" type="select" required>
                    <option value="KOTA ADM. JAKARTA PUSAT">Jakarta Pusat</option>
                    <option value="KOTA ADM. JAKARTA UTARA">Jakarta Utara</option>
                    <option value="KOTA ADM. JAKARTA BARAT">Jakarta Barat</option>
                    <option value="KOTA ADM. JAKARTA SELATAN">Jakarta Selatan</option>
                    <option value="KOTA ADM. JAKARTA TIMUR">Jakarta Timur</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Kecamatan" id="edit_ml_kec" required></x-input>
                <x-input label="Kelurahan" id="edit_ml_kel" required></x-input>
                <x-input label="Status Lahan" id="edit_ml_status_lahan" type="select">
                    <option value="Pemda">Pemda</option>
                    <option value="Pengembang">Pengembang</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Luas Lahan (m²)" id="edit_ml_luas" type="number"></x-input>
                <x-input label="Alat Berat" id="edit_ml_alat_berat" type="select">
                    <option value="Tidak">Tidak</option>
                    <option value="Ya">Ya</option>
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                </x-input>
                <x-input label="Truk" id="edit_ml_truk" type="select">
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                    <option value="Ya">Ya</option>
                    <option value="Tidak">Tidak</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Koordinator Lapangan" id="edit_ml_koord"></x-input>
                <x-input label="Latitude" id="edit_ml_lat" step="any" required></x-input>
                <x-input label="Longitude" id="edit_ml_lng" step="any" required></x-input>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <x-button variant="secondary" onclick="closeModal('modalEditLokasi')">Batal</x-button>
                <x-button variant="primary" type="submit">Perbarui Data Lokasi</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Konfirmasi Hapus Master Lokasi (FR14) -->
    <x-modal id="modalHapusLokasi" title="Konfirmasi Hapus Lokasi">
        <p class="text-sm text-ink mb-4">
            Apakah Anda yakin ingin menghapus titik lokasi master <strong id="hapus_ml_nama">-</strong> (ID: #<span id="hapus_ml_id">-</span>)?
        </p>
        <p class="text-xs text-mut bg-red-500/10 p-3 rounded-xl border border-red-500/20 text-red-600 dark:text-red-400">
            Perhatian: Menghapus master titik ini akan membatalkan riwayat prediksi AI dan referensi rute pengangkutan untuk titik tersebut.
        </p>
        <x-slot:footer>
            <x-button variant="secondary" onclick="closeModal('modalHapusLokasi')">Batal</x-button>
            <x-button variant="danger" onclick="executeHapusMasterLokasi()">Hapus Titik</x-button>
        </x-slot:footer>
    </x-modal>
</section>
