<!-- ============ VIEW ADMIN: MASTER DATA PETUGAS ============ -->
<section id="v-master-petugas" class="view space-y-6">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-2">
                <span class="text-[11px] font-bold text-acc px-2.5 py-0.5 rounded-lg bg-acc/10 border border-acc/20 tracking-normal">
                    Panel Administrator
                </span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
                Master Data Petugas Lapangan UPK Badan Air
            </h1>
            <p class="text-xs sm:text-sm text-mut mt-1">
                Manajemen data personil kebersihan, posko penugasan, kontak operasional, dan lokasi tugas aktif di lapangan.
            </p>
        </div>
        <!-- Tombol Tambah Petugas Baru -->
        <button type="button" onclick="openModal('modalTambahPetugas')" class="px-4 py-2.5 rounded-2xl bg-acc hover:bg-acc/90 text-white font-bold text-xs sm:text-sm shadow-md shadow-acc/20 flex items-center gap-2 transition active:scale-95 shrink-0">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
            Tambah Petugas Baru
        </button>
    </div>

    <!-- Search & Filter Bar Petugas -->
    <div class="p-4 rounded-3xl bg-panel border border-line shadow-subtle flex flex-col sm:flex-row gap-3 items-center justify-between">
        <div class="relative w-full sm:w-80">
            <svg class="absolute left-3.5 top-3.5 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="adminSearchPetugas" oninput="adminFilterPetugas()" placeholder="Cari nama, posko, atau tugas..." class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
        </div>
        <div class="text-xs text-mut flex items-center gap-2 w-full sm:w-auto justify-end">
            <span class="font-bold">Status:</span>
            <select id="adminStatusPetugasFilter" onchange="adminFilterPetugas()" class="px-3.5 py-2 rounded-2xl bg-surface border border-line text-ink text-xs focus:border-acc font-bold outline-none cursor-pointer">
                <option value="">Semua Status</option>
                <option value="aktif">Aktif</option>
                <option value="cuti">Cuti</option>
                <option value="standby">Standby</option>
            </select>
        </div>
    </div>

    <!-- Tabel Master Petugas -->
    <div class="rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[780px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-surface/50">
                    <tr>
                        <th class="p-4 font-bold">ID Petugas</th>
                        <th class="p-4 font-bold">Nama Petugas</th>
                        <th class="p-4 font-bold">Posko & Wilayah</th>
                        <th class="p-4 font-bold">Kontak HP</th>
                        <th class="p-4 font-bold">Tugas Titik Aktif</th>
                        <th class="p-4 font-bold">Status</th>
                        <th class="p-4 font-bold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdminPetugas">
                    @foreach($samplePetugas as $p)
                        <tr class="admin-petugas-row row-hover border-b border-line last:border-0"
                            id="row-petugas-{{ $p['id'] }}"
                            data-search="{{ strtolower($p['nama']) }} {{ strtolower($p['posko']) }} {{ strtolower($p['wilayah']) }} {{ strtolower($p['tugas_aktif']) }}"
                            data-status="{{ strtolower($p['status']) }}">
                            <td class="p-4 font-mono text-xs text-mut font-bold">{{ $p['id'] }}</td>
                            <td class="p-4 font-bold text-ink">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-surface border border-line flex items-center justify-center text-xs font-bold text-ink shadow-2xs shrink-0">
                                        {{ substr($p['nama'], 0, 1) }}
                                    </div>
                                    <span>{{ $p['nama'] }}</span>
                                </div>
                            </td>
                            <td class="p-4 text-xs">
                                <div class="text-ink font-bold">{{ $p['posko'] }}</div>
                                <div class="text-mut">{{ $p['wilayah'] }}</div>
                            </td>
                            <td class="p-4 text-xs font-mono text-mut font-semibold">{{ $p['telepon'] }}</td>
                            <td class="p-4 text-xs text-ink font-bold">{{ $p['tugas_aktif'] }}</td>
                            <td class="p-4">
                                <x-badge :variant="$p['status'] === 'Aktif' ? 'aktif' : ($p['status'] === 'Cuti' ? 'waspada' : 'mut')">
                                    {{ $p['status'] }}
                                </x-badge>
                            </td>
                            <td class="p-4 text-right whitespace-nowrap">
                                <!-- Edit -->
                                <button type="button"
                                    onclick="triggerEditPetugas(this)"
                                    data-id="{{ $p['id'] }}"
                                    data-nama="{{ htmlspecialchars($p['nama'], ENT_QUOTES) }}"
                                    data-wilayah="{{ htmlspecialchars($p['wilayah'], ENT_QUOTES) }}"
                                    data-posko="{{ htmlspecialchars($p['posko'], ENT_QUOTES) }}"
                                    data-telp="{{ $p['telepon'] }}"
                                    data-status="{{ $p['status'] }}"
                                    data-tugas="{{ htmlspecialchars($p['tugas_aktif'], ENT_QUOTES) }}"
                                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                                    Edit
                                </button>
                                <!-- Hapus -->
                                <button type="button"
                                    onclick="triggerHapusPetugas(this)"
                                    data-id="{{ $p['id'] }}"
                                    data-nama="{{ htmlspecialchars($p['nama'], ENT_QUOTES) }}"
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

    <!-- Modal Tambah Petugas Baru -->
    <x-modal id="modalTambahPetugas" title="Tambah Petugas Baru">
        <form id="formTambahPetugas" onsubmit="handleAdminTambahPetugas(event)" class="space-y-4">
            <x-input label="Nama Lengkap Petugas" id="pet_nama" required placeholder="Contoh: Joko Widodo"></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Wilayah Penugasan" id="pet_wilayah" type="select" required>
                    <option value="Jakarta Pusat">Jakarta Pusat</option>
                    <option value="Jakarta Utara">Jakarta Utara</option>
                    <option value="Jakarta Barat">Jakarta Barat</option>
                    <option value="Jakarta Selatan">Jakarta Selatan</option>
                    <option value="Jakarta Timur">Jakarta Timur</option>
                </x-input>
                <x-input label="Nomor Telepon / WhatsApp" id="pet_telp" required placeholder="0812-xxxx-xxxx"></x-input>
            </div>
            <x-input label="Posko Operasional" id="pet_posko" required placeholder="Contoh: Posko Cempaka Putih"></x-input>
            <x-input label="Penugasan Titik Saluran" id="pet_tugas" required placeholder="Contoh: Sungai Utan Kayu"></x-input>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalTambahPetugas')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-xs shadow-sm shadow-acc/20 active:scale-95">
                    Simpan Petugas Baru
                </button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Edit Petugas -->
    <x-modal id="modalEditPetugas" title="Edit Data Petugas">
        <form id="formEditPetugas" onsubmit="handleAdminUpdatePetugas(event)" class="space-y-4">
            <input type="hidden" id="edit_pet_id">
            <x-input label="Nama Lengkap Petugas" id="edit_pet_nama" required></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Wilayah Penugasan" id="edit_pet_wilayah" type="select" required>
                    <option value="Jakarta Pusat">Jakarta Pusat</option>
                    <option value="Jakarta Utara">Jakarta Utara</option>
                    <option value="Jakarta Barat">Jakarta Barat</option>
                    <option value="Jakarta Selatan">Jakarta Selatan</option>
                    <option value="Jakarta Timur">Jakarta Timur</option>
                </x-input>
                <x-input label="Status Keaktifan" id="edit_pet_status" type="select">
                    <option value="Aktif">Aktif Bertugas</option>
                    <option value="Cuti">Sedang Cuti</option>
                    <option value="Standby">Standby Cadangan</option>
                </x-input>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Posko" id="edit_pet_posko" required></x-input>
                <x-input label="Nomor Telepon" id="edit_pet_telp" required></x-input>
            </div>
            <x-input label="Penugasan Titik Saluran" id="edit_pet_tugas" required></x-input>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalEditPetugas')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-xs shadow-sm shadow-acc/20 active:scale-95">
                    Update Petugas
                </button>
            </div>
        </form>
    </x-modal>

    <!-- Modal Hapus Petugas -->
    <x-modal id="modalHapusPetugas" title="Konfirmasi Hapus Petugas">
        <div class="space-y-4">
            <p class="text-xs sm:text-sm text-ink leading-relaxed">
                Apakah Anda yakin ingin menghapus petugas <strong id="hapus_pet_nama" class="text-acc"></strong> (<span id="hapus_pet_id"></span>)?
            </p>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalHapusPetugas')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="button" onclick="executeHapusPetugas()" class="px-4 py-2 rounded-xl bg-red-600 text-white font-bold text-xs shadow-sm shadow-red-600/20 active:scale-95">
                    Hapus Petugas
                </button>
            </div>
        </div>
    </x-modal>
</section>
