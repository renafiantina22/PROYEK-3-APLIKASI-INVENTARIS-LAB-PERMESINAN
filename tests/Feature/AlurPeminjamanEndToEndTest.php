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
use App\Models\PlpTeknisi;
use App\Models\UnitAlat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlurPeminjamanEndToEndTest extends TestCase
{
    use RefreshDatabase;

    private function buatAkun(string $tipe): User
    {
        $peran = PeranPengguna::firstOrCreate(
            ['kode' => $tipe],
            ['nama' => ucfirst($tipe)]
        );

        $user = User::create([
            'name' => ucfirst($tipe).' E2E',
            'username' => $tipe.'_e2e_'.uniqid(),
            'tipe_akun' => $tipe,
            'peran_id' => $peran->id,
            'password' => '123456',
            'status' => 'Aktif',
        ]);

        if ($tipe === 'plp_teknisi') {
            PlpTeknisi::create(['user_id' => $user->id]);
        } elseif ($tipe === 'peminjam') {
            Peminjam::create([
                'user_id' => $user->id,
                'identitas_terminal' => 'e2e_'.uniqid(),
            ]);
        }

        return $user;
    }

    public function test_alur_lengkap_paket_pengajuan_persetujuan_hingga_pengembalian(): void
    {
        $plp = $this->buatAkun('plp_teknisi');
        $peminjam = $this->buatAkun('peminjam');

        $area = AreaPenyimpanan::create(['kode' => 'AREA-E2E', 'nama' => 'Area E2E']);
        $jenis = JenisAlat::create([
            'kode' => 'ALT-E2E',
            'nama' => 'Pahat Bubut E2E',
            'kategori' => 'Alat kecil',
            'jenis_ukur' => 'Alat tangan',
        ]);

        $u1 = UnitAlat::create([
            'kode_inventaris' => 'INV-E2E-01',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);
        $u2 = UnitAlat::create([
            'kode_inventaris' => 'INV-E2E-02',
            'jenis_alat_id' => $jenis->id,
            'area_id' => $area->id,
            'kondisi' => 'Baik',
            'status' => 'Tersedia',
        ]);

        $bahanUlang = BahanHabisPakai::create([
            'kode' => 'BHP-E2E-1',
            'nama' => 'Sarung Tangan E2E',
            'satuan' => 'Pasang',
            'sifat' => 'Pakai ulang',
            'stok' => 10,
            'min_stok' => 2,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);
        $bahanHabis = BahanHabisPakai::create([
            'kode' => 'BHP-E2E-2',
            'nama' => 'Coolant E2E',
            'satuan' => 'Liter',
            'sifat' => 'Sekali habis',
            'stok' => 10,
            'min_stok' => 2,
            'area_id' => $area->id,
            'status' => 'Tersedia',
        ]);

        $paket = PaketPraktikum::create([
            'kode' => 'PKG-E2E',
            'nama' => 'Paket Bubut E2E',
            'is_aktif' => true,
        ]);
        KomponenPaket::create([
            'paket_praktikum_id' => $paket->id,
            'tipe_item' => 'alat',
            'jenis_alat_id' => $jenis->id,
            'jumlah' => 2,
        ]);
        KomponenPaket::create([
            'paket_praktikum_id' => $paket->id,
            'tipe_item' => 'bahan',
            'bahan_habis_pakai_id' => $bahanUlang->id,
            'jumlah' => 2,
        ]);
        KomponenPaket::create([
            'paket_praktikum_id' => $paket->id,
            'tipe_item' => 'bahan',
            'bahan_habis_pakai_id' => $bahanHabis->id,
            'jumlah' => 1,
        ]);

        $today = now()->toDateString();

        $this->actingAs($peminjam)->post(route('peminjam.store'), [
            'nama_peminjam' => 'Nabila Putri',
            'nim_nip' => '2304101014',
            'kelas_prodi' => '2A - D3 Teknik Mesin',
            'jenis_peminjaman' => 'Praktikum di Laboratorium',
            'tanggal_pinjam' => $today,
            'waktu_mulai' => '08:00',
            'waktu_rencana_kembali' => '12:00',
            'sesi' => 'Sesi Pagi (07.00-12.00)',
            'paket' => [
                ['paket_praktikum_id' => $paket->id, 'jumlah_paket' => 1],
            ],
        ])->assertRedirect();

        $loan = Peminjaman::with('rincian')->firstOrFail();
        $this->assertSame('Diajukan', $loan->status);

        $this->actingAs($plp)->get(route('dashboard'))->assertOk()->assertSee($loan->kode_peminjaman);

        $this->actingAs($plp)->post(route('persetujuan.approve', $loan), [
            'kondisi_awal' => 'Baik',
            'lengkap_awal' => '1',
            'bersih_awal' => '1',
        ])->assertRedirect(route('persetujuan.index'));

        $loan->refresh()->load('serahUnit');
        $this->assertSame('Aktif', $loan->status);
        $this->assertCount(2, $loan->serahUnit);
        $this->assertSame(8, $bahanUlang->fresh()->stok);
        $this->assertSame(9, $bahanHabis->fresh()->stok);

        $this->actingAs($plp)->get(route('peminjaman.aktif'))->assertOk()->assertSee($loan->kode_peminjaman);

        $rUlang = $loan->rincian->firstWhere('bahan_habis_pakai_id', $bahanUlang->id);
        $s1 = $loan->serahUnit->firstWhere('unit_alat_id', $u1->id);
        $s2 = $loan->serahUnit->firstWhere('unit_alat_id', $u2->id);

        $this->actingAs($plp)->post(route('pengembalian.store', $loan), [
            'catatan' => 'Satu unit baik, satu unit ujung aus',
            'unit' => [
                $s1->id => ['kondisi_kembali' => 'Baik', 'lengkap' => '1', 'bersih' => '1'],
                $s2->id => ['kondisi_kembali' => 'Rusak', 'lengkap' => '1', 'bersih' => '1', 'catatan' => 'Mata pahat aus'],
            ],
            'bahan' => [
                $rUlang->id => ['jumlah_kembali' => 2, 'kondisi_kembali' => 'Kembali, layak pakai'],
            ],
        ])->assertRedirect(route('pengembalian.index'));

        $loan->refresh();
        $this->assertSame('Selesai', $loan->status);
        $this->assertSame('Rusak', $loan->pengembalian->hasil);
        $this->assertSame('Tersedia', $u1->fresh()->status);
        $this->assertSame('Tidak tersedia', $u2->fresh()->status);
        $this->assertSame('Rusak', $u2->fresh()->kondisi);
        $this->assertSame(10, $bahanUlang->fresh()->stok);
        $this->assertSame(9, $bahanHabis->fresh()->stok);
        $this->assertDatabaseHas('laporan_kerusakan', [
            'unit_alat_id' => $u2->id,
            'rincian_pengembalian_id' => $loan->pengembalian->rincian()->where('serah_unit_id', $s2->id)->value('id'),
            'ditemukan_saat' => 'Pengembalian',
            'status' => 'Dilaporkan',
        ]);

        $this->actingAs($plp)->get(route('peminjaman.riwayat'))->assertOk()->assertSee($loan->kode_peminjaman);
    }
}
