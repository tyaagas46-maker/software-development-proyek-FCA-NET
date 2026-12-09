<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_tagihan')
                ->constrained('tagihan')
                ->restrictOnDelete();
            $table->unsignedInteger('jumlah_bayar');
            $table->enum('metode', ['tunai', 'transfer']);
            $table->date('tanggal_bayar');
            $table->text('catatan')->nullable();
            $table->foreignId('dicatat_oleh')
                ->constrained('users')
                ->restrictOnDelete();
            $table->timestamp('dibatalkan_pada')->nullable();
            $table->timestamps();

            // Index mempercepat perhitungan total bayar yang belum dibatalkan
            $table->index(['id_tagihan', 'dibatalkan_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};