<?php

namespace Tests\Feature;

use App\Models\AreaPenyimpanan;
use App\Models\PeranPengguna;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAlatTest extends TestCase
{
    use RefreshDatabase;

    private function buatAdmin(): User
    {
        $peran = PeranPengguna::firstOrCreate(
            ['kode' => 'admin'],
            ['nama' => 'Admin']
        );

        return User::create([
            'name' => 'Admin Test',
            'username' => 'admin_'.uniqid(),
            'tipe_akun' => 'admin',
            'peran_id' => $peran->id,
            'password' => '123456',
            'status' => 'Aktif',
        ]);
    }

    public function test_admin_daftar_dan_form_tambah_alat_hanya_menampilkan_unit_alat_tanpa_jenis_alat(): void
    {
        $admin = $this->buatAdmin();
        AreaPenyimpanan::create(['kode' => 'AREA-TEST', 'nama' => 'Area Kerja Bangku']);

        $this->actingAs($admin)
            ->get(route('alat.index'))
            ->assertOk()
            ->assertDontSee('+ Tambah Alat')
            ->assertDontSee('Master Jenis Alat')
            ->assertDontSee('Rincian');

        $this->actingAs($admin)
            ->get(route('alat.create'))
            ->assertOk()
            ->assertSee('No. inventaris resmi')
            ->assertSee('Nama alat')
            ->assertSee('Merk')
            ->assertSee('Kategori')
            ->assertSee('Spesifikasi')
            ->assertSee('Kondisi')
            ->assertDontSee('Buat jenis alat baru')
            ->assertDontSee('jenis_alat_id');
    }

    public function test_admin_bisa_menambah_dan_mengubah_unit_alat_langsung_tanpa_pilih_jenis_alat(): void
    {
        $admin = $this->buatAdmin();
        $area = AreaPenyimpanan::create(['kode' => 'AREA-TEST', 'nama' => 'Area Kerja Bangku']);

        $this->actingAs($admin)
            ->post(route('alat.store'), [
                'kode_inventaris' => 'INV-OBG-01',
                'nama_alat' => 'Obeng Plus PH2',
                'merek' => 'Tekiro',
                'kategori' => 'Alat kecil',
                'spesifikasi' => 'Mata (+) PH2 100mm',
                'kondisi' => 'Baik',
                'area_id' => $area->id,
            ])
            ->assertRedirect(route('alat.index'));

        $this->actingAs($admin)
            ->post(route('lokasi.alat.store'), [
                'kode_inventaris' => 'INV-OBG-02',
                'nama_alat' => 'Obeng Plus PH2',
                'merek' => 'Tekiro',
                'kategori' => 'Alat kecil',
                'spesifikasi' => 'Mata (+) PH2 100mm',
                'kondisi' => 'Rusak',
                'area_id' => $area->id,
            ])
            ->assertRedirect(route('lokasi.index'));

        $unit1 = UnitAlat::where('kode_inventaris', 'INV-OBG-01')->firstOrFail();
        $unit2 = UnitAlat::where('kode_inventaris', 'INV-OBG-02')->firstOrFail();

        $this->assertSame('Tersedia', $unit1->status);
        $this->assertSame('Tidak tersedia', $unit2->status);
        $this->assertSame($unit1->jenis_alat_id, $unit2->jenis_alat_id);

        $this->actingAs($admin)
            ->put(route('alat.update', $unit1), [
                'kode_inventaris' => 'INV-OBG-01',
                'nama_alat' => 'Obeng Plus PH2',
                'merek' => 'Krisbow',
                'kategori' => 'Alat kecil',
                'spesifikasi' => 'Mata (+) PH2 125mm',
                'kondisi' => 'Baik',
                'status' => 'Tersedia',
                'area_id' => $area->id,
            ])
            ->assertRedirect(route('alat.show', ['unitAlat' => $unit1, 'kelola' => 1]));

        $unit1->refresh();
        $this->assertSame('Krisbow', $unit1->merek);
        $this->assertNotSame($unit1->jenis_alat_id, $unit2->jenis_alat_id);
        $this->assertSame('Mata (+) PH2 125mm', $unit1->jenisAlat->spesifikasi);
    }
}
