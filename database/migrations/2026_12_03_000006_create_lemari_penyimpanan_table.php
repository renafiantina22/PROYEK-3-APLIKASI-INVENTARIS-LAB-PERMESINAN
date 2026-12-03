<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lemari_penyimpanan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('area_id')
                ->constrained('area_penyimpanan')
                ->cascadeOnDelete();
            $table->string('kode', 30);
            $table->string('nama', 100);
            $table->text('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['area_id', 'kode']);
            $table->unique(['area_id', 'nama']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lemari_penyimpanan');
    }
};
