<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rincian_peminjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')
                ->constrained('peminjaman')
                ->cascadeOnDelete();
            $table->foreignId('pilihan_paket_id')
                ->nullable()
                ->constrained('pilihan_paket')
                ->nullOnDelete();
            $table->enum('tipe_item', ['alat', 'bahan']);
            $table->foreignId('jenis_alat_id')
                ->nullable()
                ->constrained('jenis_alat')
                ->restrictOnDelete();
            $table->foreignId('bahan_habis_pakai_id')
                ->nullable()
                ->constrained('bahan_habis_pakai')
                ->restrictOnDelete();
            $table->unsignedInteger('jumlah')->default(1);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_peminjaman');
    }
};
