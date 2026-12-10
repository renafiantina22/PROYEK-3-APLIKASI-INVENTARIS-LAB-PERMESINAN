<?php

namespace Tests\Feature;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\PaketPraktikum;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\PeranPengguna;
use App\Models\PilihanPaket;
use App\Models\PlpTeknisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PaketPraktikumTest extends TestCase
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
            'username' => $tipeAkun.'_test_'.uniqid(),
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
                'identitas_terminal' => 'terminal_'.uniqid(),
            ]);
        }

        return $user;
    }

    private function buatMasterItem(): array
    {
        $area = AreaPenyimpanan::create([
            'kode' => 'AREA-TEST',
            'nama' => 'Area Test',
        ]);

        $jenis = JenisAlat::create([
            'kode' => 'ALT-TEST',
            'nama' => 'Mesin Bubut Test',
            'kategori' => 'Alat besar',
            'jenis_ukur' => 'Alat besar',
            'spesifikasi' => 'Test Spec',
        ]);

        $bahan = BahanHabisPakai::create([
            'kode' => 'BHP-TEST',
            'nama' => 'Sarung Tangan Test',
            'satuan' => 'Pasang',
            'sifat' => 'Pakai ulang',
            'stok' => 10,
            'min_stok' => 2,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        return [$jenis, $bahan];
    }

    public function test_hanya_plp_teknisi_yang_bisa_mengakses_paket_praktikum(): void
    {
        $peminjam = $this->buatUser('peminjam');
        $plp = $this->buatUser('plp_teknisi');

        $this->actingAs($peminjam)->get(route('paket.index'))->assertForbidden();
        $this->actingAs($plp)->get(route('paket.index'))->assertOk();
    }

    public function test_plp_bisa_membuat_mengubah_dan_menghapus_paket_praktikum(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$jenis, $bahan] = $this->buatMasterItem();

        $this->actingAs($plp)->get(route('paket.create'))->assertOk();

        $this->actingAs($plp)->post(route('paket.store'), [
            'kode' => 'pkg-099',
            'nama' => 'Paket Uji Coba',
            'keterangan' => 'Keterangan uji',
            'deskripsi' => 'Deskripsi uji',
            'is_aktif' => '1',
            'komponen' => [
                ['tipe_item' => 'alat', 'item_id' => $jenis->id, 'jumlah' => 1],
                ['tipe_item' => 'alat', 'item_id' => $jenis->id, 'jumlah' => 2],
                ['tipe_item' => 'bahan', 'item_id' => $bahan->id, 'jumlah' => 3],
            ],
        ])->assertRedirect(route('paket.index'));

        $paket = PaketPraktikum::where('kode', 'PKG-099')->firstOrFail();
        $this->assertSame('Paket Uji Coba', $paket->nama);
        $this->assertCount(2, $paket->komponen);
        $this->assertSame(3, $paket->komponen()->where('tipe_item', 'alat')->firstOrFail()->jumlah);

        $this->actingAs($plp)->get(route('paket.edit', $paket))->assertOk();

        $this->actingAs($plp)->put(route('paket.update', $paket), [
            'kode' => 'PKG-099',
            'nama' => 'Paket Uji Coba Revisi',
            'is_aktif' => '0',
            'komponen' => [
                ['tipe_item' => 'bahan', 'item_id' => $bahan->id, 'jumlah' => 5],
            ],
        ])->assertRedirect(route('paket.index'));

        $paket->refresh();
        $this->assertSame('Paket Uji Coba Revisi', $paket->nama);
        $this->assertFalse($paket->is_aktif);
        $this->assertCount(1, $paket->komponen);

        $this->actingAs($plp)->delete(route('paket.destroy', $paket))
            ->assertRedirect(route('paket.index'));

        $this->assertDatabaseMissing('paket_praktikum', ['id' => $paket->id]);
    }

    public function test_paket_yang_sudah_dipakai_peminjaman_tidak_bisa_dihapus(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        $paket = PaketPraktikum::create([
            'kode' => 'PKG-LOCK',
            'nama' => 'Paket Terpakai',
            'is_aktif' => true,
        ]);

        $peminjaman = Peminjaman::create([
            'kode_peminjaman' => 'PJ-LOCK-01',
            'nama_peminjam' => 'Tester',
            'nim_nip' => '2304101999',
            'kelas_prodi' => '2A',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => '2026-12-04',
            'waktu_mulai' => '08:00',
            'tanggal_rencana_kembali' => '2026-12-04',
            'waktu_rencana_kembali' => '12:00',
        ]);

        PilihanPaket::create([
            'peminjaman_id' => $peminjaman->id,
            'paket_praktikum_id' => $paket->id,
            'jumlah_paket' => 1,
        ]);

        $this->actingAs($plp)
            ->delete(route('paket.destroy', $paket))
            ->assertRedirect(route('paket.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('paket_praktikum', ['id' => $paket->id]);
    }

    public function test_plp_bisa_upload_ganti_dan_hapus_gambar_paket_praktikum(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$jenis, $bahan] = $this->buatMasterItem();

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fileAwal = UploadedFile::fake()->createWithContent('paket-awal.png', $pngBinary);

        $this->actingAs($plp)->post(route('paket.store'), [
            'kode' => 'PKG-IMG',
            'nama' => 'Paket Dengan Gambar',
            'is_aktif' => '1',
            'gambar' => $fileAwal,
            'komponen' => [
                ['tipe_item' => 'alat', 'item_id' => $jenis->id, 'jumlah' => 1],
            ],
        ])->assertRedirect(route('paket.index'));

        $paket = PaketPraktikum::where('kode', 'PKG-IMG')->firstOrFail();
        $pathAwal = $paket->gambar;
        $this->assertNotNull($pathAwal);
        $this->assertStringStartsWith('uploads/paket/', $pathAwal);
        $this->assertFileExists(public_path($pathAwal));

        $this->actingAs($plp)->get(route('paket.index'))
            ->assertOk()
            ->assertSee($paket->gambarUrl());

        $fileBaru = UploadedFile::fake()->createWithContent('paket-baru.png', $pngBinary);
        $this->actingAs($plp)->put(route('paket.update', $paket), [
            'kode' => 'PKG-IMG',
            'nama' => 'Paket Gambar Baru',
            'is_aktif' => '1',
            'gambar' => $fileBaru,
            'komponen' => [
                ['tipe_item' => 'bahan', 'item_id' => $bahan->id, 'jumlah' => 2],
            ],
        ])->assertRedirect(route('paket.index'));

        $paket->refresh();
        $pathBaru = $paket->gambar;
        $this->assertNotSame($pathAwal, $pathBaru);
        $this->assertFileDoesNotExist(public_path($pathAwal));
        $this->assertFileExists(public_path($pathBaru));

        $this->actingAs($plp)->delete(route('paket.destroy', $paket))
            ->assertRedirect(route('paket.index'));

        $this->assertFileDoesNotExist(public_path($pathBaru));
    }
}
