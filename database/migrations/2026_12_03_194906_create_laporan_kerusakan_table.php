<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('laporan_kerusakan', function (Blueprint $table) {
            $table->id('id_kerusakan');

            $table->foreignId('unit_alat_id')
                ->nullable()
                ->constrained('unit_alat')
                ->restrictOnDelete();

            $table->foreignId('bahan_habis_pakai_id')
                ->nullable()
                ->constrained('bahan_habis_pakai')
                ->restrictOnDelete();

            // Relasi dengan PLP/TEKNISI
            $table->foreignId('plp_teknisi_id')
                ->nullable()
                ->constrained('plp_teknisi')
                ->restrictOnDelete();

            $table->string('nama_alat_unit');
            $table->string('bagian_rusak');
            $table->text('penyebab')->nullable();
            $table->string('tingkat_kerusakan');
            $table->string('ditemukan_saat')->nullable();
            $table->text('deskripsi_kerusakan');
            $table->string('foto_kerusakan')->nullable();
            $table->text('tindak_lanjut')->nullable();
            $table->text('catatan_pemeriksaan')->nullable();
            $table->string('foto_tindak_lanjut')->nullable();
            $table->string('status');
            $table->string('status_kalab')->nullable();
            $table->dateTime('waktu_kalab')->nullable();
            $table->text('catatan_revisi')->nullable();

            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("
                ALTER TABLE laporan_kerusakan
                ADD CONSTRAINT chk_laporan_kerusakan_xor
                CHECK (
                    (unit_alat_id IS NOT NULL AND bahan_habis_pakai_id IS NULL)
                    OR
                    (unit_alat_id IS NULL AND bahan_habis_pakai_id IS NOT NULL)
                )
            ");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_kerusakan');
    }
};
