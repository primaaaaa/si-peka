<!-- Modal Login / Ganti Sesi (FR10 & FR21) -->
<x-modal id="loginModal" title="Pilih Akses Pengguna SiPeka">
    <p class="text-xs text-mut mb-4">
        Pilih peran akses Anda untuk menguji antarmuka operasional (Petugas UPK BA) atau manajemen data (Admin).
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <!-- Petugas UPK BA -->
        <button type="button" onclick="setRole('petugas')" class="p-4 rounded-xl border border-line bg-bg hover:border-acc text-left transition group relative overflow-hidden">
            <div class="flex items-center justify-between mb-2">
                <span class="w-8 h-8 rounded-lg bg-acc/10 text-acc flex items-center justify-center">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-panel text-mut border border-line">Lapangan</span>
            </div>
            <div class="font-head font-bold text-ink group-hover:text-acc transition">Petugas UPK BA</div>
            <p class="text-xs text-mut mt-1 leading-relaxed">
                Melihat prediksi volume sampah, status kedaruratan kali/sungai, dan input laporan ritase.
            </p>
        </button>

        <!-- Admin -->
        <button type="button" onclick="setRole('admin')" class="p-4 rounded-xl border border-line bg-bg hover:border-acc text-left transition group relative overflow-hidden">
            <div class="flex items-center justify-between mb-2">
                <span class="w-8 h-8 rounded-lg bg-panel text-ink flex items-center justify-center border border-line">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M12 8v8"/><path d="m8 12 4 4 4-4"/></svg>
                </span>
                <span class="text-[10px] px-2 py-0.5 rounded-full bg-panel text-mut border border-line">Manajemen</span>
            </div>
            <div class="font-head font-bold text-ink group-hover:text-acc transition">Administrator</div>
            <p class="text-xs text-mut mt-1 leading-relaxed">
                Kelola master lokasi titik sampah, verifikasi/koreksi laporan petugas, dan master petugas.
            </p>
        </button>
    </div>

    <x-slot:footer>
        <x-button variant="secondary" onclick="closeModal('loginModal')">Tutup</x-button>
    </x-slot:footer>
</x-modal>
