<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users MODIFY tipe_akun ENUM('admin', 'plp_teknisi', 'kalab', 'kajur', 'peminjam') NOT NULL DEFAULT 'peminjam'");
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->string('tipe_akun', 30)->default('peminjam')->change();
            });
        }

        if (! Schema::hasTable('kajur')) {
            Schema::create('kajur', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')
                    ->unique()
                    ->constrained('users')
                    ->cascadeOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kajur');

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::table('users')->where('tipe_akun', 'kajur')->update(['tipe_akun' => 'peminjam']);
            DB::statement("ALTER TABLE users MODIFY tipe_akun ENUM('admin', 'plp_teknisi', 'kalab', 'peminjam') NOT NULL DEFAULT 'peminjam'");
        }
    }
};
