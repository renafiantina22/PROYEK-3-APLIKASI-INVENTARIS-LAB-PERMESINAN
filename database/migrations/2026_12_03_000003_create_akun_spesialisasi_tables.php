<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('tipe_akun', ['admin', 'plp_teknisi', 'kalab', 'peminjam'])
                ->default('peminjam')
                ->after('username');
            $table->dropColumn([
                'kode_identitas',
                'keterangan_unit',
            ]);
        });

        Schema::create('admin', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('plp_teknisi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('kalab', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('peminjam', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $table->string('identitas_terminal', 50)->unique();
            $table->string('keterangan_terminal', 120)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('peminjam');
        Schema::dropIfExists('kalab');
        Schema::dropIfExists('plp_teknisi');
        Schema::dropIfExists('admin');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('tipe_akun');
            $table->string('kode_identitas', 50)->nullable()->after('username');
            $table->string('keterangan_unit', 120)->nullable()->after('peran_id');
        });
    }
};
