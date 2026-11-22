<!-- ============ VIEW ADMIN: DATA LAPORAN DARI PETUGAS (FR15, FR16) ============ -->
<section id="v-data-laporan" class="view">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div class="max-w-2xl">
            <div class="flex items-center gap-2 mb-1.5">
                <span class="text-[11px] font-bold text-acc px-2 py-0.5 rounded bg-acc/10 border border-acc/20 uppercase tracking-wide">Panel Administrator</span>
                <span class="text-xs text-mut">FR15 & FR16</span>
            </div>
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
                Monitoring & Koreksi Laporan Lapangan Petugas
            </h1>
            <p class="text-xs sm:text-sm text-mut">
                Pemeriksaan data observasi dan pengangkutan sampah yang diinput oleh Petugas UPK Badan Air untuk mencegah anomali data latih model prediksi.
            </p>
        </div>
    </div>

    <!-- Tabel Data Laporan Petugas (FR15) -->
    <div class="rounded-2xl bg-panel border border-line overflow-hidden shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[750px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-bg/50">
                    <tr>
                        <th class="p-4 font-semibold">ID Laporan</th>
                        <th class="p-4 font-semibold">Titik Lokasi & Waktu</th>
                        <th class="p-4 font-semibold">Petugas Lapangan</th>
                        <th class="p-4 font-semibold text-right">Volume</th>
                        <th class="p-4 font-semibold text-right">Ritase</th>
                        <th class="p-4 font-semibold">Status Validasi</th>
                        <th class="p-4 font-semibold text-right">Tindakan Admin</th>
                    </tr>
                </thead>
                <tbody id="tbodyAdminLaporan">
                    @foreach($sampleReports as $rep)
                        <tr class="row-hover border-b border-line last:border-0" id="admin-rep-row-{{ $rep['id'] }}">
                            <td class="p-4 font-mono text-xs text-mut font-semibold">#LAP-{{ $rep['id'] }}</td>
                            <td class="p-4">
                                <div class="font-semibold text-ink">{{ $rep['spot_name'] }}</div>
                                <div class="text-[11px] text-mut">{{ $rep['waktu'] }} · {{ $rep['wilayah'] }}</div>
                            </td>
                            <td class="p-4 text-xs text-ink font-medium">{{ $rep['petugas'] }}</td>
                            <td class="p-4 text-right font-semibold text-ink num">{{ $rep['volume_ton'] }} ton</td>
                            <td class="p-4 text-right num text-mut">{{ $rep['ritase'] }} rit</td>
                            <td class="p-4">
                                <x-badge :variant="strtolower($rep['status']) === 'siaga' ? 'siaga' : (strtolower($rep['status']) === 'pending' ? 'pending' : 'terverifikasi')">
                                    {{ $rep['status'] }}
                                </x-badge>
                            </td>
                            <td class="p-4 text-right whitespace-nowrap">
                                @if(strtolower($rep['status']) !== 'terverifikasi')
                                    <button type="button" onclick="adminVerifikasiLaporan('{{ $rep['id'] }}')" class="px-2.5 py-1 text-xs rounded-lg bg-grn/10 text-grn border border-grn/20 hover:bg-grn hover:text-white font-medium transition mr-1.5">
                                        Verifikasi
                                    </button>
                                @endif
                                <!-- Edit Laporan Petugas oleh Admin (FR16) -->
                                <button type="button" onclick="adminEditLaporanModal('{{ $rep['id'] }}', '{{ addslashes($rep['spot_name']) }}', '{{ $rep['volume_ton'] }}', '{{ $rep['ritase'] }}', '{{ $rep['status'] }}', '{{ addslashes($rep['catatan']) }}')" class="px-2.5 py-1 text-xs rounded-lg bg-bg border border-line text-ink hover:border-acc hover:text-acc font-medium transition">
                                    Koreksi (FR16)
                                </button>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Edit Laporan oleh Admin (FR16) -->
    <x-modal id="modalAdminEditLaporan" title="Koreksi Data Laporan Petugas (FR16)">
        <form id="formAdminEditLaporan" onsubmit="handleAdminUpdateLaporan(event)" class="space-y-4">
            <input type="hidden" id="adm_edit_lap_id">
            <x-input label="Titik Lokasi" id="adm_edit_lap_titik" type="text" readonly></x-input>
            <div class="grid grid-cols-2 gap-3">
                <x-input label="Koreksi Volume (Ton)" id="adm_edit_lap_tonase" type="number" step="0.1" required></x-input>
                <x-input label="Koreksi Ritase" id="adm_edit_lap_ritase" type="number" required></x-input>
            </div>
            <x-input label="Status Validasi Laporan" id="adm_edit_lap_status" type="select">
                <option value="Terverifikasi">Terverifikasi</option>
                <option value="Pending">Pending / Tinjau Ulang</option>
                <option value="Siaga">Siaga Lonjakan</option>
            </x-input>
            <x-input label="Catatan Lapangan & Koreksi" id="adm_edit_lap_catatan" type="textarea" rows="3"></x-input>
            <div class="flex justify-end gap-2 pt-3 border-t border-line">
                <x-button variant="secondary" onclick="closeModal('modalAdminEditLaporan')">Batal</x-button>
                <x-button variant="primary" type="submit">Simpan Koreksi Admin</x-button>
            </div>
        </form>
    </x-modal>
</section>
