<?php

namespace Tests\Feature;

use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\Peminjam;
use App\Models\Peminjaman;
use App\Models\PeranPengguna;
use App\Models\PlpTeknisi;
use App\Models\RincianPeminjaman;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class PersetujuanPeminjamanTest extends TestCase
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

    private function buatPengajuanDiajukan(): array
    {
        $area = AreaPenyimpanan::create(['kode' => 'AREA-ACC', 'nama' => 'Area Persetujuan']);
        $jenis = JenisAlat::create([
            'kode' => 'ALT-ACC',
            'nama' => 'Jangka Sorong Acc',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
        ]);

        $unit1 = UnitAlat::create([
            'kode_inventaris' => 'INV-ACC-01',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $bahan = BahanHabisPakai::create([
            'kode' => 'BHP-ACC',
            'nama' => 'Amplas Acc',
            'satuan' => 'Lembar',
            'sifat' => 'Sekali habis',
            'stok' => 5,
            'min_stok' => 2,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        $peminjaman = Peminjaman::create([
            'kode_peminjaman' => 'LN-2026-901',
            'nama_peminjam' => 'Raka Pratama',
            'nim_nip' => '2304101001',
            'kelas_prodi' => '2A',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => now()->toDateString(),
            'waktu_mulai' => '08:00',
            'tanggal_rencana_kembali' => now()->toDateString(),
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'status' => 'Diajukan',
        ]);

        $rincianAlat = RincianPeminjaman::create([
            'peminjaman_id' => $peminjaman->id,
            'tipe_item' => 'alat',
            'jenis_alat_id' => $jenis->id,
            'jumlah' => 1,
        ]);

        $rincianBahan = RincianPeminjaman::create([
            'peminjaman_id' => $peminjaman->id,
            'tipe_item' => 'bahan',
            'bahan_habis_pakai_id' => $bahan->id,
            'jumlah' => 4,
        ]);

        return [$peminjaman, $unit1, $bahan, $rincianAlat, $rincianBahan];
    }

    public function test_hanya_plp_teknisi_yang_bisa_mengakses_persetujuan(): void
    {
        $peminjam = $this->buatUser('peminjam');
        $plp = $this->buatUser('plp_teknisi');

        $this->actingAs($peminjam)->get(route('persetujuan.index'))->assertForbidden();
        $this->actingAs($plp)->get(route('persetujuan.index'))->assertOk();
    }

    public function test_plp_bisa_menyetujui_peminjaman_dan_menyerahkan_unit(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, $unit1, $bahan] = $this->buatPengajuanDiajukan();

        $this->actingAs($plp)->post(route('persetujuan.approve', $peminjaman), [
            'kondisi_awal' => 'Baik',
            'lengkap_awal' => '1',
            'bersih_awal' => '1',
            'catatan_awal' => 'Dicek lengkap',
        ])->assertRedirect(route('persetujuan.index'));

        $peminjaman->refresh();
        $unit1->refresh();
        $bahan->refresh();

        $this->assertSame('Aktif', $peminjaman->status);
        $this->assertSame('Dipinjam', $unit1->status);
        $this->assertSame(1, $bahan->stok);
        $this->assertSame('Stok menipis', $bahan->status);
        $this->assertDatabaseHas('serah_unit', [
            'peminjaman_id' => $peminjaman->id,
            'unit_alat_id' => $unit1->id,
            'kondisi_awal' => 'Baik',
        ]);
        $this->assertDatabaseHas('riwayat_alat', [
            'unit_alat_id' => $unit1->id,
            'jenis_kejadian' => 'Peminjaman',
        ]);
    }

    public function test_plp_bisa_menolak_pengajuan_dengan_alasan(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, $unit1, $bahan] = $this->buatPengajuanDiajukan();

        $this->actingAs($plp)->post(route('persetujuan.reject', $peminjaman), [
            'alasan_tolak' => 'Alat sedang dipakai kelas lain',
        ])->assertRedirect(route('persetujuan.index'));

        $peminjaman->refresh();
        $unit1->refresh();
        $bahan->refresh();

        $this->assertSame('Ditolak', $peminjaman->status);
        $this->assertSame('Alat sedang dipakai kelas lain', $peminjaman->alasan_tolak);
        $this->assertSame('Tersedia', $unit1->status);
        $this->assertSame(5, $bahan->stok);
    }

    public function test_plp_bisa_upload_foto_bukti_serah_terima_saat_menyetujui(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman] = $this->buatPengajuanDiajukan();

        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $fotoSerah = UploadedFile::fake()->createWithContent('serah.png', $pngBinary);

        $this->actingAs($plp)->post(route('persetujuan.approve', $peminjaman), [
            'kondisi_awal' => 'Baik',
            'lengkap_awal' => '1',
            'bersih_awal' => '1',
            'gambar_serah' => $fotoSerah,
        ])->assertRedirect(route('persetujuan.index'));

        $peminjaman->refresh();
        $this->assertNotNull($peminjaman->gambar_serah);
        $this->assertStringStartsWith('uploads/peminjaman/', $peminjaman->gambar_serah);
        $this->assertFileExists(public_path($peminjaman->gambar_serah));

        $this->actingAs($plp)->get(route('peminjaman.aktif'))
            ->assertOk()
            ->assertSee($peminjaman->gambarSerahUrl());

        $this->actingAs($plp)->get(route('pengembalian.index', ['open' => $peminjaman->id]))
            ->assertOk()
            ->assertSee($peminjaman->gambarSerahUrl());

        Peminjaman::removeStoredFile($peminjaman->gambar_serah);
    }

    public function test_persetujuan_menyerahkan_unit_spesifik_sesuai_pilihan_peminjam(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, $unit1, , $rincianAlat] = $this->buatPengajuanDiajukan();

        $unit1->update(['merek' => 'Mitutoyo']);
        $unit2 = UnitAlat::create([
            'kode_inventaris' => 'INV-ACC-02',
            'merek' => 'Krisbow',
            'jenis_alat_id' => $unit1->jenis_alat_id,
            'area_id' => $unit1->area_id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $rincianAlat->update(['unit_alat_id' => $unit2->id]);

        $this->actingAs($plp)->get(route('persetujuan.index'))
            ->assertOk()
            ->assertSee('INV-ACC-02')
            ->assertSee('Krisbow');

        $this->actingAs($plp)->post(route('persetujuan.approve', $peminjaman), [
            'kondisi_awal' => 'Baik',
            'lengkap_awal' => '1',
            'bersih_awal' => '1',
        ])->assertRedirect(route('persetujuan.index'));

        $this->assertSame('Tersedia', $unit1->fresh()->status);
        $this->assertSame('Dipinjam', $unit2->fresh()->status);
        $this->assertDatabaseHas('serah_unit', [
            'peminjaman_id' => $peminjaman->id,
            'unit_alat_id' => $unit2->id,
        ]);
    }

    public function test_plp_bisa_memilih_unit_saat_persetujuan_dan_menolak_unit_ganda(): void
    {
        $plp = $this->buatUser('plp_teknisi');
        [$peminjaman, $unit1, , $rincianAlat] = $this->buatPengajuanDiajukan();

        $unit2 = UnitAlat::create([
            'kode_inventaris' => 'INV-ACC-02',
            'merek' => 'Krisbow',
            'jenis_alat_id' => $unit1->jenis_alat_id,
            'area_id' => $unit1->area_id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $rincianAlat->update(['jumlah' => 2]);

        $this->actingAs($plp)->post(route('persetujuan.approve', $peminjaman), [
            'kondisi_awal' => 'Baik',
            'unit_pilihan' => [
                $rincianAlat->id => [$unit2->id, $unit2->id],
            ],
        ])->assertSessionHas('error');

        $this->assertSame('Diajukan', $peminjaman->fresh()->status);

        $rincianAlat->update(['jumlah' => 1]);

        $this->actingAs($plp)->post(route('persetujuan.approve', $peminjaman), [
            'kondisi_awal' => 'Baik',
            'unit_pilihan' => [
                $rincianAlat->id => [$unit2->id],
            ],
        ])->assertRedirect(route('persetujuan.index'));

        $this->assertSame('Aktif', $peminjaman->fresh()->status);
        $this->assertSame('Tersedia', $unit1->fresh()->status);
        $this->assertSame('Dipinjam', $unit2->fresh()->status);
        $this->assertDatabaseHas('serah_unit', [
            'peminjaman_id' => $peminjaman->id,
            'unit_alat_id' => $unit2->id,
        ]);
    }
}
