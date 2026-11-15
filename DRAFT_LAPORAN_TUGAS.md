# DRAFT LAPORAN PROYEK CYBER SECURITY
**Format Berkas Pengumpulan**: Simpan sebagai PDF dengan nama `TugasProject_CyberSec_NamaLengkap_NIM.pdf`

---

## 1. Identitas Mahasiswa
* **Nama Lengkap**: [Nama Anda]
* **NIM**: [NIM Anda]
* **Kelas**: [Kelas Anda]
* **Mata Kuliah**: Cyber Security
* **Dosen Pengampu**: [Nama Dosen]

---

## 2. URL Aplikasi Aktif & Repository
* **URL Aplikasi Online (HTTPS)**: `https://[nama-aplikasi-anda].onrender.com` *(atau platform hosting lainnya)*
* **URL Repository Git**: `https://github.com/[username-anda]/tugas-keamanan-cyber`

---

## 3. Akun Uji Coba (Testing Accounts)
Untuk memudahkan dosen dalam menguji seluruh fungsionalitas dan otorisasi sistem:

| Peran (Role) | Alamat Email | Kata Sandi | Kegunaan Pengujian |
|---|---|---|---|
| **Administrator** | `admin@ecommerce.test` | `Password123!` | Mengakses dashboard statistik penjualan, CRUD produk, kelola status pesanan, dan ekspor laporan CSV |
| **Customer 1** | `customer@ecommerce.test` | `Password123!` | Menguji katalog, keranjang belanja, checkout, dan faktur pesanan #1 |
| **Customer 2** | `budi@ecommerce.test` | `Password123!` | Menguji pembuktian proteksi **IDOR** terhadap pesanan Customer 1 |

---

## 4. Penjelasan Aplikasi

### a. Latar Belakang dan Tujuan
Pesatnya pertumbuhan e-commerce saat ini diiringi oleh meningkatnya ancaman serangan siber pada aplikasi web, terutama manipulasi parameter URL (IDOR), pencurian data melalui SQL Injection, dan pembobolan akun lewat serangan Brute Force. Proyek ini bertujuan untuk membangun aplikasi web e-commerce sederhana yang menerapkan prinsip *Security by Design* dan *Secure Coding*, memastikan kerahasiaan (*Confidentiality*), integritas (*Integrity*), dan ketersediaan (*Availability*) data transaksi pengguna.

### b. Fitur Utama
1. **Autentikasi & Otorisasi (RBAC)**: Pemisahan hak akses antara Administrator dan Customer dengan proteksi session cookie `HttpOnly` & `SameSite`.
2. **Pengelolaan Data (CRUD Produk)**: Administrator dapat membuat (*Create*), menampilkan (*Read*), memperbarui (*Update*), dan menghapus (*Delete*) produk di katalog toko.
3. **Transaksi & Riwayat Belanja**: Customer dapat memilih produk, memasukkan ke keranjang belanja, serta melakukan checkout pesanan.
4. **Fitur Laporan (Poin 3a)**: Dashboard ringkasan omset & volume penjualan serta fitur unduh laporan rekapitulasi transaksi dalam format CSV.

### c. Arsitektur dan Teknologi
* **Frontend**: HTML5, Tailwind CSS (Responsive Design).
* **Backend**: PHP 8.2 (Modular MVC Sederhana).
* **Database**: MySQL / MariaDB dengan engine InnoDB.
* **Driver Database**: PHP Data Objects (PDO) dengan mode *Strict Prepared Statements*.
* **Web Server**: Apache (XAMPP) / Cloud Container.

```
[ Browser / Klien ]
        │
        ▼ (HTTPS / SSL-TLS)
[ Web Server (PHP 8.2) ]
   ├── Security Middleware (Security Headers, Rate Limiter, CSRF Filter)
   ├── Session Manager (HttpOnly, SameSite=Lax, Regenerate ID)
   └── Application Logic (Auth, CRUD, Cart, Checkout, Order Detail)
        │
        ▼ (PDO Parameterized Query - Anti SQLi)
[ Database MySQL (ecommerce_cybersec) ]
   ├── users (Bcrypt Password)
   ├── products & categories
   └── orders & order_items
```

### d. Penerapan Keamanan (Secure Coding)
1. **Password Hashing (Bcrypt)**:
   - *Lokasi*: `register.php` dan `login.php`.
   - *Alasan*: Password di-hash menggunakan algoritma `PASSWORD_BCRYPT` dengan cost 10. Jika database mengalami kebocoran (*data breach*), password asli pengguna tidak dapat dibaca oleh penyerang.
2. **Pencegahan SQL Injection**:
   - *Lokasi*: `config/database.php` dan seluruh file query.
   - *Alasan*: Menerapkan PDO *Prepared Statements* dengan `PDO::ATTR_EMULATE_PREPARES => false`. Parameter query dipisahkan secara tegas dari instruksi logika SQL sehingga injeksi karakter `' OR '1'='1` tidak memengaruhi eksekusi query.
3. **Pencegahan XSS (Cross-Site Scripting)**:
   - *Lokasi*: `config/security.php` fungsi helper `e()`.
   - *Alasan*: Semua data masukan pengguna disanitasi menggunakan `htmlspecialchars($var, ENT_QUOTES, 'UTF-8')` sebelum dirender ke HTML untuk mencegah eksekusi skrip berbahaya.
4. **Pencegahan IDOR (Insecure Direct Object Reference)**:
   - *Lokasi*: `order_detail.php` via `get_order_with_idor_protection()`.
   - *Alasan*: Memverifikasi kepemilikan pesanan (`WHERE id = ? AND user_id = ?`). Apabila user mencoba mengubah ID transaksi pada URL ke milik orang lain, sistem otomatis me-return **HTTP 403 Forbidden**.
5. **CSRF Protection & Rate Limiting**:
   - *Lokasi*: Seluruh form POST dan endpoint `login.php`.
   - *Alasan*: CSRF token mencegah pemalsuan permintaan antar-situs, sementara rate limiter mencegah serangan *brute-force* dengan membatasi maksimal 5 kali percobaan login per 5 menit.

---

## 5. Potensi Pengembangan ke Skripsi
* **Rencana Topik**: *"Rancang Bangun Sistem E-Commerce Aman Berbasis Web dengan Pengamanan Berlapis Terhadap Celah Insecure Direct Object Reference (IDOR) dan Serangan Injeksi"*
* **Rumusan Masalah**:
  1. Bagaimana merancang mekanisme otorisasi berlapis di tingkat objek (*Object-Level Authorization*) yang efektif memitigasi serangan IDOR pada sistem transaksi web?
  2. Bagaimana performa sistem keamanan terintegrasi (Rate Limiter, CSRF Filter, Prepared Statements) dalam menjaga stabilitas dan integritas data aplikasi e-commerce?
* **Fitur Lanjutan untuk Skripsi**:
  - Implementasi *Multi-Factor Authentication* (2FA berbasis TOTP seperti Google Authenticator).
  - Enkripsi data sensitif pengguna *at-rest* (AES-256) pada alamat dan kontak pelanggan.
  - Integrasi payment gateway resmi (Midtrans/Xendit) dengan verifikasi tanda tangan digital (*signature webhook*).
  - Sistem *Audit Logging* terenkripsi untuk memantau rekam jejak aktivitas sensitif administrator.

---

## 6. Penggunaan AI Agent (Poin 3e)
* **Alat AI yang Digunakan**: Google Antigravity Agentic Assistant.
* **Bagian Pekerjaan yang Dibantu**:
  - Perancangan struktur basis data relasional (`schema.sql`).
  - Pembuatan modul keamanan (PDO prepared statement, helper anti-XSS, token CSRF, dan middleware rate limiting).
  - Penyusunan skrip self-testing otomatis (`test_security.php`).
* **Contoh Prompt Utama**:
  > *"Buatlah modul pengamanan pada endpoint faktur pesanan e-commerce berbasis PHP PDO agar kebal dari serangan IDOR (Insecure Direct Object Reference) dengan memverifikasi ID pengguna di sesi dan mengembalikan HTTP 403 jika terjadi pelanggaran."*
* **Cara Mahasiswa Meninjau & Memverifikasi**:
  Mahasiswa memeriksa setiap baris kode backend yang dihasilkan, menguji secara manual dengan mengubah session user, memverifikasi tidak adanya kredensial rahasia yang ter-commit ke Git, serta melakukan pengujian fungsionalitas CRUD secara menyeluruh.

---

## 7. Hasil Self-Testing Keamanan (Poin 3f)

| No | Skenario Uji | Cara Pengujian | Hasil Sebelum Perbaikan | Hasil Sesudah Perbaikan | Status |
|:--:|:---|:---|:---|:---|:--:|
| 1 | **SQL Injection (SQLi)** | Menginputkan `' OR '1'='1' -- ` pada form pencarian katalog dan form login | Database berpotensi mengeksekusi logika injeksi dan membocorkan data pengguna | Query menggunakan PDO Prepared Statements, input diperlakukan sebagai literal teks biasa. Tidak ada data bocor | **LOLOS** ✅ |
| 2 | **Cross-Site Scripting (XSS)** | Menginputkan `<script>alert('XSS')</script>` pada kolom deskripsi dan nama produk | Skrip JavaScript berisiko dieksekusi oleh peramban pengguna (*Stored XSS*) | Karakter `<` dan `>` disanitasi menjadi `&lt;` dan `&gt;` via helper `e()`. Tampil aman sebagai teks | **LOLOS** ✅ |
| 3 | **Otorisasi & IDOR** | Login sebagai Customer 2, lalu mengubah URL faktur menjadi `/order_detail.php?id=1` (milik Customer 1) | Faktur transaksi milik Customer 1 dapat terbaca oleh pengguna lain | Sistem memeriksa kepemilikan (`user_id`), akses langsung ditolak dengan halaman peringatan **HTTP 403 Forbidden** | **LOLOS** ✅ |
| 4 | **Brute-Force Login** | Melakukan percobaan login dengan password salah sebanyak 6 kali berturut-turut | Penyerang dapat melakukan tebakan kata sandi berulang kali tanpa batas | Pada percobaan ke-6, login diblokir otomatis oleh *Rate Limiter* selama 5 menit | **LOLOS** ✅ |
| 5 | **Hashing Password** | Memeriksa tabel `users` di basis data MySQL | Password tersimpan dalam teks terbuka (*plaintext*) yang rentan jika DB bocor | Password tersimpan dalam bentuk hash **Bcrypt** ber-salt (`$2y$10$...`) | **LOLOS** ✅ |

---

## 8. Tangkapan Layar (Screenshots)
*(Tempelkan tangkapan layar aplikasi Anda pada bagian ini sebelum mencetak ke PDF)*:
1. **Tangkapan Layar Autentikasi**: Halaman Login dan Halaman Registrasi Akun Baru.
2. **Tangkapan Layar CRUD Produk**: Halaman Katalog Produk, Halaman Form Tambah Produk, dan Halaman Form Ubah Produk.
3. **Tangkapan Layar Laporan**: Halaman Dashboard Rekapitulasi Penjualan Admin dan Bukti Unduhan File Laporan CSV di Excel.
4. **Tangkapan Layar Proteksi IDOR**: Tampilan pesan peringatan HTTP 403 Forbidden saat Customer 2 mencoba membuka pesanan Customer 1.
5. **Tangkapan Layar Bukti HTTPS**: Ikon gembok SSL/TLS dan detail sertifikat di browser saat aplikasi diakses secara online.
6. **Tangkapan Layar Eksekusi Uji Keamanan**: Hasil keluaran terminal saat menjalankan `php test_security.php`.
