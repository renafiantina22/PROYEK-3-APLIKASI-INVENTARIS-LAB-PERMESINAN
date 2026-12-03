<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('unit_alat', function (Blueprint $table) {
            $table->id();
            $table->string('kode_inventaris', 30)->unique();
            $table->string('merek', 100)->nullable();
            $table->foreignId('jenis_alat_id')
                ->constrained('jenis_alat')
                ->restrictOnDelete();
            $table->foreignId('area_id')
                ->constrained('area_penyimpanan')
                ->restrictOnDelete();
            $table->foreignId('lemari_id')
                ->nullable()
                ->constrained('lemari_penyimpanan')
                ->nullOnDelete();
            $table->foreignId('rak_id')
                ->nullable()
                ->constrained('rak_penyimpanan')
                ->nullOnDelete();
            $table->enum('kondisi', ['Baik', 'Rusak'])->default('Baik');
            $table->enum('status', ['Tersedia', 'Dipinjam', 'Tidak tersedia'])->default('Tersedia');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_alat');
    }
};
