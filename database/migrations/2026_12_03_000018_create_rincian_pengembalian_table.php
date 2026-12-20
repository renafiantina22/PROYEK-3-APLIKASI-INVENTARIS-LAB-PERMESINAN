<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rincian_pengembalian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengembalian_id')
                ->constrained('pengembalian')
                ->cascadeOnDelete();
            $table->foreignId('serah_unit_id')
                ->nullable()
                ->constrained('serah_unit')
                ->nullOnDelete();
            $table->foreignId('rincian_peminjaman_id')
                ->nullable()
                ->constrained('rincian_peminjaman')
                ->nullOnDelete();
            $table->unsignedInteger('jumlah_kembali')->default(1);
            $table->enum('kondisi_kembali', [
                'Baik',
                'Rusak',
                'Hilang',
                'Kembali, layak pakai',
                'Habis / aus terpakai',
                'Rusak / patah',
                'Habis terpakai',
            ])->default('Baik');
            $table->boolean('lengkap')->default(true);
            $table->boolean('bersih')->default(true);
            $table->string('catatan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rincian_pengembalian');
    }
};
