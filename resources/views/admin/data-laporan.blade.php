<!-- ============ VIEW ADMIN: DATA LAPORAN DARI PETUGAS ============ -->
<section id="v-data-laporan" class="view space-y-6">
    <div class="max-w-2xl">
        <div class="flex items-center gap-2 mb-2">
            <span class="text-[11px] font-bold text-acc px-2.5 py-0.5 rounded-lg bg-acc/10 border border-acc/20 tracking-normal">
                Panel Administrator
            </span>
        </div>
        <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
            Monitoring & Koreksi Laporan Lapangan Petugas
        </h1>
        <p class="text-xs sm:text-sm text-mut mt-1">
            Pemeriksaan data observasi dan pengangkutan sampah yang diinput oleh Petugas UPK Badan Air untuk mencegah anomali data latih model prediksi.
        </p>
    </div>

    <!-- Search & Filter Bar Data Laporan -->
    <div class="p-4 rounded-3xl bg-panel border border-line shadow-subtle flex flex-col sm:flex-row gap-3 items-center justify-between">
        <div class="relative w-full sm:w-80">
            <svg class="absolute left-3.5 top-3.5 w-4 h-4 text-mut" fill="none" stroke="currentColor" viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input type="text" id="adminSearchLaporan" oninput="adminFilterLaporan()" placeholder="Cari titik kali atau petugas..." class="w-full pl-10 pr-4 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink placeholder:text-mut focus:border-acc focus:ring-1 focus:ring-acc transition outline-none">
        </div>
        <div class="text-xs text-mut flex items-center gap-2 w-full sm:w-auto justify-end">
            <span class="font-bold">Status:</span>
            <select id="adminStatusLaporanFilter" onchange="adminFilterLaporan()" class="px-3.5 py-2 rounded-2xl bg-surface border border-line text-ink text-xs focus:border-acc font-bold outline-none cursor-pointer">
                <option value="">Semua Status</option>
                <option value="pending">Pending</option>
                <option value="terverifikasi">Terverifikasi</option>
                <option value="siaga">Siaga</option>
            </select>
        </div>
    </div>

    <!-- Tabel Data Laporan Petugas -->
    <div class="rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[780px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-surface/50">
                    <tr>
                        <th class="p-4 font-bold">ID Laporan</th>
                        <th class="p-4 font-bold">Titik Lokasi & Waktu</th>
                        <th class="p-4 font-bold">Petugas Lapangan</th>
                        <th class="p-4 font-bold text-right">Volume</th>
                        <th class="p-4 font-bold text-right">Ritase</th>
                        <th class="p-4 font-bold">Status Validasi</th>
                        <th class="p-4 font-bold text-right">Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdminLaporan">
                    @foreach($sampleReports as $rep)
                        <tr class="admin-rep-row row-hover border-b border-line last:border-0"
                            id="admin-rep-row-{{ $rep['id'] }}"
                            data-search="{{ strtolower($rep['spot_name']) }} {{ strtolower($rep['petugas']) }} {{ strtolower($rep['wilayah']) }}"
                            data-status="{{ strtolower($rep['status']) }}">
                            <td class="p-4 font-mono text-xs text-mut font-bold">#LAP-{{ $rep['id'] }}</td>
                            <td class="p-4">
                                <div class="font-bold text-ink">{{ $rep['spot_name'] }}</div>
                                <div class="text-[11px] text-mut">{{ $rep['waktu'] }} · {{ $rep['wilayah'] }}</div>
                            </td>
                            <td class="p-4 text-xs text-ink font-semibold">{{ $rep['petugas'] }}</td>
                            <td class="p-4 text-right font-extrabold text-ink num">{{ $rep['volume_ton'] }} ton</td>
                            <td class="p-4 text-right num text-mut font-semibold">{{ $rep['ritase'] }} rit</td>
                            <td class="p-4">
                                <x-badge :variant="strtolower($rep['status']) === 'siaga' ? 'siaga' : (strtolower($rep['status']) === 'pending' ? 'pending' : 'terverifikasi')">
                                    {{ $rep['status'] }}
                                </x-badge>
                            </td>
                            <td class="p-4 text-right whitespace-nowrap">
                                @if(strtolower($rep['status']) !== 'terverifikasi')
                                    <button type="button" onclick="adminVerifikasiLaporan('{{ $rep['id'] }}')" class="px-3 py-1.5 text-xs rounded-xl bg-emerald-500/10 text-emerald-600 border border-emerald-500/20 hover:bg-emerald-600 hover:text-white font-bold transition active:scale-95 shadow-2xs mr-1.5">
                                        Verifikasi
                                    </button>
                                @endif
                                <!-- Edit Laporan Petugas oleh Admin -->
                                <button type="button"
                                    onclick="triggerAdminEditLaporan(this)"
                                    data-id="{{ $rep['id'] }}"
                                    data-spot="{{ htmlspecialchars($rep['spot_name'], ENT_QUOTES) }}"
                                    data-tonase="{{ $rep['volume_ton'] }}"
                                    data-ritase="{{ $rep['ritase'] }}"
                                    data-status="{{ htmlspecialchars($rep['status'], ENT_QUOTES) }}"
                                    data-catatan="{{ htmlspecialchars($rep['catatan'], ENT_QUOTES) }}"
                                    class="px-3 py-1.5 text-xs rounded-xl bg-surface border border-line text-ink hover:border-acc hover:text-acc font-bold transition active:scale-95 shadow-2xs mr-1.5">
                                    Koreksi
                                </button>
                                <!-- Hapus Laporan oleh Admin -->
                                <button type="button"
                                    onclick="adminHapusLaporan('{{ $rep['id'] }}')"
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

    <!-- Modal Edit Laporan oleh Admin -->
    <x-modal id="modalAdminEditLaporan" title="Koreksi Data Laporan Petugas">
        <form id="formAdminEditLaporan" onsubmit="handleAdminUpdateLaporan(event)" class="space-y-4">
            <input type="hidden" id="adm_edit_lap_id">
            <div>
                <label for="adm_edit_lap_titik" class="block text-xs font-bold text-ink mb-1.5">Titik Lokasi</label>
                <input type="text" id="adm_edit_lap_titik" readonly class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface/60 border border-line text-mut font-semibold">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="adm_edit_lap_tonase" class="block text-xs font-bold text-ink mb-1.5">Koreksi Volume (Ton)</label>
                    <input type="number" step="0.1" id="adm_edit_lap_tonase" placeholder="15.5" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none num placeholder:text-mut/50">
                </div>
                <div>
                    <label for="adm_edit_lap_ritase" class="block text-xs font-bold text-ink mb-1.5">Koreksi Ritase</label>
                    <input type="number" id="adm_edit_lap_ritase" placeholder="2" required class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none num placeholder:text-mut/50">
                </div>
            </div>
            <div>
                <label for="adm_edit_lap_status" class="block text-xs font-bold text-ink mb-1.5">Status Validasi Laporan</label>
                <select id="adm_edit_lap_status" class="w-full px-3.5 py-2.5 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none font-bold">
                    <option value="Terverifikasi">Terverifikasi</option>
                    <option value="Pending">Pending / Tinjau Ulang</option>
                    <option value="Siaga">Siaga Lonjakan</option>
                </select>
            </div>
            <div>
                <label for="adm_edit_lap_catatan" class="block text-xs font-bold text-ink mb-1.5">Catatan Lapangan & Koreksi</label>
                <textarea id="adm_edit_lap_catatan" rows="3" placeholder="Tambahkan catatan koreksi atau catatan observasi..." class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-2xl bg-surface border border-line text-ink focus:border-acc focus:ring-1 focus:ring-acc transition outline-none resize-none"></textarea>
            </div>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <button type="button" onclick="closeModal('modalAdminEditLaporan')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
                    Batal
                </button>
                <button type="submit" class="px-4 py-2 rounded-xl bg-acc text-white font-bold text-xs shadow-sm shadow-acc/20 active:scale-95">
                    Simpan Koreksi Admin
                </button>
            </div>
        </form>
    </x-modal>
</section>
