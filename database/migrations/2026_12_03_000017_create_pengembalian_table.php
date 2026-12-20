<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengembalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')
                ->unique()
                ->constrained('peminjaman')
                ->cascadeOnDelete();
            $table->foreignId('diterima_oleh')
                ->nullable()
                ->constrained('plp_teknisi')
                ->nullOnDelete();
            $table->timestamp('waktu_kembali');
            $table->enum('hasil', ['Lengkap, baik', 'Rusak', 'Hilang', 'Rusak & Hilang'])->default('Lengkap, baik');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengembalian');
    }
};
