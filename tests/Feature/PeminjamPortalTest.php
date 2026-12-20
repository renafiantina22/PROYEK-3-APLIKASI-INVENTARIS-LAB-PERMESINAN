<?php

namespace Tests\Feature;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\KomponenPaket;
use App\Models\PaketPraktikum;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\PeranPengguna;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeminjamPortalTest extends TestCase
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

        if ($tipeAkun === 'peminjam') {
            Peminjam::create([
                'user_id' => $user->id,
                'identitas_terminal' => 'term_'.uniqid(),
                'keterangan_terminal' => 'Terminal Test',
            ]);
        }

        return $user;
    }

    private function buatKatalog(): array
    {
        $area = AreaPenyimpanan::create(['kode' => 'AREA-PM', 'nama' => 'Area Peminjam']);
        $jenis = JenisAlat::create([
            'kode' => 'ALT-PM',
            'nama' => 'Jangka Sorong Test',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
            'spesifikasi' => '0-150 mm',
        ]);

        UnitAlat::create([
            'kode_inventaris' => 'INV-PM-01',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);
        UnitAlat::create([
            'kode_inventaris' => 'INV-PM-02',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $bahan = BahanHabisPakai::create([
            'kode' => 'BHP-PM',
            'nama' => 'Amplas Test',
            'satuan' => 'Lembar',
            'sifat' => 'Sekali habis',
            'stok' => 5,
            'min_stok' => 1,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        $paket = PaketPraktikum::create([
            'kode' => 'PKG-PM',
            'nama' => 'Paket Uji Peminjam',
            'is_aktif' => true,
        ]);

        KomponenPaket::create([
            'paket_praktikum_id' => $paket->id,
            'tipe_item' => 'alat',
            'jenis_alat_id' => $jenis->id,
            'jumlah' => 1,
        ]);
        KomponenPaket::create([
            'paket_praktikum_id' => $paket->id,
            'tipe_item' => 'bahan',
            'bahan_habis_pakai_id' => $bahan->id,
            'jumlah' => 2,
        ]);

        return [$paket, $jenis, $bahan];
    }

    public function test_peminjam_diarahkan_ke_portal_dan_non_peminjam_ditolak(): void
    {
        $peminjam = $this->buatUser('peminjam');
        $plp = $this->buatUser('plp_teknisi');

        $this->actingAs($peminjam)->get(route('dashboard'))->assertRedirect(route('peminjam.portal'));
        $this->actingAs($peminjam)->get(route('peminjam.portal'))->assertOk();
        $this->actingAs($plp)->get(route('peminjam.portal'))->assertForbidden();
    }

    public function test_peminjam_bisa_mengajukan_peminjaman_paket_dan_item_satuan(): void
    {
        $peminjam = $this->buatUser('peminjam');
        [$paket, $jenis, $bahan] = $this->buatKatalog();
        $today = now()->toDateString();

        $response = $this->actingAs($peminjam)->post(route('peminjam.store'), [
            'nama_peminjam' => 'Raka Pratama',
            'nim_nip' => '2304101001',
            'kelas_prodi' => '2A - D3 Teknik Mesin',
            'nama_kelompok' => 'Kelompok A',
            'jumlah_anggota' => 4,
            'dosen_pengampu' => 'Ir. Hendra Wijaya, M.T.',
            'mata_kuliah' => 'Praktikum Proses Manufaktur I',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => $today,
            'waktu_mulai' => '08:00',
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'paket' => [
                ['paket_praktikum_id' => $paket->id, 'jumlah_paket' => 1],
            ],
            'alat' => [
                ['jenis_alat_id' => $jenis->id, 'jumlah' => 1],
            ],
            'bahan' => [
                ['bahan_habis_pakai_id' => $bahan->id, 'jumlah' => 2],
            ],
        ]);

        $peminjaman = Peminjaman::firstOrFail();
        $response->assertRedirect(route('peminjam.success', $peminjaman));
        $this->assertSame('Diajukan', $peminjaman->status);
        $this->assertCount(1, $peminjaman->pilihanPaket);
        $this->assertCount(4, $peminjaman->rincian);

        $this->actingAs($peminjam)->get(route('peminjam.success', $peminjaman))->assertOk();
    }

    public function test_pengajuan_ditolak_jika_melebihi_stok_tersedia(): void
    {
        $peminjam = $this->buatUser('peminjam');
        [$paket, $jenis] = $this->buatKatalog();
        $today = now()->toDateString();

        $this->actingAs($peminjam)->post(route('peminjam.store'), [
            'nama_peminjam' => 'Raka Pratama',
            'nim_nip' => '2304101001',
            'kelas_prodi' => '2A',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => $today,
            'waktu_mulai' => '08:00',
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'alat' => [
                ['jenis_alat_id' => $jenis->id, 'jumlah' => 5],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_katalog_peminjaman_mengambil_gambar_dari_database(): void
    {
        $peminjam = $this->buatUser('peminjam');
        [$paket, $jenis, $bahan] = $this->buatKatalog();

        $paket->update(['gambar' => 'images/dummy/paket-praktikum.svg']);
        $bahan->update(['gambar' => 'uploads/bahan/amplas-custom.png']);
        $jenis->update(['gambar' => 'uploads/katalog-alat/jangka-custom.png']);

        $response = $this->actingAs($peminjam)->get(route('peminjam.portal'))->assertOk();

        $paketCatalog = $response->viewData('paketCatalog');
        $alatCatalog = $response->viewData('alatCatalog');
        $bahanCatalog = $response->viewData('bahanCatalog');

        $this->assertSame(asset('images/dummy/paket-praktikum.svg'), $paketCatalog->firstWhere('id', $paket->id)['gambar_url']);
        $this->assertSame(asset('uploads/katalog-alat/jangka-custom.png'), $alatCatalog->firstWhere('id', $jenis->id)['gambar_url']);
        $this->assertSame(asset('uploads/bahan/amplas-custom.png'), $bahanCatalog->firstWhere('id', $bahan->id)['gambar_url']);
    }

    public function test_peminjam_bisa_memilih_unit_alat_spesifik_di_katalog(): void
    {
        $peminjam = $this->buatUser('peminjam');
        [, $jenis] = $this->buatKatalog();
        $units = UnitAlat::where('jenis_alat_id', $jenis->id)->orderBy('kode_inventaris')->get();
        $units[0]->update(['merek' => 'Mitutoyo']);
        $units[1]->update(['merek' => 'Krisbow']);

        $catalogResponse = $this->actingAs($peminjam)->get(route('peminjam.portal'))->assertOk();
        $alatEntry = $catalogResponse->viewData('alatCatalog')->firstWhere('id', $jenis->id);
        $this->assertCount(2, $alatEntry['units']);
        $this->assertStringContainsString('Mitutoyo', $alatEntry['merek_ringkas']);
        $this->assertStringContainsString('Krisbow', $alatEntry['merek_ringkas']);

        $today = now()->toDateString();
        $this->actingAs($peminjam)->post(route('peminjam.store'), [
            'nama_peminjam' => 'Salsa Nabila',
            'nim_nip' => '2304101099',
            'kelas_prodi' => '2B - D3 Teknik Mesin',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => $today,
            'waktu_mulai' => '08:00',
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'alat' => [
                ['jenis_alat_id' => $jenis->id, 'unit_alat_id' => $units[1]->id, 'jumlah' => 1],
            ],
        ])->assertRedirect();

        $peminjaman = Peminjaman::with('rincian')->firstOrFail();
        $this->assertCount(1, $peminjaman->rincian);
        $this->assertSame($units[1]->id, $peminjaman->rincian->first()->unit_alat_id);

        $this->actingAs($peminjam)->get(route('peminjam.success', $peminjaman))
            ->assertOk()
            ->assertSee('INV-PM-02')
            ->assertSee('Krisbow');
    }

    public function test_pengajuan_ditolak_jika_unit_spesifik_tidak_tersedia(): void
    {
        $peminjam = $this->buatUser('peminjam');
        [, $jenis] = $this->buatKatalog();
        $unitDipinjam = UnitAlat::where('jenis_alat_id', $jenis->id)->orderBy('kode_inventaris')->skip(1)->firstOrFail();
        $unitDipinjam->update(['status' => 'Dipinjam']);

        $today = now()->toDateString();
        $this->actingAs($peminjam)->post(route('peminjam.store'), [
            'nama_peminjam' => 'Salsa Nabila',
            'nim_nip' => '2304101099',
            'kelas_prodi' => '2B',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => $today,
            'waktu_mulai' => '08:00',
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'alat' => [
                ['jenis_alat_id' => $jenis->id, 'unit_alat_id' => $unitDipinjam->id, 'jumlah' => 1],
            ],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('peminjaman', 0);
    }

    public function test_kelas_prodi_disimpan_uppercase_dan_nim_bisa_auto_isi_tiga_field(): void
    {
        $peminjam = $this->buatUser('peminjam');
        $plp = $this->buatUser('plp_teknisi');
        [, $jenis] = $this->buatKatalog();
        $today = now()->toDateString();

        $this->actingAs($peminjam)->post(route('peminjam.store'), [
            'nama_peminjam' => 'Dimas Pratama',
            'nim_nip' => '231511001',
            'kelas_prodi' => '2a - d3 teknik mesin',
            'nama_kelompok' => 'Kelompok Z',
            'jumlah_anggota' => 5,
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => $today,
            'waktu_mulai' => '08:00',
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'alat' => [
                ['jenis_alat_id' => $jenis->id, 'jumlah' => 1],
            ],
        ])->assertRedirect();

        $peminjaman = Peminjaman::firstOrFail();
        $this->assertSame('2A - D3 TEKNIK MESIN', $peminjaman->kelas_prodi);

        $this->actingAs($peminjam)
            ->getJson(route('peminjam.lookup-nim', ['nim' => '231511001']))
            ->assertOk()
            ->assertExactJson([
                'found' => true,
                'nim_nip' => '231511001',
                'nama_peminjam' => 'Dimas Pratama',
                'kelas_prodi' => '2A - D3 TEKNIK MESIN',
            ]);

        $this->actingAs($peminjam)
            ->getJson(route('peminjam.lookup-nim', ['nim' => '999999999']))
            ->assertOk()
            ->assertExactJson(['found' => false]);

        $this->actingAs($plp)
            ->getJson(route('peminjam.lookup-nim', ['nim' => '231511001']))
            ->assertForbidden();
    }
}
