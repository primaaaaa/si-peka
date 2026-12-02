<!-- ============ VIEW ADMIN: MASTER DATA LOKASI ============ -->
<section id="v-master-lokasi" class="view space-y-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-[11px] font-bold text-acc px-2.5 py-0.5 rounded-lg bg-acc/10 border border-acc/20 tracking-normal">
                    Panel Administrator
                </span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
                Master Data Titik Lokasi Aliran Sungai & LPS
            </h1>
            <p class="text-xs sm:text-sm text-mut mt-1">
                Kelola data titik penanganan sampah (LPS), koordinat geospasial, luas lahan, dan koordinator lapangan di seluruh DKI Jakarta (Total: <span class="font-bold text-ink" id="adminTotalSpots">{{ $totalSpots }} titik</span>).
            </p>
        </div>
        <!-- Tombol Tambah Data Master Lokasi -->
        <button type="button" onclick="openModal('modalTambahLokasi')" class="px-4 py-2.5 rounded-2xl bg-acc hover:bg-acc/90 text-white font-bold text-xs sm:text-sm shadow-md shadow-acc/20 flex items-center gap-2 transition active:scale-95 shrink-0">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
            Tambah Lokasi Baru
        </button>
    </div>

    <!-- Search & Filter Bar -->
    <div class="p-4 rounded-3xl bg-panel border border-line shadow-subtle flex flex-col sm:flex-row gap-3 items-center justify-between">
        <div class="relative w-full sm:w-80">
            <svg class="absolute left-3.5 top-3.5 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="adminSearchSpot" oninput="adminFilterSpots()" placeholder="Cari kali, kelurahan, atau koordinator..." class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
        </div>
        <div class="text-xs text-mut flex items-center gap-2 w-full sm:w-auto justify-end">
            <span class="font-bold">Filter Wilayah:</span>
            <select id="adminWilFilter" onchange="adminFilterSpots()" class="px-3.5 py-2 rounded-2xl bg-surface border border-line text-ink text-xs focus:border-acc font-bold outline-none cursor-pointer">
                <option value="">Semua Wilayah DKI</option>
                <option value="JAKARTA PUSAT">Jakarta Pusat</option>
                <option value="JAKARTA UTARA">Jakarta Utara</option>
                <option value="JAKARTA BARAT">Jakarta Barat</option>
                <option value="JAKARTA SELATAN">Jakarta Selatan</option>
                <option value="JAKARTA TIMUR">Jakarta Timur</option>
            </select>
        </div>
    </div>

    <!-- Tabel Master Data Lokasi -->
    <div class="rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[920px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-surface/50">
                    <tr>
                        <th class="p-4 font-bold">ID</th>
                        <th class="p-4 font-bold">Nama Sungai / Titik LPS</th>
                        <th class="p-4 font-bold">Wilayah & Kelurahan</th>
                        <th class="p-4 font-bold">Status Lahan</th>
                        <th class="p-4 font-bold text-right">Luas (m²)</th>
                        <th class="p-4 font-bold min-w-[170px] whitespace-nowrap">Alat Berat Standby</th>
                        <th class="p-4 font-bold">Koordinator Lapangan</th>
                        <th class="p-4 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdminSpots">
                    @foreach($sampleSpots as $spot)
                        <tr class="admin-spot-row row-hover border-b border-line last:border-0"
                            id="admin-row-spot-{{ $spot->id_spot }}"
                            data-name="{{ strtolower($spot->lps) }} {{ strtolower($spot->kel) }} {{ strtolower($spot->nama_koordinator ?? '') }}"
                            data-wil="{{ strtoupper($spot->wilayah_grup) }}">
                            <td class="p-4 font-mono text-xs text-mut font-bold">#{{ $spot->id_spot }}</td>
                            <td class="p-4 font-bold text-ink">
                                <div>{{ $spot->lps }}</div>
                                <div class="text-[11px] text-mut font-mono font-normal">{{ $spot->lat }}, {{ $spot->lng }}</div>
                            </td>
                            <td class="p-4 text-xs">
                                <div class="text-ink font-bold">{{ $spot->wilayah_grup }}</div>
                                <div class="text-mut">{{ $spot->kec ?? '-' }}, {{ $spot->kel }}</div>
                            </td>
                            <td class="p-4">
                                <x-badge :variant="$spot->status_lahan === 'Pemda' ? 'normal' : 'info'" :dot="false">
                                    {{ $spot->status_lahan ?? 'Pemda' }}
                                </x-badge>
                            </td>
                            <td class="p-4 text-right num text-ink font-bold">
                                {{ $spot->luas_lahan ? number_format($spot->luas_lahan, 0, ',', '.') : '-' }}
                            </td>
                            <td class="p-4 whitespace-nowrap">
                                @if($spot->alat_berat && !in_array(strtolower($spot->alat_berat), ['tidak', 'tidak ada', '-', 'none']))
                                    <span class="inline-flex items-center gap-1.5 whitespace-nowrap px-3 py-1 rounded-full text-xs font-semibold bg-amber-500/10 text-amber-700 border border-amber-500/25 shadow-2xs">
                                        <svg class="w-3.5 h-3.5 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/></svg>
                                        {{ $spot->alat_berat }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-xs font-medium text-mut/80 bg-surface border border-line">
                                        Tidak Ada
                                    </span>
                                @endif
                            </td>
                            <td class="p-4 text-xs text-ink font-semibold">
                                {{ $spot->nama_koordinator ?? '-' }}
                            </td>
                            <td class="p-4 text-right whitespace-nowrap">
                                <!-- Edit -->
                                <button type="button"
                                    onclick="triggerEditSpot(this)"
                                    data-id="{{ $spot->id_spot }}"
                                    data-lps="{{ htmlspecialchars($spot->lps, ENT_QUOTES) }}"
                                    data-kode="{{ htmlspecialchars($spot->kode_kab, ENT_QUOTES) }}"
                                    data-wilayah="{{ htmlspecialchars($spot->wilayah_grup, ENT_QUOTES) }}"
                                    data-kab="{{ htmlspecialchars($spot->kab, ENT_QUOTES) }}"
                                    data-kec="{{ htmlspecialchars($spot->kec ?? '', ENT_QUOTES) }}"
                                    data-kel="{{ htmlspecialchars($spot->kel, ENT_QUOTES) }}"
                                    data-status-lahan="{{ htmlspecialchars($spot->status_lahan ?? 'Pemda', ENT_QUOTES) }}"
                                    data-luas="{{ htmlspecialchars($spot->luas_lahan ?? '', ENT_QUOTES) }}"
                                    data-alat="{{ htmlspecialchars($spot->alat_berat ?? 'Tidak', ENT_QUOTES) }}"
                                    data-truk="{{ htmlspecialchars($spot->truk ?? '', ENT_QUOTES) }}"
                                    data-koord="{{ htmlspecialchars($spot->nama_koordinator ?? '', ENT_QUOTES) }}"
                                    data-lat="{{ $spot->lat }}"
                                    data-lng="{{ $spot->lng }}"
                                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                                    Edit
                                </button>
                                <!-- Hapus -->
                                <button type="button"
                                    onclick="triggerHapusSpot(this)"
                                    data-id="{{ $spot->id_spot }}"
                                    data-lps="{{ htmlspecialchars($spot->lps, ENT_QUOTES) }}"
                                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-red-600 hover:bg-red-500 hover:text-white font-bold transition active:scale-95 shadow-2xs">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kontrol Pagination Master Lokasi -->
    <div id="adminSpotPaginationBar" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-1">
        <span class="text-xs text-mut font-medium" id="adminSpotPaginationInfo">
            Menampilkan {{ $sampleSpots->count() }} dari {{ $totalSpots }} titik
        </span>
        <div class="flex items-center gap-2">
            <button type="button" id="btnLoadMoreAdminSpots" onclick="loadMoreAdminSpots()" class="px-4 py-2 rounded-2xl bg-panel border border-line hover:border-acc text-ink hover:text-acc font-bold text-xs transition active:scale-95 shadow-2xs">
                Muat 24 Titik Lagi
            </button>
            <button type="button" id="btnShowAllAdminSpots" onclick="loadAllAdminSpots()" class="px-4 py-2 rounded-2xl bg-surface border border-line hover:border-ink text-mut hover:text-ink font-bold text-xs transition active:scale-95">
                Tampilkan Semua
            </button>
        </div>
    </div>

    <!-- Modal Tambah Master Lokasi -->
    <x-modal id="modalTambahLokasi" title="Tambah Data Master Lokasi Baru" maxWidth="max-w-2xl">
        <form id="formTambahLokasi" onsubmit="handleAdminTambahLokasi(event)" class="space-y-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <x-input label="Nama Saluran / LPS" id="ml_nama" required placeholder="Contoh: Kali Krukut Segmen Sudirman"></x-input>
                <x-input label="Wilayah Grup" id="ml_wilayah" type="select" required onchange="updateDefaultCoords(this.value)">
                    <option value="KOTA ADM. JAKARTA PUSAT">Jakarta Pusat</option>
                    <option value="KOTA ADM. JAKARTA UTARA">Jakarta Utara</option>
                    <option value="KOTA ADM. JAKARTA BARAT">Jakarta Barat</option>
                    <option value="KOTA ADM. JAKARTA SELATAN">Jakarta Selatan</option>
                    <option value="KOTA ADM. JAKARTA TIMUR">Jakarta Timur</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Kecamatan" id="ml_kec" required placeholder="Contoh: Gambir"></x-input>
                <x-input label="Kelurahan" id="ml_kel" required placeholder="Contoh: Cideng"></x-input>
                <x-input label="Status Lahan" id="ml_status_lahan" type="select">
                    <option value="Pemda">Aset Pemda</option>
                    <option value="Pengembang">Pengembang / Swasta</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Luas Lahan (m²)" id="ml_luas" type="number" placeholder="Contoh: 500"></x-input>
                <x-input label="Alat Berat Standby" id="ml_alat_berat" type="select">
                    <option value="Tidak">Tidak Ada</option>
                    <option value="Ya">Ya (Standby di Lokasi)</option>
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                    <option value="Excavator Mini">Excavator Mini</option>
                    <option value="Excavator Long Arm">Excavator Long Arm</option>
                    <option value="Ponton Ampibi">Ponton Ampibi</option>
                </x-input>
                <x-input label="Koordinator Lapangan" id="ml_koord" placeholder="Contoh: Budi Santoso"></x-input>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Latitude" id="ml_lat" placeholder="-6.1854" value="-6.1854"></x-input>
                <x-input label="Longitude" id="ml_lng" placeholder="106.8361" value="106.8361"></x-input>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalTambahLokasi')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-xs shadow-sm shadow-acc/20 active:scale-95">
                    Simpan Master Lokasi
                </button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Edit Master Lokasi -->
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
                    <option value="Pemda">Aset Pemda</option>
                    <option value="Pengembang">Pengembang / Swasta</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Luas Lahan (m²)" id="edit_ml_luas" type="number"></x-input>
                <x-input label="Alat Berat Standby" id="edit_ml_alat_berat" type="select">
                    <option value="Tidak">Tidak Ada</option>
                    <option value="Ya">Ya (Standby di Lokasi)</option>
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                    <option value="Excavator Mini">Excavator Mini</option>
                    <option value="Excavator Long Arm">Excavator Long Arm</option>
                    <option value="Ponton Ampibi">Ponton Ampibi</option>
                </x-input>
                <x-input label="Akses Armada Truk" id="edit_ml_truk" type="select">
                    <option value="Ya">Ya (Masuk Truk)</option>
                    <option value="Tidak">Tidak</option>
                    <option value="Tidak Diketahui">Tidak Diketahui</option>
                </x-input>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <x-input label="Nama Koordinator" id="edit_ml_koord"></x-input>
                <x-input label="Latitude" id="edit_ml_lat"></x-input>
                <x-input label="Longitude" id="edit_ml_lng"></x-input>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalEditLokasi')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-xs shadow-sm shadow-acc/20 active:scale-95">
                    Update Perubahan
                </button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Konfirmasi Hapus Master Lokasi -->
    <x-modal id="modalHapusLokasi" title="Konfirmasi Penghapusan Titik Lokasi">
        <div class="space-y-4">
            <p class="text-xs sm:text-sm text-ink leading-relaxed">
                Apakah Anda yakin ingin menghapus data master lokasi <strong id="hapus_ml_nama" class="text-acc"></strong> (#<span id="hapus_ml_id"></span>)?
            </p>
            <div class="p-3.5 rounded-2xl bg-red-500/10 border border-red-500/20 text-xs text-red-600 font-semibold leading-relaxed">
                Peringatan: Tindakan ini akan menghapus riwayat observasi terkait dari dashboard dan dataset latihan model AI.
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalHapusLokasi')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="button" onclick="executeHapusMasterLokasi()" class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold text-xs shadow-sm shadow-red-600/20 active:scale-95">
                    Hapus Permanen
                </button>
            </div>
        </div>
    </x-modal>
</section>
