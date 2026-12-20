<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('komponen_paket', function (Blueprint $table) {
            $table->id();
            $table->foreignId('paket_praktikum_id')
                ->constrained('paket_praktikum')
                ->cascadeOnDelete();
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
        Schema::dropIfExists('komponen_paket');
    }
};
