<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('peminjaman', function (Blueprint $table) {
            $table->id();
            $table->string('kode_peminjaman', 30)->unique();
            $table->foreignId('peminjam_id')
                ->nullable()
                ->constrained('peminjam')
                ->nullOnDelete();
            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->string('nama_peminjam', 120);
            $table->string('nim_nip', 50);
            $table->string('kelas_prodi', 120);
            $table->string('nama_kelompok', 100)->nullable();
            $table->unsignedInteger('jumlah_anggota')->nullable();
            $table->string('dosen_pengampu', 120)->nullable();
            $table->string('mata_kuliah', 150)->nullable();
            $table->enum('jenis_peminjaman', [
                'Praktikum di Laboratorium',
                'Dibawa Keluar Laboratorium',
                'Peminjaman Antar-Laboratorium',
            ]);
            $table->date('tanggal_pinjam');
            $table->time('waktu_mulai');
            $table->date('tanggal_rencana_kembali');
            $table->time('waktu_rencana_kembali');
            $table->string('sesi', 60)->nullable();
            $table->string('tujuan_lokasi', 200)->nullable();
            $table->string('penanggung_jawab', 120)->nullable();
            $table->string('laboratorium_peminjam', 120)->nullable();
            $table->string('info_surat', 150)->nullable();
            $table->string('jaminan', 100)->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['Diajukan', 'Aktif', 'Terlambat', 'Selesai', 'Ditolak'])->default('Diajukan');
            $table->text('alasan_tolak')->nullable();
            $table->foreignId('diverifikasi_oleh')
                ->nullable()
                ->constrained('plp_teknisi')
                ->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjaman');
    }
};
