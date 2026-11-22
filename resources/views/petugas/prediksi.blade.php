<!-- ============ VIEW: PREDIKSI SAMPAH (FR01, FR02, FR09) ============ -->
<section id="v-prediksi" class="view">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-6">
        <div class="max-w-2xl">
            <h1 class="font-head font-extrabold text-2xl sm:text-3xl lg:text-4xl leading-tight text-ink mb-1.5">
                Prediksi Volume Sampah & Kebutuhan Logistik
            </h1>
            <p class="text-xs sm:text-sm text-mut">
                Estimasi hasil model Big Data untuk menentukan kebutuhan armada truk dan personil UPK Badan Air. Asumsi 1 truk = 16 ton/hari, 3 petugas/truk.
            </p>
        </div>

        <!-- Filter Rentang Waktu (FR02, FR09) -->
        <div class="inline-flex p-1 rounded-xl bg-panel border border-line select-none self-start md:self-auto" role="group" aria-label="Pilih Rentang Waktu">
            <button type="button" onclick="setTimeframe('daily')" class="tf-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold transition on" data-tf="daily">
                Harian (7 Hari)
            </button>
            <button type="button" onclick="setTimeframe('weekly')" class="tf-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold transition" data-tf="weekly">
                Mingguan (4 Pekan)
            </button>
            <button type="button" onclick="setTimeframe('monthly')" class="tf-btn px-3.5 py-1.5 rounded-lg text-xs font-semibold transition" data-tf="monthly">
                Bulanan (6 Bulan)
            </button>
        </div>
    </div>

    <!-- Tabel Prediksi per Wilayah Kota Administrasi -->
    <div class="rounded-2xl bg-panel border border-line overflow-hidden shadow-sm mb-6">
        <div class="overflow-x-auto">
            <table class="w-full text-sm min-w-[720px]">
                <thead class="text-left text-mut text-xs border-b border-line bg-bg/50">
                    <tr>
                        <th class="p-4 font-semibold">Wilayah Kota</th>
                        <th class="p-4 font-semibold">Tren Prediksi</th>
                        <th class="p-4 font-semibold text-right" id="thAvg">Rata-rata (ton/hari)</th>
                        <th class="p-4 font-semibold text-right">Perubahan</th>
                        <th class="p-4 font-semibold text-right">Kebutuhan Truk</th>
                        <th class="p-4 font-semibold text-right">Petugas UPK</th>
                        <th class="p-4 font-semibold">Status Kedaruratan</th>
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
