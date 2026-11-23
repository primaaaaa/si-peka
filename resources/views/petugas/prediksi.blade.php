<!-- ============ VIEW: PREDIKSI SAMPAH ============ -->
<section id="v-prediksi" class="view space-y-6">
    <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <div class="max-w-2xl">
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink tracking-tight">
                Prediksi Volume Sampah & Alokasi Armada
            </h1>
            <p class="text-xs sm:text-sm text-mut mt-1">
                Estimasi hasil model Big Data ({{ $mlMeta['model'] ?? 'LinearRegression' }} {{ $mlMeta['versi_fitur'] ?? 'v2' }}) untuk menentukan kebutuhan armada truk dan personil UPK Badan Air. Asumsi dasar 1 unit truk = 16 m³/hari, 3 personil/truk.
            </p>
        </div>

        <!-- Filter Rentang Waktu (Berurut Sejajar Kiri ke Kanan, Bersih Tanpa Scrollbar Geser) -->
        <div class="shrink-0 self-start lg:self-auto">
            <div class="inline-flex items-center gap-1 p-1 rounded-2xl bg-surface border border-line select-none shadow-2xs" role="group" aria-label="Pilih Rentang Waktu">
                <button type="button" onclick="setTimeframe('daily')" class="tf-btn px-4 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap active:scale-95 bg-acc text-white shadow-xs" data-tf="daily">
                    Harian (7 Hari)
                </button>
                <button type="button" onclick="setTimeframe('weekly')" class="tf-btn px-4 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap active:scale-95 text-mut hover:text-ink" data-tf="weekly">
                    Mingguan (4 Pekan)
                </button>
                <button type="button" onclick="setTimeframe('monthly')" class="tf-btn px-4 py-2 rounded-xl text-xs font-bold transition whitespace-nowrap active:scale-95 text-mut hover:text-ink" data-tf="monthly">
                    Bulanan (6 Bulan)
                </button>
            </div>
        </div>
    </div>

    <!-- Tabel Prediksi per Wilayah Kota Administrasi -->
    <div class="rounded-3xl bg-panel border border-line overflow-hidden shadow-subtle">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[760px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-surface/50">
                    <tr>
                        <th class="p-4 font-bold">Wilayah Kota</th>
                        <th class="p-4 font-bold">Tren Prediksi</th>
                        <th class="p-4 font-bold text-right" id="thAvg">Rata-rata (m³/hari)</th>
                        <th class="p-4 font-bold text-right">Perubahan</th>
                        <th class="p-4 font-bold text-right">Kebutuhan Truk</th>
                        <th class="p-4 font-bold text-right">Petugas UPK</th>
                        <th class="p-4 font-bold">Status Kedaruratan</th>
                    </tr>
                </thead>
                <tbody id="tbodyPrediksi">
                    <!-- Dynamic rendering via JavaScript drawP() -->
                </tbody>
            </table>
        </div>
    </div>

    <!-- Kotak Analisis & Rekomendasi Resource Model -->
    <div class="grid sm:grid-cols-3 gap-5" id="recsPrediksi">
        <!-- Dynamic rendering via drawP() -->
    </div>
</section>
