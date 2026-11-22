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
        Schema::create('spots', function (Blueprint $table) {
            $table->id('id_spot');
            $table->integer('kode_kab');
            $table->string('wilayah_grup');
            $table->string('lps');
            $table->string('kab');
            $table->string('kec')->nullable();
            $table->string('kel');
            $table->enum('status_lahan', ['Pemda', 'Pengembang']);
            $table->integer('luas_lahan')->nullable();
            $table->enum('alat_berat', ['Ya', 'Tidak', 'Tidak Diketahui']);
            $table->enum('truk', ['Ya', 'Tidak', 'Tidak Diketahui']);
            $table->string('nama_koordinator')->nullable();
            $table->decimal('lat', 12, 8);
            $table->decimal('lng', 12, 8);
            $table->enum('kat', ['Rutin', 'Khusus']);
            $table->text('foto_url')->nullable();
            $table->text('marker_icon')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spots');
    }
};
