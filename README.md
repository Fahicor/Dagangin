# Dagangin

Aplikasi web pencatatan operasional usaha dan UMKM berbasis web untuk mengelola pembelian bahan/perlengkapan, barang titipan (konsinyasi), arus kas keuangan, hingga pelaporan dokumen PDF secara terpadu.

## Tumpukan Teknologi

- **Frontend:** HTML5, Custom CSS3 (7 berkas CSS modular), Vanilla JavaScript
- **Backend:** PHP Native (PDO, strict types)
- **Basis Data:** MySQL / MariaDB
- **Lingkungan Lokal:** Laragon (Apache/Nginx + PHP + MySQL/MariaDB)
- **Ekspor PDF:** Generator PDF A4 bawaan (`LaporanPdf` pada `modules/laporan_pdf.php`) tanpa pustaka eksternal/Composer

---

## Fitur Utama per Halaman & Modul

### 1. Autentikasi (`login.php`, `register.php`, `logout.php`, `index.php`)
- **`index.php`**: Mengarahkan pengguna ke `dashboard.php` bila sudah login, atau ke `login.php` bila belum terautentikasi.
- **`login.php`**: Masuk menggunakan nama, email, atau nomor handphone; dilengkapi pembatasan percobaan gagal (maksimal 5 kali dalam 5 menit) serta dukungan migrasi hash kata sandi otomatis.
- **`register.php`**: Pendaftaran akun baru (`nama`, `email`, `no_hp`, `password`) dengan normalisasi format nomor HP (`+62`/`62` menjadi `0`) dan validasi input.
- **`logout.php`**: Menghapus seluruh data sesi dan cookie sesi secara aman, lalu mengarahkan kembali ke `login.php?logout=1`.

### 2. Dashboard (`dashboard.php`)
- Menampilkan ringkasan statistik langsung dari basis data: **Total Produk**, **Total Pembelian**, **Penitipan Aktif** (status `dititip`), dan **Saldo Kas** (`masuk - keluar`).
- Menampilkan daftar 5 transaksi terbaru dari tabel `transaksi`.

### 3. Pembelian Bahan & Produk (`bahan.php`)
- Mengelola daftar produk (`produk`) dan pencatatan pembelian (`pembelian`) dengan kategori `bahan` atau `perlengkapan`.
- Mendukung filter berdasarkan jenis, kata kunci pencarian (`q`), dan tanggal, dilengkapi pagination serta sinkronisasi ke pencatatan transaksi keuangan.

### 4. Titip Jualan / Konsinyasi (`titip.php`, `modules/titip_*`, `includes/partials/titip_form.php`)
- **`modules/titip_handler.php` & `includes/partials/titip_form.php`**: Menambah, mengubah, menandai status `diambil`, dan menghapus data penitipan barang beserta lokasi dan tautan Google Maps.
- **`modules/titip_query.php`**: Menghitung statistik penitipan (`total_item`, `total_dititip`, `total_diambil`, `nilai_dititip`, `nilai_diambil`, `bulan_ini`) serta daftar penitipan terfilter.
- **`modules/titip_service.php`**: Helper format angka, validasi URL Google Maps (`http`/`https`), pembangun URL filter, dan `titip_sync_transaksi()` untuk menyinkronkan penitipan berstatus `diambil` ke tabel `transaksi`.

### 5. Keuangan (`keuangan.php`, `modules/keuangan_handler.php`, `includes/partials/keuangan_form.php`)
- Mencatat transaksi kas `masuk` dan `keluar` secara manual maupun menampilkan transaksi `otomatis` yang berasal dari modul pembelian dan penitipan.
- Dilengkapi filter jenis/sumber, ringkasan kas, label kategori (`keuangan_kategori_label()`), dan modal form tambah/ubah transaksi manual.

### 6. Laporan Jualan & Ekspor PDF (`laporan.php`, `modules/laporan_*`)
- **`modules/laporan_query.php`**: Memvalidasi filter periode/produk/jenis laporan dan mengambil data dari `pembelian`, `penitipan`, atau `transaksi`.
- **`modules/laporan_pdf.php` (`LaporanPdf`)**: Menyusun dokumen PDF ukuran A4 multi-halaman (teks Helvetica, garis, tabel, dan logo toko).
- **`modules/laporan_dokumen.php`**: Mengatur tata letak kolom, sel data, dan header toko/logo untuk laporan PDF.
- **`modules/laporan_handler.php`**: Mengelola unduhan PDF dan menyimpan riwayat unduhan (maksimal 5 riwayat terbaru dalam berkas JSON per pengguna di `uploads/laporan/`).

### 7. Profil & Pengaturan Toko (`profile.php`, `modules/profile_handler.php`)
- Memperbarui data akun (`nama`, `email`, `no_hp`, `kata_sandi`) serta identitas toko (`nama_toko`, `lokasi_toko`).
- Mendukung unggah dan hapus berkas logo toko (`logo_toko`) ke direktori `uploads/logos/`.

---

## Struktur Direktori Proyek

```text
dagangin/
├── config/
│   └── database.php              # Konfigurasi koneksi PDO MySQL/MariaDB (DB_NAME = 'db_dagangin')
├── database/
│   └── db_dagangin.sql           # Skema basis data (5 tabel + data awal user)
├── includes/
│   ├── partials/
│   │   ├── keuangan_form.php     # Modal form transaksi keuangan manual
│   │   └── titip_form.php        # Modal form data titip jualan
│   ├── foot.php                  # Penutup dokumen HTML & pemuatan app.js
│   ├── functions.php             # Helper global (CSRF, flash, auth, format rupiah/tanggal, PDO)
│   ├── head.php                  # Bagian <head> HTML & pemuatan CSS halaman
│   ├── sidebar.php               # Navigasi sidebar aplikasi
│   └── topbar.php                # Bilah atas (judul halaman, info toko/user)
├── modules/
│   ├── keuangan_handler.php      # Logika CRUD, filter, dan ringkasan halaman keuangan
│   ├── laporan_dokumen.php       # Penyusun isi & format tabel dokumen PDF
│   ├── laporan_handler.php       # Handler filter, unduhan PDF, dan riwayat laporan JSON
│   ├── laporan_pdf.php           # Kelas LaporanPdf (generator PDF A4 murni)
│   ├── laporan_query.php         # Query data & filter laporan
│   ├── profile_handler.php       # Logika pembaruan profil, kata sandi, dan logo toko
│   ├── titip_handler.php         # Handler CRUD & ubah status titip jualan
│   ├── titip_query.php           # Query statistik dan daftar penitipan
│   └── titip_service.php         # Helper titip jualan & sinkronisasi transaksi
├── assets/
│   ├── css/                      # 7 berkas CSS modular
│   │   ├── style.css             # Gaya halaman autentikasi (login & register)
│   │   ├── app-core.css          # Layout utama, sidebar, topbar, tabel, modal, komponen umum
│   │   ├── dashboard-profile.css # Gaya halaman dashboard dan profile
│   │   ├── bahan.css             # Gaya halaman pembelian bahan & produk
│   │   ├── titip.css             # Gaya halaman titip jualan
│   │   ├── keuangan.css          # Gaya halaman keuangan
│   │   └── laporan.css           # Gaya halaman laporan jualan
│   ├── img/
│   │   └── icons/                # 14 ikon PNG antarmuka (dashboard, bahan, titip, keuangan, dll.)
│   └── js/
│       └── app.js                # Interaksi UI sisi klien (sidebar, overlay, modal, konfirmasi)
├── img/
│   └── logo-dagangin.png         # Logo utama aplikasi Dagangin
├── uploads/
│   ├── laporan/                  # Penyimpanan berkas PDF & riwayat JSON (dilindungi .htaccess)
│   └── logos/                    # Penyimpanan gambar logo toko hasil unggahan pengguna
├── index.php                     # Redirect awal (dashboard / login)
├── login.php                     # Halaman masuk
├── register.php                  # Halaman pendaftaran akun
├── logout.php                    # Proses keluar sesi
├── dashboard.php                 # Halaman dashboard ringkasan
├── bahan.php                     # Halaman pembelian bahan & produk
├── titip.php                     # Halaman titip jualan
├── keuangan.php                  # Halaman keuangan
├── laporan.php                   # Halaman laporan jualan
└── profile.php                   # Halaman profil & brand toko
```

---

## Panduan Instalasi & Menjalankan di Lokal (Laragon)

1. **Prasyarat Lingkungan**
   - Pastikan **Laragon** sudah terpasang beserta layanan **Apache/Nginx**, **PHP** (disarankan PHP 8.x; mendukung `declare(strict_types=1)` dan `str_starts_with`), dan **MySQL / MariaDB**, serta browser modern.

2. **Menyalin Proyek**
   - Letakkan folder proyek ini di direktori web Laragon:
     ```text
     C:\laragon\www\dagangin
     ```

3. **Membuat Database & Mengimpor Skema**
   - Jalankan **Start All** pada Laragon.
   - Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database baru bernama `db_dagangin` (collation `utf8mb4_unicode_ci`).
   - Pilih database `db_dagangin`, buka tab **Import**, lalu pilih berkas `database/db_dagangin.sql` dan klik **Import / Go**.

4. **Menyesuaikan Konfigurasi Koneksi (Bila Diperlukan)**
   - Periksa berkas `config/database.php`. Pengaturan bawaan menggunakan:
     - `DB_HOST`: `'127.0.0.1'`
     - `DB_PORT`: `3306`
     - `DB_NAME`: `'db_dagangin'`
     - `DB_USER`: `'root'`
     - `DB_PASS`: `''`
   - Ubah konstanta tersebut hanya jika konfigurasi MySQL/MariaDB lokal Anda berbeda.

5. **Mengakses Aplikasi**
   - Buka browser dan akses:
     ```text
     http://localhost/dagangin
     ```
   - Anda dapat mendaftarkan akun baru melalui halaman **Register** (`register.php`) atau masuk menggunakan akun yang sudah tersedia di basis data.

---

## Informasi Basis Data & Pembersihan Skema

Skema basis data pada `database/db_dagangin.sql` menggunakan 5 tabel utama dengan mesin `InnoDB` (`utf8mb4_unicode_ci`) dan relasi `FOREIGN KEY ... ON DELETE CASCADE ON UPDATE CASCADE`:

- **`user`**: Menyimpan data akun pengguna dan informasi toko (`id_user`, `nama`, `nama_toko`, `logo_toko`, `lokasi_toko`, `email`, `no_hp`, `kata_sandi`).
- **`produk`**: Menyimpan daftar produk milik pengguna (`id_produk`, `id_user`, `nama_produk`).
- **`pembelian`**: Mencatat pembelian bahan atau perlengkapan (`id_pembelian`, `id_user`, `id_produk`, `tanggal`, `nama_barang`, `jenis`, `jumlah`, `satuan`, `harga_satuan`, `harga_total`).
- **`penitipan`**: Mencatat barang titipan/konsinyasi (`id_penitipan`, `id_user`, `id_produk`, `nama_produk`, `nama_lokasi`, `tautan_maps`, `tanggal`, `jumlah`, `satuan`, `status`, `harga_satuan`, `harga_total`, `tanggal_diambil`).
- **`transaksi`**: Mencatat arus kas `masuk`/`keluar` baik `manual` maupun `otomatis` yang terhubung ke `id_pembelian` atau `id_penitipan`.

**Catatan Pembersihan Skema:** Seluruh definisi `CREATE TABLE` dan kolom pada `database/db_dagangin.sql` sudah dibersihkan dari klausa `COMMENT '...'` berlebih agar tampilan struktur tabel di phpMyAdmin tetap bersih tanpa mengubah nama kolom, tipe data, constraint, maupun relasi.

---

## Catatan Keamanan & Penggunaan

- **Proteksi Aplikasi:** Form POST dilindungi token CSRF (`csrf_verify()`), seluruh query menggunakan PDO prepared statements, dan output HTML di-escape dengan fungsi `e()`.
- **Akses Folder Unggahan:** Direktori `uploads/laporan/` memiliki berkas `.htaccess` berisi `Require all denied` untuk mencegah akses langsung melalui browser terhadap berkas PDF/riwayat JSON pengguna; unduhan hanya dilayani melalui `laporan.php`.
- **Publikasi ke Repositori Publik:**
  - Jangan menyertakan kredensial produksi pada `config/database.php` saat mengunggah ke repositori publik.
  - Periksa isi `uploads/laporan/` dan `uploads/logos/` agar berkas uji coba lokal atau data pribadi tidak ikut terunggah ke GitHub.

---

## Informasi Penyusun / Akademik

- **Nama Proyek:** Dagangin
- **Penyusun / Tim:** `[Isi Nama Lengkap / NIM / Anggota Tim]`
- **Mata Kuliah / Program Studi:** `[Isi Nama Mata Kuliah / Program Studi / Institusi]`
- **Tahun:** `2026`
