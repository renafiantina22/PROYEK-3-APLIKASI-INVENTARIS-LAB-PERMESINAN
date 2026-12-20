<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_praktikum', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique()->nullable();
            $table->string('nama', 150);
            $table->string('keterangan', 255)->nullable();
            $table->text('deskripsi')->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paket_praktikum');
    }
};
