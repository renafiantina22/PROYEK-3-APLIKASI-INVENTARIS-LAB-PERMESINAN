<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jenis_alat', function (Blueprint $table) {
            $table->string('gambar', 255)->nullable()->after('spesifikasi');
        });

        $jenisRows = DB::table('jenis_alat')->get(['id', 'kategori', 'jenis_ukur']);

        foreach ($jenisRows as $jenis) {
            $uploadedUnitGambar = DB::table('unit_alat')
                ->where('jenis_alat_id', $jenis->id)
                ->where('gambar', 'like', 'uploads/%')
                ->orderByDesc('updated_at')
                ->value('gambar');

            $defaultGambar = match (true) {
                $jenis->jenis_ukur === 'Alat besar' || $jenis->kategori === 'Alat besar' => 'images/dummy/mesin-besar.svg',
                $jenis->jenis_ukur === 'Alat ukur' => 'images/dummy/alat-ukur.svg',
                default => 'images/dummy/perkakas-tangan.svg',
            };

            DB::table('jenis_alat')
                ->where('id', $jenis->id)
                ->update(['gambar' => $uploadedUnitGambar ?: $defaultGambar]);
        }

        DB::table('unit_alat')->update(['gambar' => null]);
    }

    public function down(): void
    {
        Schema::table('jenis_alat', function (Blueprint $table) {
            $table->dropColumn('gambar');
        });
    }
};
