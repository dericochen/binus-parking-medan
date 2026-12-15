# BINUS @Medan — Sistem Manajemen Keanggotaan Parkir

Aplikasi web administratif berbasis **PHP 8.2+ (Native PHP + PDO)**, **MySQL 8+ / MariaDB**, **Vanilla HTML/CSS/JS**, serta **Dompdf + FPDI + FPDF + ZipArchive** untuk mengotomatiskan alur pendaftaran parkir berlangganan mahasiswa BINUS @Medan.

## Fitur Utama
- **Dua Peran Terpisah**: `student` (Mahasiswa) dan `binus_support` (BINUS Support).
- **Portal Mahasiswa**: Registrasi (NIM unik, status `unverified`), login (rate-limiting + `password_hash()`/`password_verify()`), profil, pengajuan Pendaftaran Baru & Perpanjangan, unggah bukti bayar & dokumen (JPG/PNG/PDF di luar `public/`), pelacakan status, serta perbaikan revisi.
- **Portal BINUS Support**: Dashboard statistik riil dari database, manajemen & verifikasi akun mahasiswa, filter & paginasi pengajuan, verifikasi pembayaran, keputusan individual (`Setujui` / `Minta Revisi` / `Tolak`), konfigurasi tarif/periode/syarat dokumen, editor template surat resmi, serta log audit.
- **Otomatisasi Dokumen & Print Center**:
  - Template surat resmi **Pendaftaran Baru** dan **Perpanjangan** sesuai referensi `Contoh Template Surat.docx`.
  - Surat kolektif otomatis menyesuaikan jumlah slot & terbilang.
  - Penggabungan PDF nyata (Surat Kolektif + Formulir Mahasiswa + Bukti Bayar + KTP/STNK sesuai tipe pengajuan) menggunakan **Dompdf**, **FPDF** (konversi gambar tanpa distorsi), dan **FPDI** (merge multi-halaman).
  - Ekspor paket **ZIP** berisi PDF per mahasiswa.
  - Status terpisah **BELUM DICETAK** / **SUDAH DICETAK** dengan konfirmasi cetak fisik dan pencatatan cetak ulang.

---

## Panduan Instalasi Lokal (XAMPP)

### 1. Instalasi XAMPP
1. Unduh dan pasang **XAMPP** (dengan PHP 8.2+ dan MySQL/MariaDB) di `C:\xampp`.
2. Pastikan ekstensi PHP berikut aktif di `C:\xampp\php\php.ini`:
   - `extension=pdo_mysql`
   - `extension=mbstring`
   - `extension=fileinfo`
   - `extension=gd` (disarankan untuk Dompdf/gambar PNG kompleks)
   - `extension=zip` (diperlukan untuk fitur unduh paket ZIP)

### 2. Konfigurasi MySQL & Import Database
1. Buka **XAMPP Control Panel** dan jalankan module **Apache** dan **MySQL**.
2. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`) atau terminal MySQL:
   ```sql
   CREATE DATABASE binus_parking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import struktur tabel dari `database/schema.sql`.
4. *(Opsional untuk pengembangan)* Import data contoh dari `database/seed.sql`.

### 3. Konfigurasi Environment
1. Salin `.env.example` menjadi `.env`:
   ```powershell
   copy .env.example .env
   ```
2. Sesuaikan nilai `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, dan `APP_URL`.

### 4. Instalasi Dependensi Composer
Jalankan perintah berikut di folder root project (`C:\xampp\htdocs\binus-parking`):
```powershell
composer install
```
*(Jika menggunakan `composer.phar` lokal: `C:\xampp\php\php.exe composer.phar install`.)*

### 5. Konfigurasi Apache Document Root
1. Untuk akses langsung melalui `http://localhost/binus-parking/public`, pastikan `mod_rewrite` aktif di `C:\xampp\apache\conf\httpd.conf` (`LoadModule rewrite_module modules/mod_rewrite.so`) dan `AllowOverride All` aktif pada direktori `htdocs`.
2. Untuk produksi atau VirtualHost, arahkan `DocumentRoot` langsung ke folder `public/` agar folder `app/`, `config/`, `storage/`, dan `.env` berada di luar web root publik.

### 6. Membuat Akun BINUS Support Pertama Secara Aman
Registrasi publik hanya membuat akun `student`. Untuk membuat akun `binus_support` pertama, jalankan perintah PHP CLI berikut untuk menghasilkan hash kata sandi yang aman, lalu masukkan ke tabel `users`:
```powershell
C:\xampp\php\php.exe -r "echo password_hash('GantiDenganPasswordKuat!', PASSWORD_BCRYPT) . PHP_EOL;"
```
Lalu jalankan SQL:
```sql
INSERT INTO users (full_name, nim, password, role, verification_status)
VALUES ('Nama Petugas Support', 'SUPPORT01', '<HASH_DARI_PERINTAH_DI_ATAS>', 'binus_support', 'verified');
```

### 7. Menjalankan Aplikasi
- Akses via Apache XAMPP: `http://localhost/binus-parking/public`
- Atau via PHP built-in server untuk pengujian cepat:
  ```powershell
  C:\xampp\php\php.exe -S 127.0.0.1:8080 -t public
  ```
  Lalu buka `http://127.0.0.1:8080` (pastikan `APP_URL=http://127.0.0.1:8080` di `.env`).

---

## Akun Seed Pengembangan (`database/seed.sql`)
> **Hanya untuk lingkungan pengembangan lokal. Hapus/ganti sebelum digunakan di produksi.**
- **BINUS Support**: NIM `SUPPORT01` / Password `BinusDev2026!`
- **Mahasiswa**: NIM `2702000001` / Password `BinusDev2026!`
