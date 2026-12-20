<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Kajur;
use App\Models\Kalab;
use App\Models\Peminjam;
use App\Models\PeranPengguna;
use App\Models\PlpTeknisi;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AkunAwalSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['kode' => 'admin', 'nama' => 'Admin', 'deskripsi' => 'Pengelola master data, inventaris alat, bahan, dan akun pengguna'],
            ['kode' => 'plp_teknisi', 'nama' => 'PLP / Teknisi', 'deskripsi' => 'Pelaksana layanan peminjaman, pengembalian, dan perawatan alat'],
            ['kode' => 'kalab', 'nama' => 'Kalab', 'deskripsi' => 'Kepala laboratorium peninjau laporan inventaris dan kerusakan'],
            ['kode' => 'kajur', 'nama' => 'Kajur', 'deskripsi' => 'Ketua jurusan pemantau inventaris, laporan resmi, dan pengajuan perbaikan/penghapusan yang disetujui Kalab'],
            ['kode' => 'peminjam', 'nama' => 'Peminjam', 'deskripsi' => 'Akun terminal peminjaman laboratorium'],
        ];

        $roleMap = [];
        foreach ($roles as $role) {
            $roleMap[$role['kode']] = PeranPengguna::updateOrCreate(
                ['kode' => $role['kode']],
                $role
            );
        }

        $password = Hash::make('123456');

        $staffAccounts = [
            ['name' => 'Sari Wulandari, S.T.', 'username' => 'admin', 'tipe_akun' => 'admin'],
            ['name' => 'Budi Santoso, A.Md.', 'username' => 'plp', 'tipe_akun' => 'plp_teknisi'],
            ['name' => 'Agus Prasetyo, A.Md.', 'username' => 'plp2', 'tipe_akun' => 'plp_teknisi'],
            ['name' => 'Dr. Teguh Karya, M.T.', 'username' => 'kalab', 'tipe_akun' => 'kalab'],
            ['name' => 'Dr. Ir. Hendra Wijaya, M.T.', 'username' => 'kajur', 'tipe_akun' => 'kajur'],
        ];

        foreach ($staffAccounts as $acc) {
            $user = User::updateOrCreate(
                ['username' => $acc['username']],
                [
                    'name' => $acc['name'],
                    'tipe_akun' => $acc['tipe_akun'],
                    'peran_id' => $roleMap[$acc['tipe_akun']]->id,
                    'password' => $password,
                    'status' => 'Aktif',
                ]
            );

            match ($acc['tipe_akun']) {
                'admin' => Admin::firstOrCreate(['user_id' => $user->id]),
                'plp_teknisi' => PlpTeknisi::firstOrCreate(['user_id' => $user->id]),
                'kalab' => Kalab::firstOrCreate(['user_id' => $user->id]),
                'kajur' => Kajur::firstOrCreate(['user_id' => $user->id]),
            };
        }

        for ($i = 1; $i <= 4; $i++) {
            $uname = "komputer{$i}";
            $user = User::updateOrCreate(
                ['username' => $uname],
                [
                    'name' => "Komputer {$i}",
                    'tipe_akun' => 'peminjam',
                    'peran_id' => $roleMap['peminjam']->id,
                    'password' => $password,
                    'status' => 'Aktif',
                ]
            );

            Peminjam::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'identitas_terminal' => $uname,
                    'keterangan_terminal' => "Terminal Peminjaman {$i}",
                ]
            );
        }
    }
}
