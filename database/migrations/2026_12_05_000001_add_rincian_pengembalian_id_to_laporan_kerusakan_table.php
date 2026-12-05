<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->foreignId('rincian_pengembalian_id')
                ->nullable()
                ->after('bahan_habis_pakai_id')
                ->constrained('rincian_pengembalian')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropConstrainedForeignId('rincian_pengembalian_id');
        });
    }
};
