<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('prediksis', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_spot');
            $table->date('tanggal_prediksi');
            $table->enum('rentang_waktu', ['Harian', 'Mingguan', 'Bulanan'])->default('Harian');
            $table->decimal('volume_prediksi_m3', 8, 2)->default(0);
            $table->enum('status_kedaruratan', ['Normal', 'Waspada', 'Siaga'])->default('Normal');
            $table->integer('rekomendasi_truk')->default(1);
            $table->decimal('beban_kapasitas_persen', 5, 2)->default(0);
            $table->string('versi_model', 100)->default('LinearRegression v2');
            $table->timestamps();

            $table->foreign('id_spot')->references('id_spot')->on('spots')->cascadeOnDelete();
            $table->index(['id_spot', 'tanggal_prediksi']);
            $table->index('status_kedaruratan');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('prediksis');
    }
};
