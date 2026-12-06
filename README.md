# Dagangin

Aplikasi web pencatatan operasional usaha dan UMKM berbasis **PHP Native (PDO)** dan **MySQL/MariaDB** untuk membantu pelaku usaha kecil mencatat pembelian bahan/perlengkapan, barang titipan (konsinyasi), arus kas keuangan, hingga mencetak laporan PDF secara terstruktur.

## Permasalahan & Nilai Manfaat

Pelaku UMKM sering mencatat belanja bahan, titip jualan di warung/mitra, dan uang masuk-keluar secara terpisah atau manual di buku catatan, sehingga saldo kas dan riwayat stok sulit dipantau. **Dagangin** menyatukan seluruh alur tersebut dalam satu aplikasi ringan:

- **Otomatisasi Arus Kas:** Pencatatan pembelian bahan/perlengkapan (`bahan.php`) otomatis tercatat sebagai kas keluar, sedangkan barang titipan yang ditandai **Diambil** (`titip.php`) otomatis tercatat sebagai kas masuk di `transaksi`.
- **Terpusat & Multi-Pengguna:** Setiap akun memiliki data produk, pembelian, penitipan, transaksi, serta identitas brand/logo toko masing-masing (`id_user`).
- **Siap Cetak Tanpa Dependensi Berat:** Ekspor laporan periode ke PDF ukuran A4 dijalankan langsung oleh generator bawaan `LaporanPdf` (`modules/laporan_pdf.php`) tanpa memerlukan Composer atau pustaka pihak ketiga.

---

## Fitur Utama & Alur Pengguna (*Use Case*)

### 1. Autentikasi, Pendaftaran & Reset Password
- **Masuk (`login.php`):** Login menggunakan **Nama**, **Email**, atau **No. Handphone**; dilengkapi ikon mata tampil/sembunyi password, pembatasan percobaan gagal (maks. 5 kali per 5 menit), dan migrasi hash kata sandi otomatis.
- **Daftar Akun (`register.php`):** Registrasi pengguna baru (`nama`, `email`, `no_hp`, `password`) dengan normalisasi format nomor HP (`+62`/`62` → `0`), validasi keunikan data, dan toggle tampil/sembunyi password.
- **Lupa / Reset Password (`reset_password.php`, `modules/reset_password_handler.php`):** Diakses melalui tautan **"Klik ini"** pada `login.php`; memverifikasi identitas akun (`nama`/`email`/`no_hp`), mencocokkan password baru & konfirmasi password (sisi klien & server), membatasi percobaan gagal (maks. 5 kali/5 menit), serta memperbarui hash `password_hash(..., PASSWORD_DEFAULT)`.
- **Keluar (`logout.php`):** Menghapus seluruh sesi dan cookie sesi secara aman lalu mengarahkan ke `login.php?logout=1`.

### 2. Dashboard Ringkasan (`dashboard.php`)
- Menampilkan 4 ringkasan utama langsung dari database: **Total Produk**, **Total Pembelian**, **Penitipan Aktif** (status `dititip`), dan **Saldo Kas** (`masuk - keluar`).
- Menampilkan 5 transaksi terbaru dari tabel `transaksi`.

### 3. Bahan & Perlengkapan (`bahan.php`, `modules/bahan_handler.php`, `modules/bahan_query.php`)
- Mengelola daftar **Produk** (`Kelola Produk`) dan catatan **Pembelian** (`bahan` / `perlengkapan`) dengan kalkulasi dua arah antara jumlah, harga satuan, dan harga total.
- Mendukung penulisan harga `15000`, `15.000`, maupun desimal (`15.000,50`) melalui `parse_harga_input()` dan `parseNum()`.
- Dilengkapi filter jenis, pencarian kata kunci, filter tanggal, pagination, serta pop-up konfirmasi **Iya / Tidak** sebelum menghapus data.

### 4. Titip Jualan / Konsinyasi (`titip.php`, `modules/titip_*`, `includes/partials/titip_form.php`)
- Mencatat penitipan produk ke lokasi mitra lengkap dengan tautan Google Maps (`http`/`https`), jumlah, harga satuan, dan status (`dititip` / `diambil`).
- Mengubah status menjadi **Diambil** (baik lewat tombol cepat maupun edit modal) secara otomatis menyinkronkan catatan kas masuk di tabel `transaksi` melalui `titip_sync_transaksi()`.

### 5. Keuangan (`keuangan.php`, `modules/keuangan_handler.php`, `modules/keuangan_query.php`, `includes/partials/keuangan_form.php`)
- Menampilkan ringkasan total pemasukan, total pengeluaran, saldo kas, serta transaksi `otomatis` (dari `pembelian` & `penitipan`) dan `manual`.
- Menyediakan CRUD transaksi kas manual (`masuk` / `keluar`) dengan kategori (`operasional`, `penjualan`, `modal`, `lain-lain`), pratinjau nominal, dan filter jenis/sumber/tanggal.

### 6. Laporan Jualan & Ekspor PDF (`laporan.php`, `modules/laporan_*`)
- Memfilter laporan berdasarkan jenis laporan, produk, dan rentang tanggal (`laporan_query.php`), menampilkan ringkasan di layar (**Cari**), serta mencetak/mengunduh PDF A4 (**Cetak**) lengkap dengan header nama & logo toko (`laporan_dokumen.php`, `laporan_pdf.php`).
- Menyimpan riwayat unduhan PDF (maksimal 5 riwayat per pengguna) dalam berkas JSON di `uploads/laporan/` (`laporan_handler.php`).

### 7. Profil & Brand Toko (`profile.php`, `modules/profile_handler.php`)
- Memperbarui nama pemilik, email, no. handphone, password baru (opsional, dengan toggle ikon mata), nama toko, lokasi toko, serta mengunggah/menghapus logo brand (`uploads/logos/`).

---

## Arsitektur & Struktur Direktori

- **Backend:** PHP Native (PDO, `strict_types=1`), arsitektur modular halaman + handler + query/service.
- **Database:** MySQL / MariaDB (`InnoDB`, `utf8mb4_unicode_ci`).
- **Frontend:** HTML5, Custom CSS3 modular (7 berkas CSS), Vanilla JavaScript (`assets/js/app.js`) termasuk custom pop-up konfirmasi **Iya / Tidak**.

```text
dagangin/
├── config/
│   └── database.php                   # Koneksi PDO singleton db() & kredensial database
├── database/
│   └── db_dagangin.sql                # Skema 5 tabel InnoDB + data awal user
├── includes/
│   ├── partials/
│   │   ├── keuangan_form.php          # Modal form tambah/edit transaksi manual
│   │   └── titip_form.php             # Modal form tambah/edit titip jualan
│   ├── foot.php                       # Penutup HTML
│   ├── functions.php                  # Helper global (CSRF, flash, auth, rupiah, parse_harga_input)
│   ├── head.php                       # Elemen <head> & pemuatan CSS dinamis
│   ├── sidebar.php                    # Navigasi sidebar aplikasi
│   └── topbar.php                     # Bilah atas (judul halaman & identitas toko)
├── modules/
│   ├── bahan_handler.php              # Handler POST CRUD pembelian & produk
│   ├── bahan_query.php                # Query daftar produk, statistik, edit, dan pagination bahan
│   ├── keuangan_handler.php           # Handler POST CRUD transaksi manual & edit loader
│   ├── keuangan_query.php             # Query ringkasan kas & daftar transaksi terpaginasi
│   ├── laporan_dokumen.php            # Penyusun tata letak tabel & header dokumen PDF
│   ├── laporan_handler.php            # Handler filter, unduhan PDF, dan riwayat JSON
│   ├── laporan_pdf.php                # Kelas LaporanPdf (generator PDF A4 bawaan)
│   ├── laporan_query.php              # Query filter & agregasi data laporan
│   ├── profile_handler.php            # Handler pembaruan profil, password, & logo toko
│   ├── reset_password_handler.php     # Handler validasi & pembaruan kata sandi akun
│   ├── titip_handler.php              # Handler POST simpan/ubah titip jualan
│   ├── titip_query.php                # Query statistik & daftar penitipan
│   └── titip_service.php              # Helper titip jualan, hapus/tandai diambil, & sinkronisasi kas
├── assets/
│   ├── css/                           # 7 berkas CSS modular (<= 400 baris per berkas)
│   │   ├── style.css                  # Gaya halaman autentikasi (login, register, reset password)
│   │   ├── app-core.css               # Kerangka aplikasi, sidebar, topbar, tabel, & pop-up konfirmasi
│   │   ├── dashboard-profile.css      # Gaya halaman dashboard & profile
│   │   ├── bahan.css                  # Gaya halaman bahan & perlengkapan
│   │   ├── titip.css                  # Gaya halaman titip jualan
│   │   ├── keuangan.css               # Gaya halaman keuangan
│   │   └── laporan.css                # Gaya halaman laporan jualan
│   ├── img/icons/                     # 14 ikon PNG antarmuka
│   └── js/app.js                      # Interaksi UI (toggle password, modal, kalkulasi, pop-up Iya/Tidak)
├── img/
│   └── logo-dagangin.png              # Logo aplikasi Dagangin
├── uploads/
│   ├── laporan/.htaccess              # Proteksi direktori (`Require all denied`)
│   └── logos/                         # Penyimpanan logo brand hasil unggahan pengguna
├── index.php                          # Redirect awal (dashboard / login)
├── login.php                          # Halaman masuk
├── register.php                       # Halaman pendaftaran akun
├── reset_password.php                 # Halaman reset password
├── logout.php                         # Proses keluar sesi
├── dashboard.php                      # Halaman ringkasan utama
├── bahan.php                          # Halaman pembelian bahan & produk
├── titip.php                          # Halaman titip jualan
├── keuangan.php                       # Halaman keuangan
├── laporan.php                        # Halaman laporan & ekspor PDF
└── profile.php                        # Halaman profil & brand toko
```

---

## Struktur Tabel & Relasi Database (`db_dagangin`)

Skema basis data pada `database/db_dagangin.sql` terdiri dari 5 tabel utama (`InnoDB`, `utf8mb4_unicode_ci`) tanpa metadata `COMMENT` pada tabel maupun kolom:

| Tabel | Fungsi Utama | Kunci (`PK` / `UNIQUE`) | Relasi (`FOREIGN KEY`) |
| :--- | :--- | :--- | :--- |
| **`user`** | Menyimpan data akun pengguna & profil brand (`id_user`, `nama`, `nama_toko`, `logo_toko`, `lokasi_toko`, `email`, `no_hp`, `kata_sandi`) | **PK:** `id_user`<br>**UNIQUE:** `nama`, `email`, `no_hp` | — |
| **`produk`** | Menyimpan daftar produk jualan milik tiap pengguna (`id_produk`, `id_user`, `nama_produk`) | **PK:** `id_produk`<br>**UNIQUE:** `(id_user, nama_produk)` | `id_user` → `user(id_user)` |
| **`pembelian`** | Mencatat pembelian bahan/perlengkapan (`id_pembelian`, `id_user`, `id_produk`, `tanggal`, `nama_barang`, `jenis`, `jumlah`, `satuan`, `harga_satuan`, `harga_total`) | **PK:** `id_pembelian` | `id_user` → `user(id_user)`<br>`id_produk` → `produk(id_produk)` |
| **`penitipan`** | Mencatat barang titipan/konsinyasi (`id_penitipan`, `id_user`, `id_produk`, `nama_produk`, `nama_lokasi`, `tautan_maps`, `tanggal`, `jumlah`, `satuan`, `status`, `harga_satuan`, `harga_total`, `tanggal_diambil`) | **PK:** `id_penitipan` | `id_user` → `user(id_user)`<br>`id_produk` → `produk(id_produk)` |
| **`transaksi`** | Mencatat arus kas `masuk`/`keluar` (`id_transaksi`, `id_user`, `tanggal`, `jenis`, `kategori`, `keterangan`, `nominal`, `sumber`, `id_pembelian`, `id_penitipan`) | **PK:** `id_transaksi`<br>**UNIQUE:** `id_pembelian`, `id_penitipan` | `id_user` → `user(id_user)`<br>`id_pembelian` → `pembelian(id_pembelian)`<br>`id_penitipan` → `penitipan(id_penitipan)` |

Seluruh *foreign key* menggunakan aturan `ON DELETE CASCADE ON UPDATE CASCADE` untuk menjaga integritas referensial saat data induk diubah atau dihapus.

---
## Akun Demo / Pengujian

Untuk memudahkan pengujian alur aplikasi maupun pemeriksaan tugas tanpa perlu membuat akun baru terlebih dahulu, gunakan akun contoh yang tersedia pada `database/db_dagangin.sql` (sesuaikan kredensial di bawah ini dengan data aktual di berkas SQL Anda):

| Komponen | Nilai / Keterangan | Catatan |
| :--- | :--- | :--- |
| **Identitas Login (Nama / Email / No. HP)** | `<isi_nama_atau_email_atau_no_hp_akun_demo>` | Samakan dengan data *dummy* di tabel `user` pada `database/db_dagangin.sql` |
| **Password** | `<isi_password_akun_demo>` | Samakan dengan kata sandi akun *dummy* yang diuji |
| **Tujuan Penggunaan** | Uji coba fitur & pemeriksaan tugas proyek akhir | Memudahkan pengujian tanpa mendaftar akun baru |
| **Catatan Keamanan** | Khusus lingkungan lokal / akademik | Ganti atau hapus akun contoh sebelum digunakan di produksi |
---
## Panduan Instalasi & Menjalankan di Localhost

1. **Prasyarat Lingkungan:**
   - **Laragon** (atau XAMPP) dengan **Apache/Nginx**, **PHP 8.x**, dan **MySQL / MariaDB**.
2. **Salin Proyek:**
   - Simpan folder proyek ke direktori web server: `C:\laragon\www\dagangin` (untuk XAMPP: `C:\xampp\htdocs\dagangin`).
3. **Buat Database & Impor Skema:**
   - Jalankan Apache dan MySQL/MariaDB.
   - Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database bernama `db_dagangin`.
   - Pilih database `db_dagangin` → tab **Import** → pilih `database/db_dagangin.sql` → klik **Import / Go**.
4. **Konfigurasi Koneksi (`config/database.php`):**
   - Pengaturan bawaan:
     ```php
     const DB_HOST = '127.0.0.1';
     const DB_PORT = 3306;
     const DB_NAME = 'db_dagangin';
     const DB_USER = 'root';
     const DB_PASS = '';
     ```
   - Sesuaikan konstanta tersebut bila host, port, username, atau password MySQL lokal Anda berbeda.
5. **Akses Aplikasi:**
   - Buka browser ke `http://localhost/dagangin`, lalu daftar akun baru lewat **Daftar Disini** (`register.php`) atau masuk lewat `login.php`.

---

## Catatan Pengujian & Penggunaan

- **Keamanan Aplikasi:** Seluruh form `POST` dilindungi token CSRF (`csrf_verify()`), seluruh query memakai PDO *prepared statements*, output HTML di-escape dengan `e()`, dan password disimpan menggunakan `password_hash(..., PASSWORD_DEFAULT)`.
- **Proteksi Berkas Unggahan:** Direktori `uploads/laporan/` dilindungi `.htaccess` (`Require all denied`) sehingga berkas PDF/riwayat hanya bisa diunduh lewat pengguna terautentikasi di `laporan.php`.
- **Format Input & Konfirmasi:** Input harga/nominal menerima format `15000` maupun `15.000`, dan seluruh aksi hapus maupun tandai diambil menggunakan custom pop-up konfirmasi **Iya / Tidak**.
- **Pengujian Lokal:** Pastikan menguji alur Register → Reset Password → Login → CRUD Bahan, Titip Jualan, Keuangan → Cetak Laporan PDF → Edit Profile di browser sebelum melakukan publikasi repositori.
