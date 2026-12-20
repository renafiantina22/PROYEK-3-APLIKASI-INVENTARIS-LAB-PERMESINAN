# Sistem Inventaris Lab Teknik Mesin (POLBAN)

Aplikasi web terpadu untuk **inventarisasi, pemeliharaan rutin, pelaporan kerusakan dan penggantian/penghapusan, penyusunan laporan berkala, serta peminjaman dan pengembalian alat & bahan** di Laboratorium Permesinan, Jurusan Teknik Mesin, Politeknik Negeri Bandung.

Proyek ini dikembangkan untuk memenuhi mata kuliah **Proyek 3 — Pengembangan Perangkat Lunak Berbasis Web**.

---

## Tautan Penting

> **Catatan:** Ganti tautan *placeholder* di bawah dengan URL hosting dan video YouTube final kalian.

| Tautan | URL |
| --- | --- |
| **Aplikasi Web (Live Demo / Hosting)** | [Buka Aplikasi (Ganti dengan URL Hosting)](https://isi-link-aplikasi-hosting-di-sini.com) |
| **Video Demonstrasi (YouTube)** | [Tonton Video Demonstrasi di YouTube (Ganti dengan URL YouTube)](https://youtu.be/isi-link-youtube-di-sini) |
| **Repository GitHub** | https://github.com/renafiantina22/PROYEK-3-APLIKASI-INVENTARIS-LAB-PERMESINAN |

---

## Anggota Kelompok

**Kelompok 2 — Kelas 2A**

| No | Nama | NIM | Peran | Fokus Modul Utama |
| --- | --- | --- | --- | --- |
| 1 | **Rama Dwi Nugraha** | 251511027 | Team Leader | Autentikasi, Dashboard, Pengguna, Lokasi Penyimpanan, Master Jenis Alat, Unit Alat, Bahan/Stok, Responsif & Deployment |
| 2 | **Rena Fiantina** | 251511028 | Anggota | Jadwal & Catatan Perawatan, Laporan Kerusakan & Penyelesaian, Laporan Inventaris & Revisi, Persetujuan Kalab, Pemantauan Kajur, Ekspor PDF/Excel, Log Aktivitas |
| 3 | **Salman Alfarisi Firdaus** | 251511030 | Anggota | Paket Praktikum, Portal Peminjaman 4 Tahap, Verifikasi & Serah Unit, Peminjaman Aktif/Terlambat, Pengembalian, Riwayat Peminjaman |

---

## Peran Pengguna & Fitur Utama

Aplikasi menerapkan kontrol akses berbasis peran (*Role-Based Access Control*) untuk **5 peran**:

### 1. Admin / Petugas Gudang
- **Dashboard Admin**: ringkasan total inventaris, stok menipis/habis, unit bermasalah, dan log aktivitas terbaru.
- **Manajemen Pengguna**: tambah, ubah, aktif/nonaktifkan, dan hapus akun untuk seluruh peran (Admin, PLP/Teknisi, Kalab, Kajur, dan Terminal Peminjam).
- **Manajemen Lokasi Penyimpanan**: kelola hierarki **Area → Lemari/Loker → Rak** dengan proteksi hapus bila masih berisi alat/bahan.
- **Katalog Alat & Inventaris**: kelola Master Jenis Alat (beserta foto katalog), Unit Alat fisik (`INVxxxx`) beserta riwayat kejadiannya, dan Barang/Bahan Habis Pakai (`BHN`/`BHP`) beserta stok masuk/keluar otomatis dan sorotan visual stok menipis/habis.
- **Tindak Lanjut & Penyelesaian Kerusakan**: memeriksa laporan kerusakan dari PLP, mengunggah foto pemeriksaan, mengajukan usulan perbaikan/penghapusan ke Kalab, serta menyelesaikan perbaikan (`Diperbaiki`) atau penghapusan (`Dihapuskan`) setelah disetujui Kalab.
- **Laporan Inventaris Berkala**: menyusun laporan 4 varian berbasis *snapshot* (Seluruh data inventaris lab; Inventaris & kondisi alat; Stok bahan habis pakai; Alat rusak, perbaikan, & peminjaman), merevisi & mengajukan ulang laporan `Perlu Revisi` dengan nomor dokumen tetap, melacak status, serta mengunduh **PDF** dan **Excel**.
- **Log Aktivitas**: memantau dan memfilter jejak audit seluruh perubahan data penting dalam sistem.

### 2. PLP / Teknisi
- **Dashboard PLP**: antrean persetujuan peminjaman, peminjaman aktif/terlambat, jadwal perawatan jatuh tempo, dan laporan kerusakan.
- **Daftar Alat & Barang (Read-Only)**: melihat lokasi lengkap, kondisi, stok, serta mencatat riwayat kejadian unit alat.
- **Perawatan Alat**: membuat, mengubah, menghapus jadwal perawatan rutin (`Terjadwal` / `Jatuh tempo`), serta mencatat hasil perawatan (checklist, komponen diganti, foto bukti, dan pembaruan jadwal berikutnya otomatis).
- **Laporan Kerusakan**: melaporkan kerusakan alat/bahan lengkap dengan foto bukti (dengan validasi pencegah laporan ganda aktif/dihapuskan) dan memantau status tindak lanjutnya.
- **Paket Praktikum**: mengelola master paket praktikum beserta rincian alat dan bahan penyusunnya.
- **Layanan Peminjaman & Pengembalian**: memverifikasi pengajuan peminjaman, menyesuaikan rincian item/unit, menyetujui & menyerahkan unit fisik beserta foto serah atau menolak dengan alasan, memantau peminjaman aktif/terlambat, memproses pemeriksaan pengembalian (jika rusak otomatis membuat laporan kerusakan), dan menelusuri riwayat peminjaman.

### 3. Kalab (Kepala Laboratorium)
- **Dashboard Kalab**: antrean laporan inventaris dan laporan kerusakan yang menunggu keputusan.
- **Daftar Alat & Barang (Read-Only)**: memantau kondisi dan lokasi inventaris laboratorium.
- **Tinjau Laporan Inventaris**: meninjau item per item secara interaktif (Setujui / Perlu Cek / Setujui Semua), memberikan keputusan akhir (**Disetujui Kalab** atau **Perlu Revisi** dengan catatan wajib), serta mengunduh laporan **PDF** dan **Excel**.
- **Tinjau Laporan Kerusakan**: memeriksa detail, foto bukti PLP & pemeriksaan Admin, lalu menyetujui atau meminta revisi usulan perbaikan/penghapusan.
- **Riwayat Persetujuan**: mencatat permanen seluruh keputusan Kalab.

### 4. Kajur (Ketua Jurusan)
- **Dashboard Kajur**: ringkasan inventaris, jumlah laporan inventaris resmi yang disetujui Kalab, serta usulan perbaikan/penghapusan yang disetujui Kalab.
- **Daftar Alat & Barang (Read-Only)**: memantau kondisi alat dan stok barang laboratorium.
- **Laporan Inventaris Disetujui Kalab (Read-Only)**: melihat daftar, detail 4 varian, tracking persetujuan, serta mengunduh dokumen **PDF** dan **Excel** khusus laporan yang berstatus `Disetujui Kalab`.
- **Perbaikan & Penghapusan Disetujui Kalab (Read-Only)**: memantau daftar, detail, lampiran foto, dan riwayat keputusan Kalab atas laporan kerusakan/usulan perbaikan dan penghapusan yang telah disetujui Kalab.

### 5. Peminjam (Akun Terminal Laboratorium)
- **Portal Peminjaman 4 Tahap**: (1) Identitas dengan auto-isi NIM/NIP, (2) Katalog paket praktikum, unit alat spesifik, dan bahan habis pakai, (3) Jadwal & jenis peminjaman (Praktikum di Lab, Dibawa Keluar Lab, Antar-Laboratorium), serta (4) Periksa Pengajuan sebelum dikirim ke antrean PLP.

---

## Alur Proses Utama

1. **Peminjaman & Pengembalian**: `Diajukan` → verifikasi & serah unit PLP (`Aktif` / `Terlambat`, atau `Ditolak`) → pemeriksaan pengembalian (`Selesai`; jika unit/bahan rusak otomatis memicu laporan kerusakan).
2. **Kerusakan, Perbaikan, & Penghapusan**: `Dilaporkan` (PLP) → pemeriksaan & usulan Admin (`Ditinjau Kalab`) → keputusan Kalab (`Perlu Revisi` atau `Disetujui Kalab`) → penyelesaian Admin (`Diperbaiki` / `Dihapuskan`) → dipantau *read-only* oleh Kajur.
3. **Laporan Inventaris Berkala**: Admin membuat laporan berbasis *snapshot* (`Ditinjau Kalab`) → tinjauan item & keputusan Kalab (`Perlu Revisi` atau `Disetujui Kalab`) → arsip & unduh **PDF / Excel** oleh Admin, Kalab, dan Kajur.

---

## Tech Stack

- **Backend**: PHP 8.3+, Laravel 13
- **Frontend**: Blade Templates, Vanilla CSS (`public/css/inventaris.css`), Vanilla JavaScript, Vite
- **Database**: MySQL (operasional) & SQLite *in-memory* (pengujian otomatis)
- **Testing**: PHPUnit 12

---

## Prasyarat Sistem

- **PHP** >= 8.3 (dengan ekstensi `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `xml`, `zip`)
- **Composer** >= 2.x
- **Node.js** >= 18.x & **NPM**
- **MySQL** >= 8.0 / MariaDB
- *(Disarankan)* Atur `upload_max_filesize = 5M` dan `post_max_size = 8M` pada `php.ini` untuk mendukung unggahan foto bukti hingga 5 MB.

---

## Cara Instalasi & Menjalankan Lokal

1. **Clone repository**
   ```bash
   git clone https://github.com/renafiantina22/PROYEK-3-APLIKASI-INVENTARIS-LAB-PERMESINAN.git
   cd PROYEK-3-APLIKASI-INVENTARIS-LAB-PERMESINAN
   ```

2. **Instal dependensi PHP dan JavaScript**
   ```bash
   composer install
   npm install
   npm run build
   ```

3. **Salin konfigurasi environment**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database pada file `.env`**
   Sesuaikan pengaturan koneksi MySQL Anda (buat database terlebih dahulu, misal `inventaris_lab`):
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inventaris_lab
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Buat symlink storage & jalankan migrasi beserta seeder data awal**
   ```bash
   php artisan storage:link
   php artisan migrate --seed
   ```

6. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   Buka aplikasi melalui browser di `http://127.0.0.1:8000`.

---

## Akun Demo (Seeder Awal)

Setelah menjalankan `php artisan migrate --seed`, akun bawaan berikut tersedia untuk pengujian setiap peran:

| Peran | Nama | Username | Password |
| --- | --- | --- | --- |
| **Admin** | Sari Wulandari, S.T. | `admin` | `123456` |
| **PLP / Teknisi** | Budi Santoso, A.Md. | `plp` | `123456` |
| **PLP / Teknisi** | Agus Prasetyo, A.Md. | `plp2` | `123456` |
| **Kalab** | Dr. Teguh Karya, M.T. | `kalab` | `123456` |
| **Kajur** | Dr. Ir. Hendra Wijaya, M.T. | `kajur` | `123456` |
| **Peminjam (Terminal)** | Komputer 1 s.d. 4 | `komputer1` – `komputer4` | `123456` |

---

## Menjalankan Pengujian Otomatis

Pengujian fitur (*Feature Tests*) berjalan menggunakan **PHPUnit 12** dengan database SQLite *in-memory* sehingga tidak memengaruhi database lokal Anda:

```bash
php artisan test
```
