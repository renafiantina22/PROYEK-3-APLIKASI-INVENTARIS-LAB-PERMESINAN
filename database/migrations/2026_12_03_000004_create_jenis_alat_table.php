<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jenis_alat', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique()->nullable();
            $table->string('nama', 120);
            $table->enum('kategori', ['Alat besar', 'Alat kecil'])->default('Alat kecil');
            $table->string('jenis_ukur', 60)->default('Alat tangan');
            $table->text('spesifikasi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jenis_alat');
    }
};
