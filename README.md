# Secure E-Commerce Web Application (Tugas Project Cyber Security)

Aplikasi berbasis web e-commerce siap pakai dengan penerapan standar **Secure Coding** dan mitigasi kerentanan keamanan siber tingkat aplikasi (*Application-Level Security*).

Dibuat untuk memenuhi Tugas Project Mata Kuliah **Cyber Security** (Pra-UTS).

---

## 1. Deskripsi Aplikasi
**Secure E-Commerce** adalah platform toko online sederhana yang menyediakan transaksi produk perangkat keras & perlengkapan keamanan TI. Aplikasi ini dirancang dari awal dengan prinsip *Security by Design*, memitigasi kerentanan umum seperti SQL Injection, Cross-Site Scripting (XSS), Insecure Direct Object Reference (IDOR), Brute Force Attacks, serta Session Hijacking.

---

## 2. Fitur Utama

### A. Autentikasi & Kontrol Akses Berbasis Peran (RBAC)
- **Role Customer**: Registrasi akun baru, login aman, melihat katalog, menambah keranjang belanja, checkout transaksi, dan riwayat pesanan milik sendiri.
- **Role Admin**: Dashboard statistik penjualan, manajemen stok produk (CRUD), pengelolaan status transaksi seluruh pelanggan, serta ekspor laporan.

### B. Pengelolaan Data (CRUD)
- **Create**: Admin dapat menambah produk baru beserta gambar, harga, stok, dan kategori.
- **Read**: Katalog produk publik dengan fitur pencarian aman dan filter kategori.
- **Update**: Admin dapat mengubah detail informasi, harga, dan menambah stok produk.
- **Delete**: Admin dapat menghapus produk dari katalog dengan proteksi HTTP POST & CSRF Token.

### C. Fitur Laporan (Poin 3a)
- **Dashboard Rekapitulasi**: Ringkasan total omset penjualan, total pesanan, jumlah produk aktif, dan peringatan stok menipis (&le; 5 pcs).
- **Ekspor Laporan Penjualan (CSV)**: Tombol unduh laporan transaksi real-time ke file `.csv` yang kompatibel dengan Microsoft Excel dan Google Sheets.

---

## 3. Penerapan Keamanan (Secure Coding)

| No | Fitur Keamanan | Implementasi & Mitigasi |
|:--:|:---|:---|
| 1 | **Password Hashing** | Menggunakan algoritma **Bcrypt** (`PASSWORD_BCRYPT` dengan cost 10). Password tidak pernah disimpan dalam format teks biasa (*plaintext*). |
| 2 | **Pencegahan SQL Injection** | Seluruh komunikasi database menggunakan **PDO Prepared Statements** dengan `PDO::ATTR_EMULATE_PREPARES => false`. Parameter query terikat (*bound parameter*), bukan konkatenasi string. |
| 3 | **Pencegahan XSS** | Seluruh data yang ditampilkan ke layar klien disanitasi menggunakan fungsi `e()` (`htmlspecialchars` dengan flag `ENT_QUOTES \| UTF-8`). Auto-escaping mencegah injeksi skrip JavaScript. |
| 4 | **Pencegahan IDOR** | Endpoint faktur pesanan (`order_detail.php?id=...`) menerapkan verifikasi kepemilikan ganda: `WHERE id = ? AND user_id = ?`. User tidak dapat mengakses pesanan user lain. Upaya pelanggaran menghasilkan respons **HTTP 403 Forbidden**. |
| 5 | **Manajemen Sesi Aman** | Cookie sesi dikonfigurasi dengan flag `HttpOnly` (mencegah pencurian cookie via XSS), `SameSite=Lax` (mitigasi CSRF), dan `Secure` (saat aktif di HTTPS). Regenerasi ID sesi (`session_regenerate_id`) saat login untuk mencegah *Session Fixation*. |
| 6 | **Proteksi CSRF** | Seluruh form aksi (POST) dilindungi token CSRF berbasis sesi yang divalidasi dengan `hash_equals()`. |
| 7 | **Rate Limiting (Brute-Force)** | Percobaan login salah dibatasi maksimal 5 kali dalam rentang waktu 5 menit per alamat IP / identitas akun. |
| 8 | **Security Headers** | Menerapkan `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `X-XSS-Protection`, dan `Content-Security-Policy`. |
| 9 | **Pengelolaan Secrets** | Kredensial database dan kunci rahasia disimpan di file `.env` dan diabaikan oleh Git (`.gitignore`). |

---

## 4. Teknologi yang Digunakan
- **Bahasa Pemrograman**: PHP 8.2+
- **Basis Data**: MySQL / MariaDB (Driver `PDO_MySQL`)
- **Frontend / UI**: HTML5, Tailwind CSS (via CDN)
- **Web Server Lokal**: Apache (XAMPP) atau PHP Built-in Server
- **Version Control**: Git & GitHub

---

## 5. Cara Instalasi & Menjalankan di Komputer Lokal

### Prasyarat:
- Telah menginstal XAMPP (PHP 8.2+ dan MySQL)
- Git

### Langkah Menjalankan:
1. **Clone repository ini**:
   ```bash
   git clone https://github.com/Ers8/tugas-cyber-sec.git
   cd tugas-cyber-sec
   ```

2. **Salin konfigurasi Environment Variable**:
   ```bash
   cp .env.example .env
   ```
   *(Sesuaikan kredensial database di `.env` jika username/password MySQL XAMPP Anda berbeda).*

3. **Pastikan MySQL di XAMPP Aktif**:
   Buka **XAMPP Control Panel**, lalu klik **Start** pada modul **MySQL**.

4. **Inisialisasi Database Otomatis**:
   Jalankan perintah ini di terminal untuk membuat database, tabel, dan data awal secara otomatis:
   ```bash
   php setup_db.php
   ```
   *Atau secara manual: Buka `http://localhost/phpmyadmin`, buat database `ecommerce_cybersec`, dan import file `sql/schema.sql`.*

5. **Jalankan Web Server Lokal**:
   ```bash
   php -S localhost:8000
   ```
   Buka browser dan akses: **`http://localhost:8000`**

---

## 6. Akun Pengujian (Testing Accounts)

| Peran (Role) | Alamat Email | Kata Sandi | Tujuan Pengujian |
|:---|:---|:---|:---|
| **Administrator** | `admin@ecommerce.test` | `Password123!` | Menguji panel admin, CRUD produk, ekspor CSV, dan kelola pesanan |
| **Customer 1** | `customer@ecommerce.test` | `Password123!` | Menguji alur belanja, keranjang, checkout, dan pesanan #1 |
| **Customer 2** | `budi@ecommerce.test` | `Password123!` | Menguji proteksi **IDOR** terhadap pesanan Customer 1 |

---

## 7. Ringkasan Penggunaan AI Agent (Poin 3e)
Sesuai dengan ketentuan Poin 3e tugas, berikut rincian penggunaan AI Agent:
- **Alat AI yang Digunakan**: Google Antigravity Agentic Assistant.
- **Bagian Pekerjaan yang Dibantu**:
  1. Perancangan skema database relasional berstandar ACID (`sql/schema.sql`).
  2. Implementasi modul pertahanan keamanan aplikasi (PDO Prepared Statements, sanitasi anti-XSS, generator CSRF token, rate limiter login).
  3. Pembuatan skrip otomasi pengujian keamanan (`test_security.php`).
- **Contoh Prompt Utama**:
  > *"Buatlah arsitektur e-commerce sederhana berbasis PHP PDO dengan proteksi terhadap SQL Injection, XSS, CSRF, dan pencegahan IDOR pada endpoint faktur pesanan."*
- **Metode Verifikasi Mahasiswa**:
  Mahasiswa meninjau baris per baris kode sumber, memverifikasi query database tidak mengandung string concatenation, menguji langsung skenario serangan input pada form, dan menjalankan uji coba login.

---

## 8. Hasil Self-Testing Keamanan (Poin 3f)
Pengujian mandiri dilakukan menggunakan skrip uji `php test_security.php` dan simulasi manual:

| No | Skenario Pengujian | Metode / Cara Uji | Hasil (Sebelum vs Sesudah) | Status |
|:--:|:---|:---|:---|:--:|
| 1 | **SQL Injection (SQLi)** | Menginputkan payload `' OR '1'='1' -- ` pada form pencarian dan login | **Sebelum**: Resiko bypass query jika menggunakan raw string.<br>**Sesudah**: Prepared Statements menganggap payload sebagai string literal murni. Tidak ada data bocor. | **LOLOS (PASS)** |
| 2 | **Cross-Site Scripting (XSS)** | Menginputkan payload `<script>alert('XSS')</script>` pada kolom deskripsi produk | **Sebelum**: Skrip berisiko tereksekusi di browser user.<br>**Sesudah**: Karakter khusus di-escape menjadi `&lt;script&gt;` via helper `e()`. | **LOLOS (PASS)** |
| 3 | **IDOR (Akses Antar Pengguna)** | Login sebagai Customer 2, lalu mengubah parameter URL menjadi `/order_detail.php?id=1` (milik Customer 1) | **Sebelum**: Faktur pengguna lain terbuka.<br>**Sesudah**: Sistem memvalidasi `user_id`, akses ditolak dengan kode respons **HTTP 403 Forbidden**. | **LOLOS (PASS)** |
| 4 | **Brute-Force & Rate Limiting** | Melakukan 6 kali percobaan login salah secara berturut-turut | **Sebelum**: Penyerang bisa mencoba kata sandi tanpa batas.<br>**Sesudah**: Pada percobaan ke-6, login diblokir sementara dengan pesan pembatasan selama 5 menit. | **LOLOS (PASS)** |
| 5 | **Keamanan Hashing Password** | Memeriksa tabel `users` di database | **Sebelum**: Password plaintext rentan dicuri.<br>**Sesudah**: Tersimpan dalam hash Bcrypt `$2y$10$...`. Menggunakan `password_verify` saat login. | **LOLOS (PASS)** |

---

## 9. URL Repository & Aplikasi Online
- **URL Repository GitHub**: [https://github.com/Ers8/tugas-cyber-sec](https://github.com/Ers8/tugas-cyber-sec)
- **URL Live (HTTPS)**: *(Isi dengan URL hosting Anda setelah dideploy, misalnya: `https://...`)*
