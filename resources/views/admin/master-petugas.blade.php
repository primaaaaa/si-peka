<!-- ============ VIEW ADMIN: MASTER DATA PETUGAS (FR17, FR18, FR19, FR20) ============ -->
<section id="v-master-petugas" class="view">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-bold text-acc px-2 py-0.5 rounded bg-acc/10 border border-acc/20 uppercase tracking-wide">Panel Administrator</span>
                <span class="text-xs text-mut">FR17 - FR20</span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
                Master Data Petugas Lapangan UPK Badan Air
            </h1>
            <p class="text-xs sm:text-sm text-mut">
                Manajemen data personil kebersihan, posko penugasan, kontak operasional, dan lokasi tugas aktif di lapangan.
            </p>
        </div>
        <!-- Tombol Tambah Petugas Baru (FR18) -->
        <x-button variant="primary" onclick="openModal('modalTambahPetugas')">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
            Tambah Petugas Baru
        </x-button>
    </div>

    <!-- Tabel Master Petugas (FR17) -->
    <div class="rounded-2xl bg-panel border border-line overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[750px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-bg/50">
                    <tr>
                        <th class="p-4 font-semibold">ID Petugas</th>
                        <th class="p-4 font-semibold">Nama Petugas</th>
                        <th class="p-4 font-semibold">Posko & Wilayah</th>
                        <th class="p-4 font-semibold">Kontak HP</th>
                        <th class="p-4 font-semibold">Tugas Titik Aktif</th>
                        <th class="p-4 font-semibold">Status</th>
                        <th class="p-4 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdminPetugas">
                    @foreach($samplePetugas as $p)
                        <tr class="row-hover border-b border-line last:border-0" id="row-petugas-{{ $p['id'] }}">
                            <td class="p-4 font-mono text-xs text-mut font-semibold">{{ $p['id'] }}</td>
                            <td class="p-4 font-semibold text-ink flex items-center gap-2.5">
                                <div class="w-7 h-7 rounded-full bg-panel border border-line flex items-center justify-center text-xs font-bold text-ink">
                                    {{ substr($p['nama'], 0, 1) }}
                                </div>
                                <span>{{ $p['nama'] }}</span>
                            </td>
                            <td class="p-4 text-xs">
                                <div class="text-ink font-medium">{{ $p['posko'] }}</div>
                                <div class="text-mut">{{ $p['wilayah'] }}</div>
                            </td>
                            <td class="p-4 text-xs font-mono text-mut">{{ $p['telepon'] }}</td>
                            <td class="p-4 text-xs text-ink font-medium">{{ $p['tugas_aktif'] }}</td>
                            <td class="p-4">
                                <x-badge :variant="$p['status'] === 'Aktif' ? 'aktif' : 'mut'">
                                    {{ $p['status'] }}
                                </x-badge>
                            </td>
                            <td class="p-4 text-right whitespace-nowrap">
                                <!-- Edit (FR19) -->
                                <button type="button" onclick="editPetugasModal('{{ $p['id'] }}', '{{ addslashes($p['nama']) }}', '{{ addslashes($p['wilayah']) }}', '{{ addslashes($p['posko']) }}', '{{ $p['telepon'] }}', '{{ $p['status'] }}', '{{ addslashes($p['tugas_aktif']) }}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-ink hover:border-acc hover:text-acc font-medium transition mr-1.5">
                                    Edit
                                </button>
                                <!-- Hapus (FR20) -->
                                <button type="button" onclick="hapusPetugasModal('{{ $p['id'] }}', '{{ addslashes($p['nama']) }}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-red-600 hover:bg-red-500 hover:text-white font-medium transition">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Petugas (FR18) -->
    <x-modal id="modalTambahPetugas" title="Tambah Petugas Baru UPK BA">
        <form id="formTambahPetugas" onsubmit="handleAdminTambahPetugas(event)" class="space-y-4">
            <x-input label="Nama Lengkap Petugas" id="pet_nama" required placeholder="Contoh: Rian Gunawan"></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Wilayah Tugas" id="pet_wilayah" type="select" required>
                    <option value="Jakarta Pusat">Jakarta Pusat</option>
                    <option value="Jakarta Utara">Jakarta Utara</option>
                    <option value="Jakarta Barat">Jakarta Barat</option>
                    <option value="Jakarta Selatan">Jakarta Selatan</option>
                    <option value="Jakarta Timur">Jakarta Timur</option>
                </x-input>
                <x-input label="Nomor Telepon / WA" id="pet_telp" required placeholder="08xx-xxxx-xxxx"></x-input>
            </div>
            <x-input label="Nama Posko / Seksi" id="pet_posko" required placeholder="Contoh: Posko Penjaringan"></x-input>
            <x-input label="Penugasan Titik Kali Awal" id="pet_tugas" placeholder="Contoh: Kali Ancol Segmen Lodan"></x-input>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <x-button variant="secondary" onclick="closeModal('modalTambahPetugas')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan Petugas</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Edit Petugas (FR19) -->
    <x-modal id="modalEditPetugas" title="Edit Data Petugas">
        <form id="formEditPetugas" onsubmit="handleAdminUpdatePetugas(event)" class="space-y-4">
            <input type="hidden" id="edit_pet_id">
            <x-input label="Nama Lengkap Petugas" id="edit_pet_nama" required></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Wilayah Tugas" id="edit_pet_wilayah" type="select" required>
                    <option value="Jakarta Pusat">Jakarta Pusat</option>
                    <option value="Jakarta Utara">Jakarta Utara</option>
                    <option value="Jakarta Barat">Jakarta Barat</option>
                    <option value="Jakarta Selatan">Jakarta Selatan</option>
                    <option value="Jakarta Timur">Jakarta Timur</option>
                </x-input>
                <x-input label="Nomor Telepon" id="edit_pet_telp" required></x-input>
            </div>
            <x-input label="Nama Posko" id="edit_pet_posko" required></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Status" id="edit_pet_status" type="select">
                    <option value="Aktif">Aktif</option>
                    <option value="Cuti">Cuti</option>
                    <option value="Nonaktif">Nonaktif</option>
                </x-input>
                <x-input label="Titik Kali Aktif" id="edit_pet_tugas"></x-input>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <x-button variant="secondary" onclick="closeModal('modalEditPetugas')">Batal</x-button>
                <x-button variant="primary" type="submit">Perbarui Petugas</x-button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Hapus Petugas (FR20) -->
    <x-modal id="modalHapusPetugas" title="Konfirmasi Hapus Petugas">
        <p class="text-sm text-ink mb-4">
            Apakah Anda yakin ingin menghapus data petugas <strong id="hapus_pet_nama">-</strong> (ID: <span id="hapus_pet_id">-</span>)?
        </p>
        <x-slot:footer>
            <x-button variant="secondary" onclick="closeModal('modalHapusPetugas')">Batal</x-button>
            <x-button variant="danger" onclick="executeHapusPetugas()">Hapus Petugas</x-button>
        </x-slot:footer>
    </x-modal>
</section>
