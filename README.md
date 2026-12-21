# SIAP Kas — UMKM Sepatu Prohana

Sistem Informasi Akuntansi Penerimaan & Pengeluaran Kas untuk UMKM Sepatu Prohana.
Dibangun dengan **PHP Native**, **MySQL/MariaDB**, **Bootstrap 5**, **Chart.js**, dan **Dompdf**,
siap dijalankan melalui **XAMPP**.

---

## Fitur

- **Login administrator** dengan session, CSRF token, dan pembatasan percobaan login.
- **Dashboard** berisi total penerimaan, total pengeluaran, saldo kas otomatis, grafik arus kas
  bulanan (bisa difilter per tahun), komposisi kas, dan transaksi terbaru.
- **Transaksi**
  - Nomor transaksi otomatis: `KM-YYYYMMDD-0001` (penerimaan) dan `KK-YYYYMMDD-0001` (pengeluaran).
  - Tambah, edit, hapus, cari, filter jenis/tanggal, dan halaman detail.
  - Nominal berformat Rupiah otomatis.
  - Unggah nota JPG/PNG/WEBP/PDF (maks. 5 MB), pratinjau, dan unduh melalui halaman terautentikasi.
  - Saldo dan grafik langsung berubah setelah transaksi ditambah, diubah, atau dihapus.
- **Laporan**
  - Laporan penerimaan, pengeluaran, atau gabungan.
  - Filter rentang tanggal, ringkasan total dan saldo, serta tautan nota.
  - **Ekspor PDF** dengan kop UMKM, logo, periode, total, tabel transaksi, dan kolom tanda tangan.
- **Profil Usaha**
  - Nama, deskripsi, alamat, telepon, email, Instagram, dan logo.
  - Galeri foto produk (unggah beberapa foto sekaligus, hapus foto).
  - Profil dan logo dipakai pada sidebar, halaman login, dan laporan PDF.
- **Antarmuka** responsif (desktop, tablet, ponsel), sidebar, modal konfirmasi hapus,
  modal pratinjau nota, dan notifikasi.

---

## Teknologi

| Komponen        | Keterangan                                      |
|-----------------|-------------------------------------------------|
| Bahasa          | PHP 8.1+ (native, PDO)                          |
| Database        | MySQL 5.7+ / MariaDB 10.4+ (`prohana_kas`)      |
| CSS Framework   | Bootstrap 5.3.3 (lokal)                         |
| Ikon            | Bootstrap Icons 1.11.3 (lokal)                  |
| Grafik          | Chart.js 4.4.7 (lokal)                          |
| PDF             | Dompdf 3.1 (via Composer, sudah tersedia)       |
| Font            | Plus Jakarta Sans (lokal)                       |
| Server          | Apache + PHP dari XAMPP                         |

Semua aset front-end disimpan lokal di folder `assets/`, sehingga aplikasi tetap tampil
dengan baik tanpa koneksi internet.

---

## Struktur Folder

```
prohana-kas/
├── assets/
│   ├── css/style.css              # Desain aplikasi
│   ├── fonts/                     # Plus Jakarta Sans
│   ├── img/                       # Logo, favicon, foto produk awal, hero login
│   ├── js/app.js                  # Interaksi UI, modal, format Rupiah
│   └── vendor/                    # Bootstrap, Bootstrap Icons, Chart.js
├── config/
│   ├── config.php                 # Konstanta, base URL, session, konfigurasi DB
│   ├── database.php               # Koneksi PDO
│   └── functions.php              # Helper auth, upload, query, format, validasi
├── includes/
│   ├── header.php                 # Layout sidebar/topbar
│   └── footer.php                 # Modal global + pemuatan script
├── storage/                       # Lock instalasi, log error
├── uploads/
│   ├── nota/                      # Berkas nota transaksi
│   └── profil/                    # Logo dan foto produk unggahan
├── vendor/                        # Dompdf (Composer)
├── index.php                      # Dashboard
├── login.php / logout.php
├── transaksi.php                  # Daftar transaksi + filter + pagination
├── transaksi_form.php             # Tambah/edit transaksi
├── transaksi_detail.php           # Detail transaksi
├── transaksi_hapus.php            # Proses hapus transaksi
├── nota.php                       # Penyaji nota terautentikasi
├── laporan.php                    # Laporan di layar
├── laporan_pdf.php                # Ekspor PDF Dompdf
├── profil.php / profil_edit.php   # Profil usaha dan galeri
├── foto_hapus.php                 # Hapus foto produk
├── chart_data.php                 # JSON data grafik dashboard
├── install.php                    # Wizard instalasi
├── database.sql                   # Struktur + data awal untuk impor manual
└── README.md
```

---

## Persyaratan

1. **XAMPP** dengan Apache dan MySQL/MariaDB aktif.
2. **PHP 8.1 atau lebih baru** dengan ekstensi:
   `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `zip`, `curl`, `openssl`.
   Ekstensi tersebut sudah aktif pada XAMPP versi terbaru.
3. Folder `vendor/` sudah disertakan. Jika folder tersebut hilang, jalankan
   `composer install` di folder project (butuh Composer dan internet).

---

## Instalasi Cepat (Disarankan)

1. Salin folder `prohana-kas` ke folder `htdocs` XAMPP, misalnya:
   `C:\xampp\htdocs\prohana-kas`.
2. Jalankan **Apache** dan **MySQL** dari XAMPP Control Panel.
3. Buka browser:
   `http://localhost/prohana-kas/install.php`
4. Isi nama administrator, username, dan password. Biarkan opsi
   **“Sertakan data contoh transaksi 2 tahun terakhir”** tercentang jika ingin
   dashboard dan grafik langsung terisi.
5. Klik **Jalankan Instalasi**, lalu masuk melalui halaman login.

Instalasi akan otomatis membuat:

- Database `prohana_kas`
- Tabel `users`, `transaksi`, `profil_usaha`, `foto_produk`
- Akun administrator
- Profil usaha, logo, dan empat foto produk awal
- Data contoh transaksi (opsional)

> Default kredensial dari wizard adalah yang Anda isi sendiri. Jika memakai
> `database.sql`, akun bawaannya adalah **admin / admin123**.

### Alternatif: Impor `database.sql`

Jika ingin membuat database secara manual melalui phpMyAdmin:

1. Buka `http://localhost/phpmyadmin`.
2. Pilih tab **Import**, pilih file `database.sql`, lalu **Go/Kirim**.
3. Buka `http://localhost/prohana-kas/login.php`.
4. Masuk dengan username `admin` dan password `admin123`.

File SQL tersebut sudah berisi struktur tabel, akun admin, profil usaha,
empat foto produk, dan beberapa transaksi contoh.

---

## Konfigurasi Database

Nilai default mengikuti XAMPP:

| Konstanta | Default    |
|-----------|------------|
| `DB_HOST` | `127.0.0.1`|
| `DB_PORT` | `3306`     |
| `DB_NAME` | `prohana_kas` |
| `DB_USER` | `root`     |
| `DB_PASS` | *(kosong)* |

Ubah langsung di `config/config.php`, atau gunakan environment variable
`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, dan `DB_PASS` (berguna untuk
pengujian dengan server database lain).

Untuk menampilkan pesan error teknis saat pengembangan, set
`SIAP_DEBUG=1`. Pada mode normal, error dicatat ke `storage/php-error.log`.

---

## Akun Administrator

- **Username:** `admin`
- **Password:** `admin123` *(hanya jika memakai `database.sql`)*

Segera gunakan password yang kuat saat instalasi baru. Password disimpan
sebagai hash **bcrypt** (`password_hash`), bukan teks biasa.

---

## Panduan Singkat

1. **Catat transaksi** — menu *Transaksi* → *Tambah Transaksi*.
   Pilih jenis, tanggal, keterangan, nominal, dan unggah nota bila ada.
2. **Pantau dashboard** — saldo, total kas, grafik bulanan, dan transaksi terbaru
   diperbarui otomatis.
3. **Buat laporan** — menu *Laporan*, pilih jenis dan rentang tanggal,
   lalu klik **Unduh PDF**.
4. **Perbarui profil** — menu *Profil Usaha* → *Edit Profil*.
   Ganti logo, kontak, deskripsi, dan kelola galeri foto produk.

---

## Keamanan

- Semua halaman selain login dan instalasi memerlukan session administrator.
- Form menggunakan CSRF token; input divalidasi di server.
- Nota tidak disajikan langsung dari folder publik, melainkan melalui
  `nota.php` yang memeriksa sesi login.
- Unggahan divalidasi berdasarkan ekstensi, MIME, ukuran, dan struktur gambar.
- Folder `config/`, `includes/`, `storage/`, dan `vendor/` diblokir dari akses web.
- Folder `uploads/` menolak eksekusi skrip (`.php`, `.phtml`, dan sejenisnya).
- File `database.sql`, `composer.*`, dan `README.md` tidak dapat diakses langsung.

> Proteksi `.htaccess` memerlukan Apache dengan `AllowOverride All` (default XAMPP).
> Jika memakai PHP built-in server, `.htaccess` tidak berlaku; gunakan hanya untuk
> pengembangan lokal.

**Setelah aplikasi dipakai:**

1. Ganti password administrator dari `admin123` menjadi password yang kuat.
2. Batasi akses folder aplikasi hanya untuk pengguna yang berwenang.
3. Lakukan pencadangan database dan folder `uploads/` secara berkala.
4. Hapus atau batasi akses `install.php` jika instalasi sudah selesai.

---

## Pencadangan & Pemulihan

**Database** — melalui phpMyAdmin pilih database `prohana_kas` → *Export* →
format SQL → *Go*. Simpan file `.sql` di tempat aman.

**Berkas unggahan** — salin folder `uploads/` (nota, logo, foto produk).

**Pemulihan** — impor file SQL melalui phpMyAdmin, lalu kembalikan folder
`uploads/` ke lokasi semula.

---

## Troubleshooting

| Masalah | Solusi |
|---------|--------|
| Halaman putih / error koneksi database | Pastikan MySQL XAMPP berjalan dan kredensial di `config/config.php` benar. |
| `could not find driver` | Aktifkan ekstensi `pdo_mysql` di `php.ini`, lalu restart Apache. |
| PDF gagal dibuat | Pastikan folder `vendor/` ada dan ekstensi `gd`, `mbstring`, `zip` aktif. Jika perlu, jalankan `composer install`. |
| Upload gagal | Pastikan folder `uploads/nota` dan `uploads/profil` dapat ditulis oleh Apache, dan ukuran file tidak melebihi batas. |
| Tampilan tanpa CSS/ikon | Pastikan folder `assets/vendor` lengkap dan aplikasi diakses melalui Apache, bukan membuka file `.php` langsung. |
| Login berulang kembali ke halaman masuk | Pastikan cookie session diizinkan browser dan waktu server benar. |
| Data contoh tidak muncul | Instalasi ulang dengan opsi data contoh, atau impor `database.sql`, atau tambah transaksi manual. |

---

## Kredit

- Foto produk: [Unsplash](https://unsplash.com) (lisensi Unsplash).
- Bootstrap, Bootstrap Icons, Chart.js, Dompdf, dan Plus Jakarta Sans
  digunakan sesuai lisensi masing-masing.

---

© 2026 UMKM Sepatu Prohana — SIAP Kas.
