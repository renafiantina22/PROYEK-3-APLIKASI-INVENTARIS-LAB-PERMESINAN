<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('catatan_perawatan', function (Blueprint $table) {
            $table->id('id_catatan');

            $table->foreignId('unit_alat_id')
                ->constrained('unit_alat')
                ->restrictOnDelete();

            $table->dateTime('tanggal_jam');
            $table->string('jenis_perawatan');
            $table->text('checklist_kerja')->nullable();
            $table->text('komponen_diganti')->nullable();
            $table->date('perawatan_berikutnya')->nullable();
            $table->string('kondisi_setelah');
            $table->text('catatan')->nullable();
            $table->string('foto')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('catatan_perawatan');
    }
};