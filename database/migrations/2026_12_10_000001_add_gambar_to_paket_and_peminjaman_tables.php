<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paket_praktikum', function (Blueprint $table) {
            $table->string('gambar', 255)->nullable()->after('is_aktif');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->string('gambar_serah', 255)->nullable()->after('diverifikasi_pada');
        });

        Schema::table('pengembalian', function (Blueprint $table) {
            $table->string('gambar', 255)->nullable()->after('catatan');
        });
    }

    public function down(): void
    {
        Schema::table('pengembalian', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });

        Schema::table('peminjaman', function (Blueprint $table) {
            $table->dropColumn('gambar_serah');
        });

        Schema::table('paket_praktikum', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });
    }
};
