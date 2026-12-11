<?php

namespace Tests\Feature;

use App\Models\AreaPenyimpanan;
use App\Models\JenisAlat;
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

    public function test_admin_daftar_dan_form_tambah_alat_menampilkan_menu_dan_pilihan_jenis_alat(): void
    {
        $admin = $this->buatAdmin();
        $area = AreaPenyimpanan::create(['kode' => 'AREA-TEST', 'nama' => 'Area Kerja Bangku']);

        $this->actingAs($admin)
            ->get(route('alat.index'))
            ->assertOk()
            ->assertSee('Master Jenis Alat')
            ->assertDontSee('+ Tambah Unit Alat')
            ->assertSee('Detail');

        $this->actingAs($admin)
            ->get(route('jenis-alat.index'))
            ->assertOk()
            ->assertSee('Master Jenis Alat')
            ->assertSee('Daftar Jenis Alat')
            ->assertDontSee('Daftar Unit Alat')
            ->assertDontSee('Hapus');

        $this->actingAs($admin)
            ->get(route('lokasi.index', ['area_id' => $area->id, 'tambah' => 'alat']))
            ->assertRedirect(route('alat.create', ['area_id' => $area->id, 'from' => 'lokasi']));

        $this->actingAs($admin)
            ->get(route('alat.create', ['area_id' => $area->id, 'from' => 'lokasi']))
            ->assertOk()
            ->assertSee('Tambah Unit Alat ke Lokasi')
            ->assertSee('Lokasi penyimpanan dikunci sesuai folder yang sedang dibuka.')
            ->assertDontSee('<select id="loc-area"', false);

        $this->actingAs($admin)
            ->get(route('alat.create'))
            ->assertOk()
            ->assertSee('No. inventaris resmi')
            ->assertSee('Nama alat')
            ->assertSee('Jenis alat')
            ->assertSee('jenis_alat_id')
            ->assertSee('Pilih Jenis Alat')
            ->assertSee('Tambah Jenis Alat Baru')
            ->assertDontSee('name="kondisi"', false);
    }

    public function test_admin_bisa_menambah_unit_alat_dengan_memilih_jenis_alat_yang_sudah_ada(): void
    {
        $admin = $this->buatAdmin();
        $area = AreaPenyimpanan::create(['kode' => 'AREA-TEST', 'nama' => 'Area Alat Ukur']);
        $jenis = JenisAlat::create([
            'kode' => 'JA-001',
            'nama' => 'Jangka Sorong Digital',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
            'spesifikasi' => '0-150 mm, ketelitian 0.01 mm',
        ]);

        $this->actingAs($admin)
            ->post(route('alat.store'), [
                'kode_inventaris' => 'INV-JS-01',
                'jenis_alat_id' => $jenis->id,
                'merek' => 'Mitutoyo',
                'kondisi' => 'Baik',
                'area_id' => $area->id,
            ])
            ->assertRedirect(route('alat.index'));

        $this->actingAs($admin)
            ->post(route('lokasi.alat.store'), [
                'kode_inventaris' => 'INV-JS-02',
                'jenis_alat_id' => $jenis->id,
                'merek' => 'Mitutoyo',
                'kondisi' => 'Baik',
                'area_id' => $area->id,
            ])
            ->assertRedirect(route('lokasi.index'));

        $unit1 = UnitAlat::where('kode_inventaris', 'INV-JS-01')->firstOrFail();
        $unit2 = UnitAlat::where('kode_inventaris', 'INV-JS-02')->firstOrFail();

        $this->assertSame($jenis->id, $unit1->jenis_alat_id);
        $this->assertSame($jenis->id, $unit2->jenis_alat_id);
    }

    public function test_admin_bisa_melihat_daftar_unit_yang_masuk_ke_dalam_jenis_alat(): void
    {
        $admin = $this->buatAdmin();
        $area = AreaPenyimpanan::create(['kode' => 'AREA-TEST', 'nama' => 'Area Alat Ukur']);
        $jenisTarget = JenisAlat::create([
            'kode' => 'JA-010',
            'nama' => 'Mikrometer Luar',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat ukur',
            'spesifikasi' => '0-25 mm',
        ]);
        $jenisLain = JenisAlat::create([
            'kode' => 'JA-011',
            'nama' => 'Kunci Pas 17 mm',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat tangan',
            'spesifikasi' => 'Chrome Vanadium',
        ]);

        UnitAlat::create([
            'kode_inventaris' => 'INV-MK-01',
            'merek' => 'Mitutoyo',
            'jenis_alat_id' => $jenisTarget->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);
        UnitAlat::create([
            'kode_inventaris' => 'INV-KP-01',
            'merek' => 'Tekiro',
            'jenis_alat_id' => $jenisLain->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $this->actingAs($admin)
            ->get(route('jenis-alat.show', $jenisTarget))
            ->assertOk()
            ->assertSee('Mikrometer Luar')
            ->assertSee('INV-MK-01')
            ->assertSee('Mitutoyo')
            ->assertDontSee('INV-KP-01');

        $this->actingAs($admin)
            ->get(route('jenis-alat.edit', $jenisTarget))
            ->assertOk()
            ->assertSee('Daftar Unit Alat Terdaftar')
            ->assertSee('INV-MK-01')
            ->assertDontSee('INV-KP-01');

        $this->actingAs($admin)
            ->delete(route('jenis-alat.destroy', $jenisTarget))
            ->assertRedirect(route('jenis-alat.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('jenis_alat', ['id' => $jenisTarget->id]);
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
