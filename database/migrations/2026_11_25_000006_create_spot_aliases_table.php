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
        Schema::create('spot_aliases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_spot');
            $table->string('nama_fitur_model');
            $table->decimal('bobot', 3, 2)->default(1.00);
            $table->timestamps();

            $table->foreign('id_spot')->references('id_spot')->on('spots')->cascadeOnDelete();
            $table->index('nama_fitur_model');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('spot_aliases');
    }
};
