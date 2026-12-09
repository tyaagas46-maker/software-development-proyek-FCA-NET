<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tagihan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_pelanggan')
                ->constrained('pelanggan')
                ->restrictOnDelete();
            $table->string('periode', 7); // Format YYYY-MM, contoh: 2026-12
            $table->unsignedInteger('jumlah_tagihan');
            $table->date('jatuh_tempo');
            $table->timestamps();

            // Jaminan di level database: 1 pelanggan max 1 tagihan per periode
            $table->unique(['id_pelanggan', 'periode'], 'tagihan_pelanggan_periode_unique');
            $table->index('periode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tagihan');
    }
};