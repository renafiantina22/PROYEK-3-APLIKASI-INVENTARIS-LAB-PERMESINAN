<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AreaPenyimpanan;
use App\Models\BahanHabisPakai;
use App\Models\JenisAlat;
use App\Models\LaporanInventaris;
use App\Models\PeranPengguna;
use App\Models\RincianLaporan;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanInventarisTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $tipeAkun): User
    {
        $peran = PeranPengguna::firstOrCreate(
            ['kode' => $tipeAkun],
            ['nama' => ucfirst($tipeAkun)]
        );

        $user = User::create([
            'name' => ucfirst($tipeAkun).' Laporan Test',
            'username' => $tipeAkun.'_laporan_'.uniqid(),
            'tipe_akun' => $tipeAkun,
            'peran_id' => $peran->id,
            'password' => 'password-test',
            'status' => 'Aktif',
        ]);

        if ($tipeAkun === 'admin') {
            Admin::create(['user_id' => $user->id]);
        }

        return $user;
    }

    private function buatInventaris(): array
    {
        $area = AreaPenyimpanan::create([
            'kode' => 'AREA-LAP-TEST',
            'nama' => 'Area Laporan Test',
        ]);
        $jenis = JenisAlat::create([
            'kode' => 'ALT-LAP-TEST',
            'nama' => 'Mikrometer Test',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
            'spesifikasi' => 'Ketelitian 0,01 mm',
        ]);
        $unitAlat = UnitAlat::create([
            'kode_inventaris' => 'INV-LAP-TEST',
            'merek' => 'Merek Lama',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);
        $bahan = BahanHabisPakai::create([
            'kode' => 'BHP-LAP-TEST',
            'nama' => 'Sarung Tangan Test',
            'merek' => 'Merek Bahan',
            'spesifikasi' => 'Ukuran M',
            'satuan' => 'pasang',
            'sifat' => 'Sekali habis',
            'stok' => 25,
            'min_stok' => 5,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        return [$unitAlat, $bahan];
    }

    private function dataLaporan(): array
    {
        return [
            'isi_laporan' => 'Inventaris seluruh alat dan bahan laboratorium',
            'kategori_periode' => 'Bulanan',
            'periode' => 'Desember 2026',
            'catatan_pengantar' => 'Pemeriksaan inventaris akhir tahun.',
        ];
    }

    public function test_admin_dapat_membuka_daftar_form_detail_dan_tracking_laporan(): void
    {
        $admin = $this->buatUser('admin');
        $laporan = LaporanInventaris::create([
            'admin_id' => $admin->admin->id,
            'nomor_dokumen' => 'LAP-LAB-2026/TEST',
            ...$this->dataLaporan(),
            'status_laporan' => 'Ditinjau Kalab',
            'status_kalab' => 'Belum Ditinjau',
        ]);

        $this->actingAs($admin)
            ->get(route('laporan-inventaris.index'))
            ->assertOk()
            ->assertSee($laporan->nomor_dokumen);

        $this->actingAs($admin)->get(route('laporan-inventaris.create'))->assertOk();
        $this->actingAs($admin)->get(route('laporan-inventaris.show', $laporan))->assertOk();
        $this->actingAs($admin)->get(route('laporan-inventaris.tracking', $laporan))->assertOk();
    }

    public function test_admin_membuat_laporan_dan_snapshot_alat_serta_bahan(): void
    {
        $admin = $this->buatUser('admin');
        [$unitAlat, $bahan] = $this->buatInventaris();

        $response = $this->actingAs($admin)
            ->post(route('laporan-inventaris.store'), $this->dataLaporan());

        $laporan = LaporanInventaris::firstOrFail();
        $response->assertRedirect(route('laporan-inventaris.index'))
            ->assertSessionHas('success');

        $this->assertSame($admin->admin->id, $laporan->admin_id);
        $this->assertSame('LAP-LAB-'.now()->format('Y').'/1', $laporan->nomor_dokumen);
        $this->assertSame('Ditinjau Kalab', $laporan->status_laporan);
        $this->assertSame('Belum Ditinjau', $laporan->status_kalab);
        $this->assertDatabaseCount('rincian_laporan', 2);

        $alatSnapshot = RincianLaporan::where('nama_item_salinan', 'Mikrometer Test INV-LAP-TEST')->firstOrFail();
        $bahanSnapshot = RincianLaporan::where('bahan_habis_pakai_id', $bahan->id)->firstOrFail();
        $this->assertNull($alatSnapshot->bahan_habis_pakai_id);
        $this->assertSame('Baik', $alatSnapshot->kondisi_stok_salinan);
        $this->assertSame('Area Laporan Test', $alatSnapshot->lokasi_salinan);
        $this->assertSame('Stok 25 pasang; minimum 5 pasang', $bahanSnapshot->kondisi_stok_salinan);

        $unitAlat->update(['merek' => 'Merek Baru', 'kondisi' => 'Rusak']);
        $bahan->update(['stok' => 1, 'status' => 'Stok menipis']);

        $this->assertSame('Baik', $alatSnapshot->fresh()->kondisi_stok_salinan);
        $this->assertSame('Stok 25 pasang; minimum 5 pasang', $bahanSnapshot->fresh()->kondisi_stok_salinan);
    }

    public function test_validasi_menolak_format_periode_yang_tidak_cocok(): void
    {
        $admin = $this->buatUser('admin');
        $data = $this->dataLaporan();
        $data['periode'] = 'Triwulan I 2026 (Jan–Mar)';

        $this->actingAs($admin)
            ->post(route('laporan-inventaris.store'), $data)
            ->assertSessionHasErrors('periode');

        $this->assertDatabaseCount('laporan_inventaris', 0);
        $this->assertDatabaseCount('rincian_laporan', 0);
    }

    public function test_hanya_admin_yang_dapat_mengakses_fitur_laporan_inventaris(): void
    {
        $pengguna = $this->buatUser('plp_teknisi');

        $this->actingAs($pengguna)->get(route('laporan-inventaris.index'))->assertForbidden();
        $this->actingAs($pengguna)->get(route('laporan-inventaris.create'))->assertForbidden();
        $this->actingAs($pengguna)->post(route('laporan-inventaris.store'), $this->dataLaporan())->assertForbidden();
    }
}
