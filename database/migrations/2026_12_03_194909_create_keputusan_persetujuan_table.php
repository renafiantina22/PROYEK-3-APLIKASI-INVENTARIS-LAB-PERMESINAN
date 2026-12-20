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
        Schema::create('keputusan_persetujuan', function (Blueprint $table) {
            $table->id('id_keputusan');

            $table->foreignId('kalab_id')
                ->constrained('kalab')
                ->restrictOnDelete();

            $table->foreignId('laporan_id')
                ->nullable()
                ->constrained('laporan_inventaris', 'id_laporan')
                ->nullOnDelete();

            $table->foreignId('laporan_kerusakan_id')
                ->nullable()
                ->constrained('laporan_kerusakan', 'id_kerusakan')
                ->nullOnDelete();

            $table->string('keputusan');
            $table->dateTime('waktu');
            $table->text('catatan_revisi')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keputusan_persetujuan');
    }

};
