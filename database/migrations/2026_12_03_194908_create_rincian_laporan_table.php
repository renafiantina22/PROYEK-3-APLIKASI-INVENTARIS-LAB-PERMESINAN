<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    public function up(): void
    {
        Schema::create('rincian_laporan', function (Blueprint $table) {
            $table->id('id_rincian_lap');

            $table->foreignId('laporan_id')
                ->constrained('laporan_inventaris', 'id_laporan')
                ->cascadeOnDelete();

            $table->foreignId('bahan_habis_pakai_id')->nullable()
                ->constrained('bahan_habis_pakai')
                ->nullOnDelete();

            $table->string('nama_item_salinan');
            $table->string('kategori_salinan');
            $table->text('spesifikasi_salinan')->nullable();
            $table->string('lokasi_salinan')->nullable();
            $table->string('kondisi_stok_salinan')->nullable();
            $table->string('status_salinan')->nullable();
            $table->text('tinjauan_kalab')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_laporan');
    }

};
