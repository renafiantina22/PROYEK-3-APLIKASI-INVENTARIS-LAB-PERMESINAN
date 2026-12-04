<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('serah_unit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('peminjaman_id')
                ->constrained('peminjaman')
                ->cascadeOnDelete();
            $table->foreignId('rincian_peminjaman_id')
                ->nullable()
                ->constrained('rincian_peminjaman')
                ->nullOnDelete();
            $table->foreignId('unit_alat_id')
                ->constrained('unit_alat')
                ->restrictOnDelete();
            $table->foreignId('diserahkan_oleh')
                ->nullable()
                ->constrained('plp_teknisi')
                ->nullOnDelete();
            $table->timestamp('waktu_serah');
            $table->enum('kondisi_awal', ['Baik', 'Rusak'])->default('Baik');
            $table->boolean('lengkap_awal')->default(true);
            $table->boolean('bersih_awal')->default(true);
            $table->string('catatan_awal', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('serah_unit');
    }
};
