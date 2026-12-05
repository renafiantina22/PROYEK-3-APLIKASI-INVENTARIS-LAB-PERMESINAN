<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\AreaPenyimpanan;
use App\Models\JenisAlat;
use App\Models\Kalab;
use App\Models\LaporanInventaris;
use App\Models\LaporanKerusakan;
use App\Models\PeranPengguna;
use App\Models\RincianLaporan;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersetujuanLaporanTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $tipeAkun): User
    {
        $peran = PeranPengguna::firstOrCreate(
            ['kode' => $tipeAkun],
            ['nama' => ucfirst($tipeAkun)]
        );

        return User::create([
            'name' => ucfirst($tipeAkun).' Persetujuan Test',
            'username' => $tipeAkun.'_approval_'.uniqid(),
            'tipe_akun' => $tipeAkun,
            'peran_id' => $peran->getKey(),
            'password' => 'password-test',
            'status' => 'Aktif',
        ]);
    }

    private function buatKalab(): User
    {
        $user = $this->buatUser('kalab');
        Kalab::create(['user_id' => $user->getKey()]);

        return $user;
    }

    public function test_hanya_kalab_yang_dapat_membuka_antrean_persetujuan_laporan(): void
    {
        $admin = $this->buatUser('admin');

        $this->actingAs($admin)
            ->get(route('kalab.persetujuan.index'))
            ->assertForbidden();

        $this->actingAs($this->buatKalab())
            ->get(route('kalab.persetujuan.index'))
            ->assertOk();
    }

    public function test_kalab_dapat_menyetujui_laporan_inventaris_dan_mencatat_riwayat(): void
    {
        $adminUser = $this->buatUser('admin');
        $admin = Admin::create(['user_id' => $adminUser->getKey()]);
        $kalabUser = $this->buatKalab();
        $laporan = LaporanInventaris::create([
            'admin_id' => $admin->getKey(),
            'nomor_dokumen' => 'LAP-TEST-APPROVAL-01',
            'isi_laporan' => 'Ringkasan pemeriksaan alat laboratorium.',
            'kategori_periode' => 'Bulanan',
            'periode' => 'Desember 2026',
            'status_laporan' => 'Ditinjau Kalab',
            'status_kalab' => 'Belum Ditinjau',
        ]);
        $rincian = RincianLaporan::create([
            'laporan_id' => $laporan->getKey(),
            'nama_item_salinan' => 'Mikrometer INV-APR-01',
            'kategori_salinan' => 'Alat kecil',
            'kondisi_stok_salinan' => 'Baik',
            'status_salinan' => 'Tersedia',
        ]);

        $this->actingAs($kalabUser)
            ->post(route('kalab.persetujuan.item-review', ['id' => $laporan->getKey(), 'rincianId' => $rincian->getKey()]), [
                'tinjauan_kalab' => 'Disetujui',
            ])
            ->assertRedirect(route('kalab.persetujuan.show', $laporan->getKey()));

        $this->actingAs($kalabUser)
            ->post(route('kalab.persetujuan.decide', $laporan->getKey()), [
                'keputusan' => 'Disetujui',
            ])
            ->assertRedirect(route('kalab.persetujuan.index'));

        $this->assertDatabaseHas('laporan_inventaris', [
            'id_laporan' => $laporan->getKey(),
            'status_laporan' => 'Disetujui Kalab',
            'status_kalab' => 'Disetujui',
            'keputusan_kalab' => 'Disetujui',
        ]);
        $this->assertDatabaseHas('keputusan_persetujuan', [
            'kalab_id' => $kalabUser->kalab->getKey(),
            'laporan_id' => $laporan->getKey(),
            'keputusan' => 'Disetujui',
        ]);
    }

    public function test_kalab_dapat_meminta_revisi_laporan_kerusakan(): void
    {
        $area = AreaPenyimpanan::create(['kode' => 'AREA-APR-TEST', 'nama' => 'Area Approval Test']);
        $jenis = JenisAlat::create([
            'kode' => 'ALT-APR-TEST',
            'nama' => 'Alat Approval Test',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
            'spesifikasi' => 'Spesifikasi test',
        ]);
        $unit = UnitAlat::create([
            'kode_inventaris' => 'INV-APR-TEST',
            'jenis_alat_id' => $jenis->getKey(),
            'area_id' => $area->getKey(),
            'kondisi' => 'Rusak',
            'status' => 'Tidak tersedia',
        ]);
        $laporan = LaporanKerusakan::create([
            'unit_alat_id' => $unit->getKey(),
            'nama_alat_unit' => 'Alat Approval Test INV-APR-TEST',
            'bagian_rusak' => 'Motor',
            'tingkat_kerusakan' => 'Sedang',
            'deskripsi_kerusakan' => 'Motor perlu pemeriksaan.',
            'tindak_lanjut' => 'Ajukan perbaikan',
            'status' => 'Ditinjau Kalab',
            'status_kalab' => 'Belum Ditinjau',
        ]);
        $kalabUser = $this->buatKalab();

        $this->actingAs($kalabUser)
            ->post(route('kalab.kerusakan.decide', $laporan->getKey()), [
                'keputusan' => 'Perlu Revisi',
                'catatan_revisi' => 'Mohon rincikan tindak lanjut yang diusulkan.',
            ])
            ->assertRedirect(route('kalab.kerusakan.index'));

        $this->assertDatabaseHas('laporan_kerusakan', [
            'id_kerusakan' => $laporan->getKey(),
            'status' => 'Perlu Revisi',
            'status_kalab' => 'Perlu Revisi',
        ]);
        $this->assertDatabaseHas('keputusan_persetujuan', [
            'laporan_kerusakan_id' => $laporan->getKey(),
            'keputusan' => 'Perlu Revisi',
        ]);
    }

    public function test_catatan_wajib_diisi_ketika_kalab_meminta_revisi(): void
    {
        $adminUser = $this->buatUser('admin');
        $admin = Admin::create(['user_id' => $adminUser->getKey()]);
        $laporan = LaporanInventaris::create([
            'admin_id' => $admin->getKey(),
            'nomor_dokumen' => 'LAP-TEST-REVISION-01',
            'isi_laporan' => 'Ringkasan pemeriksaan alat laboratorium.',
            'kategori_periode' => 'Bulanan',
            'periode' => 'Desember 2026',
            'status_laporan' => 'Ditinjau Kalab',
            'status_kalab' => 'Belum Ditinjau',
        ]);

        $this->actingAs($this->buatKalab())
            ->from(route('kalab.persetujuan.show', $laporan->getKey()))
            ->post(route('kalab.persetujuan.decide', $laporan->getKey()), [
                'keputusan' => 'Perlu Revisi',
            ])
            ->assertRedirect(route('kalab.persetujuan.show', $laporan->getKey()));

        $this->assertDatabaseHas('laporan_inventaris', [
            'id_laporan' => $laporan->getKey(),
            'status_laporan' => 'Ditinjau Kalab',
        ]);
        $this->assertDatabaseCount('keputusan_persetujuan', 0);
    }
}
