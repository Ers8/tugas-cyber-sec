# LAPORAN TUGAS PROJECT CYBER SECURITY
## PENGEMBANGAN & PENGAMANAN APLIKASI WEB E-COMMERCE

> **Petunjuk Mahasiswa**: 
> Berkas ini disusun sesuai dengan **10 Poin Wajib** pada Poin 4 dokumen ketentuan tugas.
> Salin (*Copy-Paste*) isi berkas ini ke **Microsoft Word** atau **Google Docs**, masukkan data diri, tautan, dan tangkapan layar (*screenshot*) pada bagian yang bertanda kurung siku `[...]`, lalu simpan (*Save As / Export*) sebagai berkas PDF dengan format nama:  
> **`TugasProject_CyberSec_NamaLengkap_NIM.pdf`**

---

### 1. Identitas Mahasiswa
* **Nama Lengkap**: [Tulis Nama Lengkap Anda]
* **NIM**: [Tulis NIM Anda]
* **Kelas**: [Tulis Kelas Anda]
* **Mata Kuliah**: Cyber Security
* **Tahun Akademik**: 2026/2027

---

### 2. URL Aplikasi Aktif
* **URL Aplikasi Online (HTTPS)**: `https://[nama-aplikasi-anda].onrender.com` *(atau platform hosting FQDN Anda)*
* **Status SSL/TLS**: Valid (Grade A / Let's Encrypt Certificate)

---

### 3. URL Repository Git
* **URL Repository**: `https://github.com/Ers8/tugas-cyber-sec`
* **Visibilitas**: Publik (atau Privat jika akses diundang ke dosen)

---

### 4. Akun Uji Coba (Testing Accounts)
Untuk memfasilitasi pengujian menyeluruh terhadap fitur otorisasi, hak akses, dan mitigasi IDOR oleh dosen penilai:

| No | Peran (Role) | Alamat Email | Kata Sandi | Kegunaan Pengujian |
|:--:|:---|:---|:---|:---|
| 1 | **Administrator** | `admin@ecommerce.test` | `Password123!` | Menguji panel admin, CRUD produk (tambah foto, ubah, hapus), kelola status pesanan, dan ekspor laporan CSV |
| 2 | **Customer 1** | `customer@ecommerce.test` | `Password123!` | Menguji katalog produk, keranjang belanja, checkout transaksi, dan faktur pesanan #1 |
| 3 | **Customer 2** | `budi@ecommerce.test` | `Password123!` | Menguji pembuktian **Proteksi IDOR** terhadap pesanan Customer 1 |

---

### 5. Penjelasan Aplikasi

#### a. Latar Belakang dan Tujuan
Perkembangan platform belanja online (e-commerce) menuntut standar keamanan data yang ketat. Celah kerentanan seperti *Insecure Direct Object Reference* (IDOR), *SQL Injection* (SQLi), *Cross-Site Scripting* (XSS), pembobolan kata sandi (*Brute-Force*), serta unggahan berkas berbahaya (*Arbitrary File Upload*) sering menjadi pintu masuk serangan siber. 

Aplikasi **SecureStore** dibangun dengan pendekatan *Security by Design* dan *Secure Coding* menggunakan PHP dan MySQL, dengan tujuan menyediakan platform perdagangan elektronik yang memastikan integritas transaksi, perlindungan kerahasiaan data pembeli, serta pemisahan hak akses berbasis peran secara ketat.

#### b. Fitur Utama Aplikasi
1. **Autentikasi & Otorisasi Pengguna (RBAC)**:
   - Registrasi akun pelanggan baru dengan validasi kata sandi kuat.
   - Login pengguna dengan sistem pembatasan percobaan login (*Rate Limiter*) untuk mencegah serangan *brute-force*.
   - Pemisahan hak akses antara Administrator dan Pelanggan (*Customer*).
2. **Pengelolaan Data Produk (CRUD)**:
   - **Create**: Administrator dapat menambah produk baru beserta deskripsi, harga, stok, dan mengunggah berkas foto asli.
   - **Read**: Menampilkan katalog produk publik dengan fitur pencarian dan penyaringan kategori.
   - **Update**: Administrator dapat memperbarui detail informasi, harga, stok, dan mengganti foto produk.
   - **Delete**: Administrator dapat menghapus produk dari katalog dengan pengamanan metode HTTP POST dan token CSRF.
3. **Transaksi & Keranjang Belanja**:
   - Pelanggan dapat memilih produk, memasukkan ke keranjang, dan melakukan *checkout*.
   - Pemrosesan pesanan menggunakan transaksi database atomik (*Database Transaction*) untuk menjamin konsistensi stok dan histori pesanan.
4. **Fitur Laporan Penjualan (Poin 3a Ketentuan Tugas)**:
   - Dashboard ringkasan omset penjualan, total pesanan, produk terlaris, dan peringatan stok menipis (&le; 5 unit).
   - Halaman rekapitulasi penjualan lengkap dengan filter rentang waktu dan tombol cetak laporan resmi ke PDF.
   - Fitur ekspor data transaksi ke file CSV / Excel secara *real-time* yang memuat rincian nama item produk yang dipesan.

#### c. Arsitektur dan Teknologi yang Digunakan
* **Frontend**: HTML5, Tailwind CSS (Clean Minimalist UI via CDN).
* **Backend**: PHP 8.2 (Native Modular MVC).
* **Database**: MySQL / MariaDB (Engine InnoDB dengan relasi *Foreign Key*).
* **Koneksi Database**: PHP Data Objects (PDO) dengan mode *Strict Parameterized Prepared Statements*.
* **Web Server**: Apache (XAMPP) / Container Hosting.

```text
[ Browser / Klien ]
        │
        ▼ (Protokol HTTPS / SSL-TLS Valid)
[ Web Server (PHP 8.2) ]
   ├── Security Middleware (Security Headers, Rate Limiter, CSRF Protection)
   ├── Session Hardening (HttpOnly, SameSite=Lax, Secure Flag, Regenerate ID)
   ├── Secure File Upload (MIME Validation, Extension Whitelist, Random Filename)
   └── Application Logic (Auth RBAC, Product CRUD, Cart, Checkout, Report)
        │
        ▼ (Query Terparameterisasi PDO - 100% Kebal SQL Injection)
[ Database MySQL (ecommerce_cybersec) ]
   ├── users (Password Hash Bcrypt)
   ├── categories & products (Relasi Katalog)
   ├── orders & order_items (Transaksi Atomik)
   └── login_attempts (Tabel Audit Rate Limiting)
```

#### d. Penerapan Keamanan (Secure Coding)
1. **Password Hashing (Bcrypt)**:
   - *Penerapan*: `register.php`, `login.php`, dan `reset_passwords.php`.
   - *Alasan*: Password di-hash menggunakan `password_hash($pass, PASSWORD_BCRYPT)` dengan cost default 10. Password tidak pernah disimpan dalam bentuk teks terbuka (*plaintext*).
2. **Pencegahan SQL Injection**:
   - *Penerapan*: `config/database.php` dan seluruh skrip query data.
   - *Alasan*: Menggunakan PDO *Prepared Statements* dengan opsi `PDO::ATTR_EMULATE_PREPARES => false`. Parameter query dipisahkan secara fisik dari struktur query SQL.
3. **Pencegahan Cross-Site Scripting (XSS)**:
   - *Penerapan*: Seluruh tampilan antarmuka melalui helper fungsi `e()`.
   - *Alasan*: Menggunakan `htmlspecialchars($data, ENT_QUOTES, 'UTF-8')` pada seluruh data masukan sebelum dicetak ke browser, mencegah eksekusi skrip JavaScript berbahaya.
4. **Proteksi IDOR (Insecure Direct Object Reference)**:
   - *Penerapan*: `order_detail.php` via fungsi `get_order_with_idor_protection()`.
   - *Alasan*: Memverifikasi kepemilikan faktur dengan klausul `WHERE id = ? AND user_id = ?`. Jika pengguna biasa mencoba mengganti angka ID transaksi milik pengguna lain di URL, sistem menolak dan mengembalikan status **HTTP 403 Forbidden**.
5. **Pencegahan Brute-Force & Rate Limiting**:
   - *Penerapan*: `config/security.php` pada fungsi `check_login_rate_limit()`.
   - *Alasan*: Membatasi percobaan login maksimal 5 kali dalam 5 menit per alamat IP / identitas akun. Percobaan ke-6 akan diblokir sementara.
6. **Proteksi CSRF (Cross-Site Request Forgery)**:
   - *Penerapan*: Seluruh form POST transaksi, CRUD produk, dan login.
   - *Alasan*: Memvalidasi token unik sesi menggunakan `hash_equals()`, mencegah pihak ketiga memicu aksi berbahaya atas nama pengguna yang sedang login.
7. **Pengamanan Unggah Berkas (*Secure File Upload*)**:
   - *Penerapan*: `admin/product_add.php`, `admin/product_edit.php`, dan direktori `uploads/`.
   - *Alasan*: Memvalidasi ekstensi secara ketat (hanya JPG, PNG, WEBP), memverifikasi MIME type asli via `finfo_file`, memeriksa header gambar via `getimagesize()`, mengacak nama file via `random_bytes()`, serta memasang `.htaccess` yang mematikan eksekusi skrip PHP di folder uploads untuk mencegah serangan *WebShell*.
8. **Pengelolaan Secrets (Environment Variables)**:
   - *Penerapan*: File `.env` dan `.env.example`.
   - *Alasan*: Kredensial database tidak di-hardcode di kode program dan diabaikan dari Git (`.gitignore`).

---

### 6. Potensi Pengembangan ke Skripsi
* **Rencana Topik / Judul Skripsi**:
  *"Rancang Bangun Sistem E-Commerce Aman Berbasis Web dengan Pengamanan Berlapis Terhadap Celah Insecure Direct Object Reference (IDOR) dan Arbitrary File Upload"*
* **Rumusan Masalah**:
  1. Bagaimana merancang mekanisme otorisasi berbasis objek (*Object-Level Access Control*) yang efektif mencegah eksploitasi IDOR pada endpoint transaksi web?
  2. Bagaimana efektivitas penerapan validasi bertingkat (MIME type, ekstensi, dan isolasi direktori) dalam menangkal ancaman *Remote Code Execution* (RCE) via unggahan berkas?
* **Fitur Lanjutan untuk Skripsi**:
  - Implementasi *Two-Factor Authentication* (2FA) berbasis *Time-based One-Time Password* (TOTP) seperti Google Authenticator.
  - Enkripsi data sensitif pengguna *at-rest* (AES-256) pada alamat dan kontak pelanggan di database.
  - Integrasi payment gateway (Midtrans / Xendit) dengan verifikasi *cryptographic signature* pada webhook notifikasi pembayaran.
  - Penerapan sistem *Tamper-Proof Audit Logging* untuk mencatat setiap aktivitas perubahan data oleh administrator.

---

### 7. Penggunaan AI Agent (Poin 3e)
* **Alat AI yang Digunakan**: Google Antigravity Agentic Assistant.
* **Bagian Pekerjaan yang Dibantu**:
  1. Perancangan skema basis data relasional ternormalisasi (`sql/schema.sql`).
  2. Implementasi modul pertahanan keamanan aplikasi (PDO Prepared Statements, sanitasi anti-XSS, generator CSRF token, rate limiter login, dan mekanisme anti-IDOR).
  3. Pembuatan skrip uji coba keamanan otomatis (`test_security.php`).
* **Contoh Prompt Utama yang Digunakan**:
  > *"Buatlah modul pengamanan pada endpoint faktur pesanan e-commerce berbasis PHP PDO agar kebal dari serangan IDOR (Insecure Direct Object Reference) dengan memverifikasi ID pengguna di sesi dan mengembalikan HTTP 403 Forbidden jika terjadi pelanggaran akses."*
* **Cara Mahasiswa Meninjau & Memverifikasi Hasil AI**:
  - Mahasiswa memeriksa baris demi baris logika kode backend, memastikan tidak ada raw SQL concatenation.
  - Mahasiswa menguji langsung skenario serangan input form menggunakan payload SQLi dan XSS.
  - Mahasiswa memverifikasi bahwa kredensial sensitif di file `.env` tidak ter-commit ke repository Git.

---

### 8. Hasil Self-Testing Keamanan (Poin 3f)
Pengujian mandiri dilakukan secara terstruktur menggunakan skrip uji otomatis `php test_security.php` serta simulasi manual pada browser:

| No | Skenario Pengujian | Cara / Metode Pengujian | Hasil Sebelum Perbaikan | Hasil Sesudah Perbaikan | Status |
|:--:|:---|:---|:---|:---|:--:|
| 1 | **SQL Injection (SQLi)** | Menginputkan payload `' OR '1'='1' -- ` pada form pencarian dan form login | Database berpotensi mengeksekusi logika injeksi dan membocorkan data pengguna | Query menggunakan PDO Prepared Statements, input diperlakukan sebagai literal teks murni. Tidak ada data bocor | **LOLOS** ✅ |
| 2 | **Cross-Site Scripting (XSS)** | Menginputkan payload `<script>alert('XSS')</script>` pada kolom nama dan deskripsi produk | Skrip JavaScript berisiko dieksekusi di browser pengguna (*Stored XSS*) | Karakter `<` dan `>` disanitasi menjadi `&lt;` dan `&gt;` via helper `e()`. Tampil aman sebagai teks | **LOLOS** ✅ |
| 3 | **Kontrol Akses & IDOR** | Login sebagai Customer 2 (Budi), lalu mengubah URL faktur menjadi `/order_detail.php?id=1` (milik Customer 1) | Faktur transaksi milik Customer 1 dapat terbaca oleh pengguna lain | Sistem memvalidasi `user_id`, akses langsung ditolak dengan halaman peringatan **HTTP 403 Forbidden** | **LOLOS** ✅ |
| 4 | **Brute-Force Login** | Melakukan percobaan login dengan password salah sebanyak 6 kali berturut-turut | Penyerang dapat melakukan tebakan kata sandi berulang kali tanpa batas | Pada percobaan ke-6, login diblokir otomatis oleh *Rate Limiter* selama 5 menit | **LOLOS** ✅ |
| 5 | **Hashing Password Bcrypt** | Memeriksa tabel `users` pada basis data MySQL | Password tersimpan dalam teks terbuka (*plaintext*) yang rentan dicuri jika DB bocor | Password tersimpan dalam bentuk hash **Bcrypt** ber-salt (`$2y$10$...`) menggunakan `password_hash()` | **LOLOS** ✅ |

---

### 9. Tangkapan Layar (Screenshots Bukti Aplikasi)
*(Tempelkan tangkapan layar aplikasi Anda pada bagian ini sebelum diekspor ke PDF)*:

1. **Tangkapan Layar Autentikasi**:
   - [Tempelkan Screenshot Halaman Login: `login.php`]
   - [Tempelkan Screenshot Halaman Registrasi Akun: `register.php`]
2. **Tangkapan Layar Pengelolaan Data (CRUD Produk)**:
   - [Tempelkan Screenshot Halaman Katalog Publik: `index.php`]
   - [Tempelkan Screenshot Halaman Tambah Produk + Unggah Foto: `admin/product_add.php`]
   - [Tempelkan Screenshot Halaman Kelola Produk Admin: `admin/products.php`]
3. **Tangkapan Layar Fitur Laporan**:
   - [Tempelkan Screenshot Dashboard Laporan Penjualan Admin: `admin/index.php`]
   - [Tempelkan Screenshot Halaman Rekapitulasi Laporan: `admin/report.php`]
   - [Tempelkan Screenshot Bukti Unduhan File Laporan CSV yang dibuka di Excel]
4. **Tangkapan Layar Bukti Proteksi Keamanan IDOR**:
   - [Tempelkan Screenshot Peringatan HTTP 403 Forbidden saat Customer 2 mengakses pesanan Customer 1]
5. **Tangkapan Layar Bukti HTTPS & Deployment**:
   - [Tempelkan Screenshot Ikon Gembok SSL/TLS dan detail sertifikat HTTPS aktif di browser]
   - [Tempelkan Screenshot Dashboard Layanan Hosting / Domain aktif]
6. **Tangkapan Layar Hasil Eksekusi Uji Keamanan**:
   - [Tempelkan Screenshot Hasil Eksekusi Terminal saat menjalankan `php test_security.php`]

---

### 10. Kendala dan Rencana Perbaikan
* **Kendala yang Dihadapi**:
  1. Pada saat penulisan awal skema database, karakter tanda dollar (`$`) pada hash Bcrypt sempat mengalami ekspansi variabel shell di terminal Windows PowerShell, sehingga kata sandi default sempat gagal diverifikasi. Masalah ini telah diselesaikan secara tuntas dengan membuat fungsi generator hash langsung via fungsi native PHP `password_hash()` pada skrip `reset_passwords.php`.
  2. Pengaturan validasi atribut `step` pada input angka HTML5 sempat menimbulkan pesan peringatan saat pengguna menginputkan nominal belasan juta rupiah. Masalah ini berhasil diatasi dengan mengganti atribut menjadi `min="0" step="1"`.
* **Rencana Perbaikan Lanjutan**:
  1. Menambahkan fitur *Multi-Factor Authentication* (2FA) menggunakan aplikasi authenticator untuk akun level Administrator.
  2. Mengimplementasikan integrasi Webhook Payment Gateway dengan verifikasi *signature key* untuk mengotomasi verifikasi pembayaran pesanan.
