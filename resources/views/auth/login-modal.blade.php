<!-- Modal Login / Ganti Sesi Role -->
<x-modal id="loginModal" title="Pilih Akses Pengguna SiPeka">
    <p class="text-xs text-mut mb-4">
        Pilih peran akses Anda untuk menguji antarmuka operasional (Petugas UPK BA) atau manajemen data (Administrator).
    </p>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        <!-- Petugas UPK BA -->
        <button type="button" onclick="setRole('petugas')" class="p-4 rounded-2xl border border-line bg-surface hover:border-acc text-left transition group relative overflow-hidden active:scale-98">
            <div class="flex items-center justify-between mb-2">
                <span class="w-9 h-9 rounded-xl bg-acc/10 text-acc flex items-center justify-center">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                </span>
                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-panel text-mut border border-line">Petugas Lapangan</span>
            </div>
            <div class="font-head font-extrabold text-ink group-hover:text-acc transition">Petugas UPK BA</div>
            <p class="text-xs text-mut mt-1 leading-relaxed">
                Melihat prediksi volume sampah, status kedaruratan kali/sungai, dan input laporan ritase.
            </p>
        </button>

        <!-- Admin -->
        <button type="button" onclick="setRole('admin')" class="p-4 rounded-2xl border border-line bg-surface hover:border-acc text-left transition group relative overflow-hidden active:scale-98">
            <div class="flex items-center justify-between mb-2">
                <span class="w-9 h-9 rounded-xl bg-panel text-ink flex items-center justify-center border border-line shadow-2xs">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M12 8v8"/><path d="m8 12 4 4 4-4"/></svg>
                </span>
                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-panel text-acc border border-acc/20">Admin Data</span>
            </div>
            <div class="font-head font-extrabold text-ink group-hover:text-acc transition">Administrator</div>
            <p class="text-xs text-mut mt-1 leading-relaxed">
                Kelola master lokasi titik sampah, verifikasi/koreksi laporan petugas, dan master petugas.
            </p>
        </button>
    </div>

    <x-slot:footer>
        <button type="button" onclick="closeModal('loginModal')" class="px-4 py-2 rounded-xl border border-line text-xs font-bold text-mut hover:text-ink">
            Tutup
        </button>
    </x-slot:footer>
</x-modal>
