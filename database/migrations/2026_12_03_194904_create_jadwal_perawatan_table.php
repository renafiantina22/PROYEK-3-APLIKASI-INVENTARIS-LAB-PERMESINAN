<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_perawatan', function (Blueprint $table) {
            $table->id('id_jadwal');

            $table->foreignId('unit_alat_id')
                ->constrained('unit_alat')
                ->restrictOnDelete();

            $table->string('jenis_perawatan');
            $table->string('periode');
            $table->date('tanggal_terakhir')->nullable();
            $table->date('jadwal_berikutnya');
            $table->string('status_jadwal');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_perawatan');
    }
};