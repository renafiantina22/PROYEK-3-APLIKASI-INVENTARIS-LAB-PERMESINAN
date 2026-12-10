<?php

namespace Tests\Feature;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\LaporanKerusakan;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\Pengembalian;
use App\Models\PeranPengguna;
use App\Models\PlpTeknisi;
use App\Models\RincianPeminjaman;
use App\Models\SerahUnit;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PengembalianTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $tipeAkun): User
    {
        $peran = PeranPengguna::firstOrCreate(
            ['kode' => $tipeAkun],
            ['nama' => ucfirst($tipeAkun)]
        );

        $user = User::create([
            'name' => ucfirst($tipeAkun).' Test',
            'username' => $tipeAkun.'_'.uniqid(),
            'tipe_akun' => $tipeAkun,
            'peran_id' => $peran->id,
            'password' => '123456',
            'status' => 'Aktif',
        ]);

        if ($tipeAkun === 'plp_teknisi') {
            PlpTeknisi::create(['user_id' => $user->id]);
        } elseif ($tipeAkun === 'peminjam') {
            Peminjam::create([
                'user_id' => $user->id,
                'identitas_terminal' => 'term_'.uniqid(),
            ]);
        }

        return $user;
    }

    private function buatPeminjamanAktif(User $plp): array
    {
        $area = AreaPenyimpanan::create(['kode' => 'AREA-RET', 'nama' => 'Area Retur']);
        $jenis = JenisAlat::create([
            'kode' => 'ALT-RET',
            'nama' => 'Mikrometer Retur',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
        ]);

        $unit1 = UnitAlat::create([
            'kode_inventaris' => 'INV-RET-01',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Dipinjam',
        ]);
        $unit2 = UnitAlat::create([
            'kode_inventaris' => 'INV-RET-02',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Dipinjam',
        ]);

        $bahanPakaiUlang = BahanHabisPakai::create([
            'kode' => 'BHP-RET-1',
            'nama' => 'Mata Bor Retur',
            'satuan' => 'Pcs',
            'sifat' => 'Pakai ulang',
            'stok' => 8,
            'min_stok' => 2,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        $bahanSekaliHabis = BahanHabisPakai::create([
            'kode' => 'BHP-RET-2',
            'nama' => 'Amplas Retur',
            'satuan' => 'Lembar',
            'sifat' => 'Sekali habis',
            'stok' => 10,
            'min_stok' => 2,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        $peminjaman = Peminjaman::create([
            'kode_peminjaman' => 'LN-2026-801',
            'nama_peminjam' => 'Dimas Setiawan',
            'nim_nip' => '2204101028',
            'kelas_prodi' => '3B',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => now()->toDateString(),
            'waktu_mulai' => '08:00',
            'tanggal_rencana_kembali' => now()->toDateString(),
            'waktu_rencana_kembali' => '17:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'status' => 'Aktif',
            'diverifikasi_oleh' => $plp->plpTeknisi->id,
            'diverifikasi_pada' => now(),
        ]);

        $rAlat = RincianPeminjaman::create([
            'peminjaman_id' => $peminjaman->id,
            'tipe_item' => 'alat',
            'jenis_alat_id' => $jenis->id,
            'jumlah' => 2,
        ]);
        $rBahanUlang = RincianPeminjaman::create([
            'peminjaman_id' => $peminjaman->id,
            'tipe_item' => 'bahan',
            'bahan_habis_pakai_id' => $bahanPakaiUlang->id,
            'jumlah' => 2,
        ]);
        $rBahanHabis = RincianPeminjaman::create([
            'peminjaman_id' => $peminjaman->id,
            'tipe_item' => 'bahan',
            'bahan_habis_pakai_id' => $bahanSekaliHabis->id,
            'jumlah' => 3,
        ]);

        $serah1 = SerahUnit::create([
            'peminjaman_id' => $peminjaman->id,
            'rincian_peminjaman_id' => $rAlat->id,
            'unit_alat_id' => $unit1->id,
            'diserahkan_oleh' => $plp->plpTeknisi->id,
            'waktu_serah' => now(),
            'kondisi_awal' => 'Baik',
        ]);
        $serah2 = SerahUnit::create([
            'peminjaman_id' => $peminjaman->id,
            'rincian_peminjaman_id' => $rAlat->id,
            'unit_alat_id' => $unit2->id,
            'diserahkan_oleh' => $plp->plpTeknisi->id,
            'waktu_serah' => now(),
            'kondisi_awal' => 'Baik',
        ]);

        return [$peminjaman, $unit1, $unit2, $serah1, $serah2, $bahanPakaiUlang, $bahanSekaliHabis, $rBahanUlang, $rBahanHabis];
    }

    public function test_hanya_plp_teknisi_yang_bisa_mengakses_halaman_pengembalian_aktif_dan_riwayat(): void
    {
        $peminjam = $this->buatUser('peminjam');
        $plp = $this->buatUser('plp_teknisi');

        $this->actingAs($peminjam)->get(route('pengembalian.index'))->assertForbidden();
        $this->actingAs($peminjam)->get(route('peminjaman.aktif'))->assertForbidden();
        $this->actingAs($peminjam)->get(route('peminjaman.riwayat'))->assertForbidden();

        $this->actingAs($plp)->get(route('pengembalian.index'))->assertOk();
        $this->actingAs($plp)->get(route('peminjaman.aktif'))->assertOk();
        $this->actingAs($plp)->get(route('peminjaman.riwayat'))->assertOk();
    }

    public function test_pengembalian_baik_mengembalikan_status_unit_dan_stok_bahan_pakai_ulang(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, $unit1, $unit2, $serah1, $serah2, $bahanPakaiUlang, $bahanSekaliHabis, $rBahanUlang] = $this->buatPeminjamanAktif($plp);

        $this->actingAs($plp)->post(route('pengembalian.store', $peminjaman), [
            'catatan' => 'Semua kembali bersih',
            'unit' => [
                $serah1->id => ['kondisi_kembali' => 'Baik', 'lengkap' => '1', 'bersih' => '1'],
                $serah2->id => ['kondisi_kembali' => 'Baik', 'lengkap' => '1', 'bersih' => '1'],
            ],
            'bahan' => [
                $rBahanUlang->id => ['jumlah_kembali' => 2, 'kondisi_kembali' => 'Kembali, layak pakai'],
            ],
        ])->assertRedirect(route('pengembalian.index'));

        $peminjaman->refresh();
        $unit1->refresh();
        $unit2->refresh();
        $bahanPakaiUlang->refresh();
        $bahanSekaliHabis->refresh();

        $this->assertSame('Selesai', $peminjaman->status);
        $this->assertSame('Lengkap, baik', $peminjaman->pengembalian->hasil);
        $this->assertSame('Tersedia', $unit1->status);
        $this->assertSame('Tersedia', $unit2->status);
        $this->assertSame(10, $bahanPakaiUlang->stok);
        $this->assertSame(10, $bahanSekaliHabis->stok);
        $this->assertDatabaseCount('laporan_kerusakan', 0);
    }

    public function test_pengembalian_rusak_dan_hilang_otomatis_membuat_laporan_kerusakan(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, $unit1, $unit2, $serah1, $serah2, $bahanPakaiUlang, , $rBahanUlang] = $this->buatPeminjamanAktif($plp);

        $this->actingAs($plp)->post(route('pengembalian.store', $peminjaman), [
            'unit' => [
                $serah1->id => ['kondisi_kembali' => 'Rusak', 'lengkap' => '1', 'bersih' => '0', 'catatan' => 'Ratchet macet'],
                $serah2->id => ['kondisi_kembali' => 'Hilang', 'lengkap' => '0', 'bersih' => '0'],
            ],
            'bahan' => [
                $rBahanUlang->id => ['jumlah_kembali' => 0, 'kondisi_kembali' => 'Rusak / patah', 'catatan' => 'Ujung patah'],
            ],
        ])->assertRedirect(route('pengembalian.index'));

        $peminjaman->refresh();
        $unit1->refresh();
        $unit2->refresh();

        $this->assertSame('Selesai', $peminjaman->status);
        $this->assertSame('Rusak & Hilang', $peminjaman->pengembalian->hasil);
        $this->assertSame('Rusak', $unit1->kondisi);
        $this->assertSame('Tidak tersedia', $unit1->status);
        $this->assertSame('Tidak tersedia', $unit2->status);
        $this->assertDatabaseHas('laporan_kerusakan', [
            'unit_alat_id' => $unit1->id,
            'rincian_pengembalian_id' => $peminjaman->pengembalian->rincian()->where('serah_unit_id', $serah1->id)->value('id'),
            'ditemukan_saat' => 'Pengembalian',
            'status' => 'Dilaporkan',
        ]);
        $this->assertDatabaseHas('laporan_kerusakan', [
            'bahan_habis_pakai_id' => $bahanPakaiUlang->id,
            'rincian_pengembalian_id' => $peminjaman->pengembalian->rincian()->where('rincian_peminjaman_id', $rBahanUlang->id)->value('id'),
            'ditemukan_saat' => 'Pengembalian',
            'status' => 'Dilaporkan',
        ]);

        $laporanKerusakan = LaporanKerusakan::where('unit_alat_id', $unit1->id)->firstOrFail();
        $this->assertSame(
            $peminjaman->id,
            $laporanKerusakan->rincianPengembalian->pengembalian->peminjaman->id
        );
        $laporanBahanRusak = LaporanKerusakan::where('bahan_habis_pakai_id', $bahanPakaiUlang->id)->firstOrFail();
        $this->assertSame(
            $peminjaman->id,
            $laporanBahanRusak->rincianPengembalian->pengembalian->peminjaman->id
        );

        $this->actingAs($plp)
            ->get(route('kerusakan.index', ['detail' => $laporanKerusakan->getKey()]))
            ->assertOk()
            ->assertSee($peminjaman->kode_peminjaman);

        $this->actingAs($plp)
            ->get(route('kerusakan.index', ['tracking' => $laporanKerusakan->getKey()]))
            ->assertOk()
            ->assertSee('No. Peminjaman Sumber')
            ->assertSee($peminjaman->kode_peminjaman);
    }

    public function test_plp_bisa_upload_foto_bukti_pengembalian_dan_tampil_di_riwayat(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, , , $serah1, $serah2, , , $rBahanUlang] = $this->buatPeminjamanAktif($plp);

        $peminjaman->update(['gambar_serah' => 'images/dummy/paket-praktikum.svg']);

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fotoKembali = UploadedFile::fake()->createWithContent('kembali.png', $pngBinary);

        $this->actingAs($plp)->post(route('pengembalian.store', $peminjaman), [
            'catatan' => 'Dokumentasi pengembalian lengkap',
            'gambar' => $fotoKembali,
            'unit' => [
                $serah1->id => ['kondisi_kembali' => 'Baik', 'lengkap' => '1', 'bersih' => '1'],
                $serah2->id => ['kondisi_kembali' => 'Baik', 'lengkap' => '1', 'bersih' => '1'],
            ],
            'bahan' => [
                $rBahanUlang->id => ['jumlah_kembali' => 2, 'kondisi_kembali' => 'Kembali, layak pakai'],
            ],
        ])->assertRedirect(route('pengembalian.index'));

        $peminjaman->refresh()->load('pengembalian');
        $gambarKembali = $peminjaman->pengembalian->gambar;

        $this->assertNotNull($gambarKembali);
        $this->assertStringStartsWith('uploads/pengembalian/', $gambarKembali);
        $this->assertFileExists(public_path($gambarKembali));

        $this->actingAs($plp)->get(route('peminjaman.riwayat'))
            ->assertOk()
            ->assertSee($peminjaman->gambarSerahUrl())
            ->assertSee($peminjaman->pengembalian->gambarUrl());

        Pengembalian::removeStoredFile($gambarKembali);
    }
}
