<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rincian_peminjaman', function (Blueprint $table) {
            $table->foreignId('unit_alat_id')
                ->nullable()
                ->after('jenis_alat_id')
                ->constrained('unit_alat')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('rincian_peminjaman', function (Blueprint $table) {
            $table->dropConstrainedForeignId('unit_alat_id');
        });
    }
};
