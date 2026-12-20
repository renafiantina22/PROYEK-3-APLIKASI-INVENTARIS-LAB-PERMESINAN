<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\BahanHabisPakai;
use App\Models\CatatanPerawatan;
use App\Models\JadwalPerawatan;
use App\Models\Kalab;
use App\Models\KeputusanPersetujuan;
use App\Models\LaporanInventaris;
use App\Models\LaporanKerusakan;
use App\Models\LogAktivitas;
use App\Models\PaketPraktikum;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\PilihanPaket;
use App\Models\PlpTeknisi;
use App\Models\RincianLaporan;
use App\Models\RincianPeminjaman;
use App\Models\RincianPengembalian;
use App\Models\RiwayatAlat;
use App\Models\SerahUnit;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Database\Seeder;

class OperasionalContohSeeder extends Seeder
{
    public function run(): void
    {
        $adminUser = User::where('username', 'admin')->first();
        $plpUser = User::where('username', 'plp')->first();
        $plp2User = User::where('username', 'plp2')->first();
        $kalabUser = User::where('username', 'kalab')->first();

        $admin = $adminUser ? Admin::where('user_id', $adminUser->id)->first() : null;
        $plp = $plpUser ? PlpTeknisi::where('user_id', $plpUser->id)->first() : null;
        $kalab = $kalabUser ? Kalab::where('user_id', $kalabUser->id)->first() : null;

        $peminjamUsers = User::whereIn('username', ['komputer1', 'komputer2', 'komputer3', 'komputer4'])
            ->get()
            ->keyBy('username');
        $peminjamProfiles = Peminjam::whereIn('user_id', $peminjamUsers->pluck('id'))
            ->get()
            ->keyBy('user_id');

        $units = UnitAlat::with('jenisAlat')->get()->keyBy('kode_inventaris');
        $pakets = PaketPraktikum::with('komponen')->get()->keyBy('kode');
        $bahans = BahanHabisPakai::all()->keyBy('kode');

        $this->seedRiwayatAlat($units, $adminUser, $plpUser);
        $this->seedPeminjaman($peminjamUsers, $peminjamProfiles, $plp, $pakets, $units);
        $this->seedPerawatan($units);
        $this->seedKerusakan($units, $plp, $kalab);
        $this->seedLaporanInventaris($admin, $kalab, $units, $bahans);
        $this->seedLogAktivitas($adminUser, $plpUser, $plp2User, $kalabUser, $peminjamUsers);
    }

    private function seedRiwayatAlat($units, ?User $adminUser, ?User $plpUser): void
    {
        $entries = [
            ['inv' => 'INV0001', 'user' => $plpUser, 'hari_lalu' => 10, 'jenis' => 'Pemeliharaan', 'kejadian' => 'Perawatan rutin pelumasan gearbox dan pemeriksaan belt'],
            ['inv' => 'INV0001', 'user' => $adminUser, 'hari_lalu' => 25, 'jenis' => 'Pengecekan', 'kejadian' => 'Pengecekan awal semester kondisi chuck dan eretan baik'],
            ['inv' => 'INV0004', 'user' => $plpUser, 'hari_lalu' => 14, 'jenis' => 'Pengecekan', 'kejadian' => 'Pemeriksaan spindle dan meja frais dalam kondisi baik'],
            ['inv' => 'INV0016', 'user' => $plpUser, 'hari_lalu' => 7, 'jenis' => 'Kalibrasi', 'kejadian' => 'Kalibrasi tahunan dial indicator menggunakan gauge block valid'],
            ['inv' => 'INV0018', 'user' => $adminUser, 'hari_lalu' => 5, 'jenis' => 'Catatan', 'kejadian' => 'Penempatan unit pada Lemari 901 Rak B telah diverifikasi'],
            ['inv' => 'INV0020', 'user' => $plpUser, 'hari_lalu' => 1, 'jenis' => 'Catatan', 'kejadian' => 'Diserahkan untuk praktikum metrologi Kelompok B'],
            ['inv' => 'INV0021', 'user' => $plpUser, 'hari_lalu' => 3, 'jenis' => 'Catatan', 'kejadian' => 'Ratchet macet saat pengembalian praktikum'],
        ];

        foreach ($entries as $entry) {
            $unit = $units->get($entry['inv']);
            if (! $unit) {
                continue;
            }

            RiwayatAlat::firstOrCreate(
                [
                    'unit_alat_id' => $unit->id,
                    'jenis_kejadian' => $entry['jenis'],
                    'kejadian' => $entry['kejadian'],
                ],
                [
                    'user_id' => $entry['user']?->id,
                    'tanggal_kejadian' => now()->subDays($entry['hari_lalu'])->toDateString(),
                ]
            );
        }
    }

    private function seedPeminjaman($peminjamUsers, $peminjamProfiles, ?PlpTeknisi $plp, $pakets, $units): void
    {
        $now = now();

        // 1. Pengajuan menunggu persetujuan PLP (Diajukan)
        $u1 = $peminjamUsers->get('komputer1');
        $pkg1 = $pakets->get('PKG-001');
        if ($u1 && $pkg1) {
            $p1 = Peminjaman::updateOrCreate(
                ['kode_peminjaman' => 'PJM-2026-001'],
                [
                    'peminjam_id' => $peminjamProfiles->get($u1->id)?->id,
                    'user_id' => $u1->id,
                    'nama_peminjam' => 'Raka Pratama',
                    'nim_nip' => '231211001',
                    'kelas_prodi' => '2A - D3 Teknik Mesin',
                    'nama_kelompok' => 'Kelompok A1',
                    'jumlah_anggota' => 4,
                    'dosen_pengampu' => 'Ir. Hendra Wijaya, M.T.',
                    'mata_kuliah' => 'Praktikum Proses Pemesinan I',
                    'jenis_peminjaman' => 'Praktikum di Laboratorium',
                    'tanggal_pinjam' => $now->toDateString(),
                    'waktu_mulai' => '08:00:00',
                    'tanggal_rencana_kembali' => $now->toDateString(),
                    'waktu_rencana_kembali' => '11:30:00',
                    'sesi' => 'Sesi Pagi (08.00–11.30)',
                    'catatan' => 'Pengajuan praktikum pembubutan bertingkat.',
                    'status' => 'Diajukan',
                ]
            );

            $pil1 = PilihanPaket::updateOrCreate(
                ['peminjaman_id' => $p1->id, 'paket_praktikum_id' => $pkg1->id],
                ['jumlah_paket' => 1]
            );

            foreach ($pkg1->komponen as $komp) {
                RincianPeminjaman::updateOrCreate(
                    [
                        'peminjaman_id' => $p1->id,
                        'pilihan_paket_id' => $pil1->id,
                        'tipe_item' => $komp->tipe_item,
                        'jenis_alat_id' => $komp->jenis_alat_id,
                        'bahan_habis_pakai_id' => $komp->bahan_habis_pakai_id,
                    ],
                    ['jumlah' => $komp->jumlah]
                );
            }
        }

        // 2. Peminjaman sedang berjalan (Aktif) - menyerahkan INV0020 & INV0016
        $u2 = $peminjamUsers->get('komputer2');
        $pkg3 = $pakets->get('PKG-003');
        if ($u2 && $pkg3) {
            $p2 = Peminjaman::updateOrCreate(
                ['kode_peminjaman' => 'PJM-2026-002'],
                [
                    'peminjam_id' => $peminjamProfiles->get($u2->id)?->id,
                    'user_id' => $u2->id,
                    'nama_peminjam' => 'Nadia Kusuma',
                    'nim_nip' => '231211014',
                    'kelas_prodi' => '2B - D3 Teknik Mesin',
                    'nama_kelompok' => 'Kelompok B2',
                    'jumlah_anggota' => 3,
                    'dosen_pengampu' => 'Dr. Teguh Karya, M.T.',
                    'mata_kuliah' => 'Metrologi Industri',
                    'jenis_peminjaman' => 'Praktikum di Laboratorium',
                    'tanggal_pinjam' => $now->copy()->subDay()->toDateString(),
                    'waktu_mulai' => '13:00:00',
                    'tanggal_rencana_kembali' => $now->copy()->addDay()->toDateString(),
                    'waktu_rencana_kembali' => '16:30:00',
                    'sesi' => 'Sesi Siang (13.00–16.30)',
                    'catatan' => 'Pengukuran kebulatan dan kesejajaran poros.',
                    'status' => 'Aktif',
                    'diverifikasi_oleh' => $plp?->id,
                    'diverifikasi_pada' => $now->copy()->subDay(),
                ]
            );

            $pil2 = PilihanPaket::updateOrCreate(
                ['peminjaman_id' => $p2->id, 'paket_praktikum_id' => $pkg3->id],
                ['jumlah_paket' => 1]
            );

            $unitByJenis = [
                'Jangka sorong' => 'INV0020',
                'Dial indicator' => 'INV0016',
            ];

            foreach ($pkg3->komponen as $komp) {
                $rincian = RincianPeminjaman::updateOrCreate(
                    [
                        'peminjaman_id' => $p2->id,
                        'pilihan_paket_id' => $pil2->id,
                        'tipe_item' => $komp->tipe_item,
                        'jenis_alat_id' => $komp->jenis_alat_id,
                        'bahan_habis_pakai_id' => $komp->bahan_habis_pakai_id,
                    ],
                    ['jumlah' => $komp->jumlah]
                );

                $namaJenis = $komp->jenisAlat?->nama;
                $invTarget = $namaJenis ? ($unitByJenis[$namaJenis] ?? null) : null;
                $unit = $invTarget ? $units->get($invTarget) : null;
                if ($unit) {
                    SerahUnit::firstOrCreate(
                        ['peminjaman_id' => $p2->id, 'unit_alat_id' => $unit->id],
                        [
                            'rincian_peminjaman_id' => $rincian->id,
                            'diserahkan_oleh' => $plp?->id,
                            'waktu_serah' => $now->copy()->subDay(),
                            'kondisi_awal' => 'Baik',
                            'lengkap_awal' => true,
                            'bersih_awal' => true,
                        ]
                    );
                    $unit->update(['status' => 'Dipinjam']);
                }
            }
        }

        // 3. Peminjaman terlambat (Terlambat) - menyerahkan INV0005
        $u3 = $peminjamUsers->get('komputer3');
        $pkg2 = $pakets->get('PKG-002');
        if ($u3 && $pkg2) {
            $p3 = Peminjaman::updateOrCreate(
                ['kode_peminjaman' => 'PJM-2026-003'],
                [
                    'peminjam_id' => $peminjamProfiles->get($u3->id)?->id,
                    'user_id' => $u3->id,
                    'nama_peminjam' => 'Dimas Setiawan',
                    'nim_nip' => '231211027',
                    'kelas_prodi' => '3A - D4 Teknik Perancangan Manufaktur',
                    'nama_kelompok' => 'Kelompok C1',
                    'jumlah_anggota' => 4,
                    'dosen_pengampu' => 'Ir. Hendra Wijaya, M.T.',
                    'mata_kuliah' => 'Pemesinan Frais Lanjut',
                    'jenis_peminjaman' => 'Praktikum di Laboratorium',
                    'tanggal_pinjam' => $now->copy()->subDays(3)->toDateString(),
                    'waktu_mulai' => '08:00:00',
                    'tanggal_rencana_kembali' => $now->copy()->subDays(2)->toDateString(),
                    'waktu_rencana_kembali' => '12:00:00',
                    'sesi' => 'Sesi Pagi (08.00–12.00)',
                    'status' => 'Terlambat',
                    'diverifikasi_oleh' => $plp?->id,
                    'diverifikasi_pada' => $now->copy()->subDays(3),
                ]
            );

            $pil3 = PilihanPaket::updateOrCreate(
                ['peminjaman_id' => $p3->id, 'paket_praktikum_id' => $pkg2->id],
                ['jumlah_paket' => 1]
            );

            foreach ($pkg2->komponen as $komp) {
                $rincian = RincianPeminjaman::updateOrCreate(
                    [
                        'peminjaman_id' => $p3->id,
                        'pilihan_paket_id' => $pil3->id,
                        'tipe_item' => $komp->tipe_item,
                        'jenis_alat_id' => $komp->jenis_alat_id,
                        'bahan_habis_pakai_id' => $komp->bahan_habis_pakai_id,
                    ],
                    ['jumlah' => $komp->jumlah]
                );

                if ($komp->jenisAlat?->nama === 'Mesin frais' && ($unitFrais = $units->get('INV0005'))) {
                    SerahUnit::firstOrCreate(
                        ['peminjaman_id' => $p3->id, 'unit_alat_id' => $unitFrais->id],
                        [
                            'rincian_peminjaman_id' => $rincian->id,
                            'diserahkan_oleh' => $plp?->id,
                            'waktu_serah' => $now->copy()->subDays(3),
                            'kondisi_awal' => 'Baik',
                            'lengkap_awal' => true,
                            'bersih_awal' => true,
                        ]
                    );
                    $unitFrais->update(['status' => 'Dipinjam']);
                }
            }
        }

        // 4. Peminjaman selesai beserta pengembalian (Selesai)
        $u4 = $peminjamUsers->get('komputer4');
        $pkg4 = $pakets->get('PKG-004');
        if ($u4 && $pkg4) {
            $p4 = Peminjaman::updateOrCreate(
                ['kode_peminjaman' => 'PJM-2026-004'],
                [
                    'peminjam_id' => $peminjamProfiles->get($u4->id)?->id,
                    'user_id' => $u4->id,
                    'nama_peminjam' => 'Fajar Ramadhan',
                    'nim_nip' => '231211033',
                    'kelas_prodi' => '1A - D3 Teknik Mesin',
                    'nama_kelompok' => 'Kelompok D1',
                    'jumlah_anggota' => 5,
                    'dosen_pengampu' => 'Agus Santika, M.T.',
                    'mata_kuliah' => 'Kerja Bangku Dasar',
                    'jenis_peminjaman' => 'Praktikum di Laboratorium',
                    'tanggal_pinjam' => $now->copy()->subDays(6)->toDateString(),
                    'waktu_mulai' => '08:00:00',
                    'tanggal_rencana_kembali' => $now->copy()->subDays(6)->toDateString(),
                    'waktu_rencana_kembali' => '11:30:00',
                    'sesi' => 'Sesi Pagi (08.00–11.30)',
                    'status' => 'Selesai',
                    'diverifikasi_oleh' => $plp?->id,
                    'diverifikasi_pada' => $now->copy()->subDays(6),
                ]
            );

            $pil4 = PilihanPaket::updateOrCreate(
                ['peminjaman_id' => $p4->id, 'paket_praktikum_id' => $pkg4->id],
                ['jumlah_paket' => 1]
            );

            $pengembalian = Pengembalian::updateOrCreate(
                ['peminjaman_id' => $p4->id],
                [
                    'diterima_oleh' => $plp?->id,
                    'waktu_kembali' => $now->copy()->subDays(6)->setTime(11, 25),
                    'hasil' => 'Lengkap, baik',
                    'catatan' => 'Seluruh alat kerja bangku kembali bersih dan lengkap.',
                ]
            );

            $unitKikir = $units->get('INV0011');
            foreach ($pkg4->komponen as $komp) {
                $rincian = RincianPeminjaman::updateOrCreate(
                    [
                        'peminjaman_id' => $p4->id,
                        'pilihan_paket_id' => $pil4->id,
                        'tipe_item' => $komp->tipe_item,
                        'jenis_alat_id' => $komp->jenis_alat_id,
                        'bahan_habis_pakai_id' => $komp->bahan_habis_pakai_id,
                    ],
                    ['jumlah' => $komp->jumlah]
                );

                if ($komp->jenisAlat?->nama === 'Kikir rata kasar' && $unitKikir) {
                    $serah = SerahUnit::firstOrCreate(
                        ['peminjaman_id' => $p4->id, 'unit_alat_id' => $unitKikir->id],
                        [
                            'rincian_peminjaman_id' => $rincian->id,
                            'diserahkan_oleh' => $plp?->id,
                            'waktu_serah' => $now->copy()->subDays(6)->setTime(8, 0),
                            'kondisi_awal' => 'Baik',
                            'lengkap_awal' => true,
                            'bersih_awal' => true,
                        ]
                    );

                    RincianPengembalian::firstOrCreate(
                        ['pengembalian_id' => $pengembalian->id, 'serah_unit_id' => $serah->id],
                        [
                            'rincian_peminjaman_id' => $rincian->id,
                            'jumlah_kembali' => 1,
                            'kondisi_kembali' => 'Baik',
                            'lengkap' => true,
                            'bersih' => true,
                        ]
                    );
                }
            }
        }

        // 5. Peminjaman ditolak (Ditolak)
        if ($u1 && $pkg1) {
            Peminjaman::updateOrCreate(
                ['kode_peminjaman' => 'PJM-2026-005'],
                [
                    'peminjam_id' => $peminjamProfiles->get($u1->id)?->id,
                    'user_id' => $u1->id,
                    'nama_peminjam' => 'Bagus Saputra',
                    'nim_nip' => '231211040',
                    'kelas_prodi' => '2A - D3 Teknik Mesin',
                    'nama_kelompok' => 'Kelompok A3',
                    'jumlah_anggota' => 3,
                    'dosen_pengampu' => 'Ir. Hendra Wijaya, M.T.',
                    'mata_kuliah' => 'Praktikum Proses Pemesinan I',
                    'jenis_peminjaman' => 'Dibawa Keluar Laboratorium',
                    'tanggal_pinjam' => $now->copy()->subDays(5)->toDateString(),
                    'waktu_mulai' => '09:00:00',
                    'tanggal_rencana_kembali' => $now->copy()->subDays(4)->toDateString(),
                    'waktu_rencana_kembali' => '16:00:00',
                    'tujuan_lokasi' => 'Bengkel Proyek Tugas Akhir',
                    'penanggung_jawab' => 'Ir. Hendra Wijaya, M.T.',
                    'jaminan' => 'KTM Asli',
                    'status' => 'Ditolak',
                    'alasan_tolak' => 'Mesin bubut hanya diizinkan digunakan di dalam Laboratorium Permesinan.',
                    'diverifikasi_oleh' => $plp?->id,
                    'diverifikasi_pada' => $now->copy()->subDays(5),
                ]
            );
        }
    }

    private function seedPerawatan($units): void
    {
        $now = now();

        $jadwals = [
            [
                'inv' => 'INV0001',
                'jenis' => 'Pelumasan & pembersihan',
                'periode' => 'Per bulan',
                'terakhir' => $now->copy()->subDays(32)->toDateString(),
                'berikutnya' => $now->copy()->subDays(2)->toDateString(),
                'status' => 'Jatuh tempo',
            ],
            [
                'inv' => 'INV0004',
                'jenis' => 'Pengecekan fungsi',
                'periode' => 'Per semester',
                'terakhir' => $now->copy()->subMonths(5)->toDateString(),
                'berikutnya' => $now->copy()->addDays(3)->toDateString(),
                'status' => 'Segera',
            ],
            [
                'inv' => 'INV0016',
                'jenis' => 'Kalibrasi',
                'periode' => 'Per tahun',
                'terakhir' => $now->copy()->subDays(7)->toDateString(),
                'berikutnya' => $now->copy()->addDays(25)->toDateString(),
                'status' => 'Terjadwal',
            ],
        ];

        foreach ($jadwals as $j) {
            $unit = $units->get($j['inv']);
            if (! $unit) {
                continue;
            }

            JadwalPerawatan::updateOrCreate(
                ['unit_alat_id' => $unit->id, 'jenis_perawatan' => $j['jenis']],
                [
                    'periode' => $j['periode'],
                    'tanggal_terakhir' => $j['terakhir'],
                    'jadwal_berikutnya' => $j['berikutnya'],
                    'status_jadwal' => $j['status'],
                ]
            );
        }

        if ($u1 = $units->get('INV0001')) {
            CatatanPerawatan::firstOrCreate(
                ['unit_alat_id' => $u1->id, 'jenis_perawatan' => 'Pelumasan & pembersihan'],
                [
                    'tanggal_jam' => $now->copy()->subDays(32)->setTime(14, 0),
                    'checklist_kerja' => 'Pembersihan tatal, pengisian oli gearbox, cek ketegangan V-belt',
                    'komponen_diganti' => 'Oli pelumas SAE 30 (500 ml)',
                    'perawatan_berikutnya' => $now->copy()->subDays(2)->toDateString(),
                    'kondisi_setelah' => 'Baik',
                    'catatan' => 'Mesin berjalan halus tanpa getaran berlebih.',
                ]
            );
        }

        if ($u16 = $units->get('INV0016')) {
            CatatanPerawatan::firstOrCreate(
                ['unit_alat_id' => $u16->id, 'jenis_perawatan' => 'Kalibrasi'],
                [
                    'tanggal_jam' => $now->copy()->subDays(7)->setTime(10, 30),
                    'checklist_kerja' => 'Pembersihan plunger, verifikasi titik nol dan deviasi skala 0.01 mm',
                    'komponen_diganti' => '-',
                    'perawatan_berikutnya' => $now->copy()->addDays(25)->toDateString(),
                    'kondisi_setelah' => 'Baik',
                    'catatan' => 'Hasil kalibrasi masuk toleransi standar lab metrologi.',
                ]
            );
        }
    }

    private function seedKerusakan($units, ?PlpTeknisi $plp, ?Kalab $kalab): void
    {
        $now = now();

        if ($u21 = $units->get('INV0021')) {
            LaporanKerusakan::firstOrCreate(
                ['unit_alat_id' => $u21->id, 'bagian_rusak' => 'Ratchet pengunci skala'],
                [
                    'plp_teknisi_id' => $plp?->id,
                    'nama_alat_unit' => 'Mikrometer (INV0021)',
                    'penyebab' => 'Diputar terlalu keras saat pengukuran benda kerja',
                    'tingkat_kerusakan' => 'Sedang',
                    'ditemukan_saat' => 'Pengembalian praktikum',
                    'deskripsi_kerusakan' => 'Ratchet macet sehingga tekanan pengukuran tidak konsisten.',
                    'status' => 'Dilaporkan',
                    'status_kalab' => 'Belum Ditinjau',
                ]
            );
        }

        if ($u54 = $units->get('INV0054')) {
            $u54->update(['kondisi' => 'Rusak', 'status' => 'Tidak tersedia', 'catatan' => 'Menunggu tinjauan Kalab untuk penggantian anvil']);
            LaporanKerusakan::firstOrCreate(
                ['unit_alat_id' => $u54->id, 'bagian_rusak' => 'Anvil & spindle mikrometer'],
                [
                    'plp_teknisi_id' => $plp?->id,
                    'nama_alat_unit' => 'Mikrometer (INV0054)',
                    'penyebab' => 'Jatuh dari meja kerja',
                    'tingkat_kerusakan' => 'Ringan',
                    'ditemukan_saat' => 'Pengecekan rutin',
                    'deskripsi_kerusakan' => 'Terdapat pergeseran nol 0.03 mm setelah alat terjatuh.',
                    'tindak_lanjut' => 'Perbaikan internal & kalibrasi ulang di lab metrologi',
                    'catatan_pemeriksaan' => 'Ulir spindle masih baik, cukup penyetelan dan kalibrasi ulang.',
                    'status' => 'Ditinjau Kalab',
                    'status_kalab' => 'Belum Ditinjau',
                ]
            );
        }

        if ($u42 = $units->get('INV0042')) {
            $lapDisetujui = LaporanKerusakan::firstOrCreate(
                ['unit_alat_id' => $u42->id, 'bagian_rusak' => 'Baut pengunci swivel base'],
                [
                    'plp_teknisi_id' => $plp?->id,
                    'nama_alat_unit' => 'Ragum meja 5 inch (INV0042)',
                    'penyebab' => 'Keausan ulir akibat penggunaan rutin',
                    'tingkat_kerusakan' => 'Ringan',
                    'ditemukan_saat' => 'Praktikum kerja bangku',
                    'deskripsi_kerusakan' => 'Baut pengunci dudukan putar aus sehingga ragum bergeser saat digergaji.',
                    'tindak_lanjut' => 'Penggantian baut pengunci M12 baja grade 8.8',
                    'catatan_pemeriksaan' => 'Unit sudah diperiksa dan layak pakai kembali setelah ganti baut.',
                    'status' => 'Disetujui Kalab',
                    'status_kalab' => 'Disetujui',
                    'waktu_kalab' => $now->copy()->subDays(4),
                ]
            );

            if ($kalab) {
                KeputusanPersetujuan::firstOrCreate(
                    ['kalab_id' => $kalab->id, 'laporan_kerusakan_id' => $lapDisetujui->id_kerusakan],
                    [
                        'keputusan' => 'Disetujui',
                        'waktu' => $now->copy()->subDays(4),
                    ]
                );
            }
        }
    }

    private function seedLaporanInventaris(?Admin $admin, ?Kalab $kalab, $units, $bahans): void
    {
        if (! $admin) {
            return;
        }

        $now = now();

        // Laporan 1: Menunggu tinjauan Kalab
        $lap1 = LaporanInventaris::firstOrCreate(
            ['nomor_dokumen' => 'LAP-INV-2026-11'],
            [
                'admin_id' => $admin->id,
                'isi_laporan' => 'Rekapitulasi inventaris alat dan bahan habis pakai Lab Permesinan periode November 2026',
                'kategori_periode' => 'Bulanan',
                'periode' => 'November 2026',
                'catatan_pengantar' => 'Mohon tinjauan Kepala Lab untuk laporan bulanan November 2026.',
                'status_laporan' => 'Ditinjau Kalab',
                'status_kalab' => 'Belum Ditinjau',
            ]
        );

        if ($lap1->rincianLaporan()->count() === 0) {
            foreach (['INV0001', 'INV0016', 'INV0020', 'INV0021'] as $inv) {
                $u = $units->get($inv);
                if (! $u) {
                    continue;
                }
                RincianLaporan::create([
                    'laporan_id' => $lap1->id_laporan,
                    'nama_item_salinan' => "{$u->jenisAlat?->nama} ({$u->kode_inventaris})",
                    'kategori_salinan' => $u->jenisAlat?->kategori ?? 'Alat kecil',
                    'spesifikasi_salinan' => $u->jenisAlat?->spesifikasi,
                    'lokasi_salinan' => $u->lokasiLabel(),
                    'kondisi_stok_salinan' => $u->kondisi,
                    'status_salinan' => $u->status,
                ]);
            }

            foreach (['BHN-001', 'BHP-002'] as $kodeBhn) {
                $b = $bahans->get($kodeBhn);
                if (! $b) {
                    continue;
                }
                RincianLaporan::create([
                    'laporan_id' => $lap1->id_laporan,
                    'bahan_habis_pakai_id' => $b->id,
                    'nama_item_salinan' => "{$b->nama} ({$b->kode})",
                    'kategori_salinan' => "Bahan ({$b->sifat})",
                    'spesifikasi_salinan' => $b->spesifikasi,
                    'lokasi_salinan' => $b->area?->nama,
                    'kondisi_stok_salinan' => "{$b->stok} {$b->satuan}",
                    'status_salinan' => $b->status,
                ]);
            }
        }

        // Laporan 2: Sudah Disetujui Kalab (muncul di riwayat persetujuan & tracking)
        $lap2 = LaporanInventaris::firstOrCreate(
            ['nomor_dokumen' => 'LAP-INV-2026-10'],
            [
                'admin_id' => $admin->id,
                'isi_laporan' => 'Rekapitulasi inventaris alat dan bahan habis pakai Lab Permesinan periode Oktober 2026',
                'kategori_periode' => 'Bulanan',
                'periode' => 'Oktober 2026',
                'catatan_pengantar' => 'Laporan inventaris akhir bulan Oktober 2026.',
                'status_laporan' => 'Disetujui Kalab',
                'keputusan_kalab' => 'Disetujui',
                'status_kalab' => 'Disetujui',
            ]
        );

        if ($lap2->rincianLaporan()->count() === 0) {
            foreach (['INV0003', 'INV0018'] as $inv) {
                $u = $units->get($inv);
                if (! $u) {
                    continue;
                }
                RincianLaporan::create([
                    'laporan_id' => $lap2->id_laporan,
                    'nama_item_salinan' => "{$u->jenisAlat?->nama} ({$u->kode_inventaris})",
                    'kategori_salinan' => $u->jenisAlat?->kategori ?? 'Alat kecil',
                    'spesifikasi_salinan' => $u->jenisAlat?->spesifikasi,
                    'lokasi_salinan' => $u->lokasiLabel(),
                    'kondisi_stok_salinan' => $u->kondisi,
                    'status_salinan' => $u->status,
                    'tinjauan_kalab' => 'Disetujui',
                ]);
            }
        }

        if ($kalab) {
            KeputusanPersetujuan::firstOrCreate(
                ['kalab_id' => $kalab->id, 'laporan_id' => $lap2->id_laporan],
                [
                    'keputusan' => 'Disetujui',
                    'waktu' => $now->copy()->subDays(12),
                ]
            );
        }
    }

    private function seedLogAktivitas(?User $adminUser, ?User $plpUser, ?User $plp2User, ?User $kalabUser, $peminjamUsers): void
    {
        $now = now();
        $adminLabel = $adminUser?->name ?? 'Sari Wulandari, S.T.';
        $plpLabel = $plpUser?->name ?? 'Budi Santoso, A.Md.';
        $plp2Label = $plp2User?->name ?? 'Agus Prasetyo, A.Md.';
        $kalabLabel = $kalabUser?->name ?? 'Dr. Teguh Karya, M.T.';
        $k1Label = $peminjamUsers->get('komputer1')?->name ?? 'Komputer 1';
        $k2Label = $peminjamUsers->get('komputer2')?->name ?? 'Komputer 2';
        $k4Label = $peminjamUsers->get('komputer4')?->name ?? 'Komputer 4';

        $logs = [
            ['menit_lalu' => 1800, 'user' => $adminLabel, 'aksi' => 'Menambahkan data awal 17 jenis alat dan 49 unit alat laboratorium'],
            ['menit_lalu' => 1600, 'user' => $kalabLabel, 'aksi' => 'Menyetujui laporan inventaris LAP-INV-2026-10 (Oktober 2026)'],
            ['menit_lalu' => 1200, 'user' => $plpLabel, 'aksi' => 'Mencatat pelaksanaan kalibrasi Dial indicator (INV0016) dengan hasil Baik'],
            ['menit_lalu' => 960, 'user' => $k4Label, 'aksi' => 'Mengajukan peminjaman PJM-2026-004 (Paket Kerja Bangku & Penggerindaan)'],
            ['menit_lalu' => 720, 'user' => $plpLabel, 'aksi' => 'Memproses pengembalian peminjaman PJM-2026-004 (Lengkap, baik)'],
            ['menit_lalu' => 540, 'user' => $kalabLabel, 'aksi' => 'Menyetujui tindak lanjut perbaikan Ragum meja 5 inch (INV0042)'],
            ['menit_lalu' => 360, 'user' => $plp2Label, 'aksi' => 'Melaporkan kerusakan Mikrometer (INV0021): Ratchet pengunci skala macet'],
            ['menit_lalu' => 240, 'user' => $adminLabel, 'aksi' => 'Meneruskan laporan kerusakan Mikrometer (INV0054) untuk ditinjau Kalab'],
            ['menit_lalu' => 180, 'user' => $k2Label, 'aksi' => 'Mengajukan peminjaman PJM-2026-002 (Paket Pengukuran Presisi)'],
            ['menit_lalu' => 120, 'user' => $plpLabel, 'aksi' => 'Menyetujui peminjaman PJM-2026-002 dan menyerahkan unit INV0020, INV0016'],
            ['menit_lalu' => 60, 'user' => $adminLabel, 'aksi' => 'Membuat laporan inventaris LAP-INV-2026-11 dan mengirim ke Kalab'],
            ['menit_lalu' => 15, 'user' => $k1Label, 'aksi' => 'Mengajukan peminjaman PJM-2026-001 (Paket Praktikum Mesin Bubut)'],
        ];

        foreach ($logs as $item) {
            LogAktivitas::firstOrCreate(
                [
                    'user_label' => $item['user'],
                    'aksi' => $item['aksi'],
                ],
                [
                    'waktu' => $now->copy()->subMinutes($item['menit_lalu']),
                ]
            );
        }
    }
}
