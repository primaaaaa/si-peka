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
        Schema::create('laporans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_spot')->nullable();
            $table->string('spot_name');
            $table->string('wilayah');
            $table->string('petugas');
            $table->decimal('volume_ton', 8, 2);
            $table->integer('ritase')->default(1);
            $table->string('status')->default('Pending');
            $table->string('waktu')->nullable();
            $table->string('kondisi')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->foreign('id_spot')->references('id_spot')->on('spots')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporans');
    }
};
