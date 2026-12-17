<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->text('catatan_penyelesaian')->nullable()->after('catatan_revisi');
            $table->string('foto_penyelesaian')->nullable()->after('catatan_penyelesaian');
            $table->dateTime('waktu_selesai')->nullable()->after('foto_penyelesaian');
        });
    }

    public function down(): void
    {
        Schema::table('laporan_kerusakan', function (Blueprint $table) {
            $table->dropColumn([
                'catatan_penyelesaian',
                'foto_penyelesaian',
                'waktu_selesai',
            ]);
        });
    }
};
