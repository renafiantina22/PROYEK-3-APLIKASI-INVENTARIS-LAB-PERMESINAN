<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_alat', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_alat_id')
                ->constrained('unit_alat')
                ->cascadeOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->date('tanggal_kejadian');
            $table->string('jenis_kejadian', 60)->default('Catatan');
            $table->text('kejadian');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_alat');
    }
};
