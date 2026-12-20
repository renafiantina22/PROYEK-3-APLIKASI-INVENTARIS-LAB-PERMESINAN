<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bahan_habis_pakai', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama', 120);
            $table->string('merek', 100)->nullable();
            $table->text('spesifikasi')->nullable();
            $table->string('satuan', 30);
            $table->enum('sifat', ['Sekali habis', 'Pakai ulang'])->default('Sekali habis');
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedInteger('min_stok')->default(0);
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
            $table->enum('status', ['Tersedia', 'Stok menipis', 'Habis'])->default('Tersedia');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_habis_pakai');
    }
};
