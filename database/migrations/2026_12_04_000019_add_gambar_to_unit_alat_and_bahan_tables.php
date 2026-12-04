<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('unit_alat', function (Blueprint $table) {
            $table->string('gambar', 255)->nullable()->after('catatan');
        });

        Schema::table('bahan_habis_pakai', function (Blueprint $table) {
            $table->string('gambar', 255)->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('bahan_habis_pakai', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });

        Schema::table('unit_alat', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });
    }
};
