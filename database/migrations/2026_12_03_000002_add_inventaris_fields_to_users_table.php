<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 50)->unique()->after('name');
            $table->string('kode_identitas', 50)->nullable()->after('username');
            $table->string('email')->nullable()->change();
            $table->foreignId('peran_id')
                ->nullable()
                ->after('kode_identitas')
                ->constrained('peran_pengguna')
                ->nullOnDelete();
            $table->string('keterangan_unit', 120)->nullable()->after('peran_id');
            $table->enum('status', ['Aktif', 'Nonaktif'])->default('Aktif')->after('keterangan_unit');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('peran_id');
            $table->dropColumn([
                'username',
                'kode_identitas',
                'keterangan_unit',
                'status',
            ]);
            $table->string('email')->nullable(false)->change();
        });
    }
};
