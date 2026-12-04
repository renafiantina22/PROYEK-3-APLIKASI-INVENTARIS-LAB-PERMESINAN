<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_inventaris', function (Blueprint $table) {
            $table->id('id_laporan');
            $table->foreignId('admin_id')
                ->constrained('admin')
                ->restrictOnDelete();

            $table->string('nomor_dokumen');
            $table->longText('isi_laporan');
            $table->string('kategori_periode');
            $table->string('periode');
            $table->text('catatan_pengantar')->nullable();

            $table->string('status_laporan');
            $table->string('keputusan_kalab')->nullable();
            $table->string('status_kalab')->nullable();
            $table->text('catatan_revisi')->nullable();
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('laporan_inventaris');
    }
};
