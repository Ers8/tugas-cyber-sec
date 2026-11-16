<?php
/**
 * Modul Keamanan Aplikasi (Cyber Security Hardening)
 * 1. Manajemen Sesi Aman (HttpOnly, Secure, SameSite)
 * 2. HTTP Security Headers
 * 3. Anti-XSS (Input & Output Sanitization)
 * 4. CSRF Protection (Tokenized Forms)
 * 5. Rate Limiting (Pencegahan Brute-Force Login)
 * 6. RBAC & Anti-IDOR Guard
 */

require_once __DIR__ . '/env.php';

// -------------------------------------------------------------
// 1. MANAJEMEN SESI AMAN (Wajib Poin 3b)
// -------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    // Tentukan apakah koneksi memakai HTTPS
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') 
               || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
               || env('SECURE_COOKIE', 'false') === 'true';

    // Konfigurasi Cookie Sesi
    session_set_cookie_params([
        'lifetime' => (int)env('SESSION_LIFETIME', 3600),
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps,   // Cookie hanya lewat HTTPS (jika aktif)
        'httponly' => true,       // Cegah JavaScript membaca cookie sesi (Anti Session Hijacking via XSS)
        'samesite' => 'Lax'       // Lindungi dari serangan Cross-Site Request Forgery (CSRF)
    ]);

    // Ganti nama cookie default PHPSESSID agar tidak mengekspos teknologi backend
    session_name('SECURE_ECOMM_SESS');
    session_start();
}

// -------------------------------------------------------------
// 2. HTTP SECURITY HEADERS (Nilai Tambah Poin 3b)
// -------------------------------------------------------------
if (!headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY"); // Mencegah Clickjacking
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    // Content Security Policy (CSP) mengizinkan Tailwind CDN dan font
    header("Content-Security-Policy: default-src 'self' https: data: 'unsafe-inline'; font-src 'self' https: data:; img-src 'self' https: data:;");
}

// -------------------------------------------------------------
// 3. SANITASI OUTPUT / ANTI-XSS (Wajib Poin 3b)
// -------------------------------------------------------------
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// -------------------------------------------------------------
// 4. PROTEKSI CSRF (CROSS-SITE REQUEST FORGERY)
// -------------------------------------------------------------
function get_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    $token = get_csrf_token();
    return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
}

function verify_csrf_token($token) {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], (string)$token);
}

// -------------------------------------------------------------
// 5. RATE LIMITING PADA LOGIN (Pencegahan Brute-Force)
// -------------------------------------------------------------
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
        return $_SERVER['HTTP_CF_CONNECTING_IP']; // Cloudflare
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

function check_login_rate_limit($pdo, $identifier, $maxAttempts = 5, $decayMinutes = 5) {
    $ip = get_client_ip();
    $cutoffTime = date('Y-m-d H:i:s', strtotime("-{$decayMinutes} minutes"));

    $stmt = $pdo->prepare("SELECT COUNT(*) AS total FROM login_attempts 
                           WHERE (ip_address = ? OR identifier = ?) 
                           AND attempted_at >= ?");
    $stmt->execute([$ip, $identifier, $cutoffTime]);
    $result = $stmt->fetch();

    return ((int)$result['total'] < $maxAttempts);
}

function record_login_attempt($pdo, $identifier) {
    $ip = get_client_ip();
    $stmt = $pdo->prepare("INSERT INTO login_attempts (ip_address, identifier, attempted_at) VALUES (?, ?, NOW())");
    $stmt->execute([$ip, $identifier]);
}

function clear_login_attempts($pdo, $identifier) {
    $ip = get_client_ip();
    $stmt = $pdo->prepare("DELETE FROM login_attempts WHERE ip_address = ? OR identifier = ?");
    $stmt->execute([$ip, $identifier]);
}

// -------------------------------------------------------------
// 6. KONTROL AKSES / RBAC (ROLE-BASED ACCESS CONTROL)
// -------------------------------------------------------------
function is_logged_in() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function auth_user() {
    if (!is_logged_in()) {
        return null;
    }
    return [
        'id'    => $_SESSION['user_id'],
        'name'  => $_SESSION['user_name'] ?? '',
        'email' => $_SESSION['user_email'] ?? '',
        'role'  => $_SESSION['user_role'] ?? 'customer'
    ];
}

function is_admin() {
    return is_logged_in() && ($_SESSION['user_role'] ?? '') === 'admin';
}

function require_login($redirect = 'login.php') {
    if (!is_logged_in()) {
        set_flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman ini.');
        header("Location: " . $redirect);
        exit;
    }
}

function require_admin($redirect = '../index.php') {
    require_login($redirect);
    if (!is_admin()) {
        http_response_code(403);
        set_flash('error', 'Akses Ditolak: Anda tidak memiliki hak akses administrator!');
        header("Location: " . $redirect);
        exit;
    }
}

// -------------------------------------------------------------
// 7. ANTI-IDOR (INSECURE DIRECT OBJECT REFERENCE) CHECKER
// Memverifikasi apakah pesanan memang sah milik user yang sedang login
// -------------------------------------------------------------
function get_order_with_idor_protection($pdo, $order_id) {
    if (!is_logged_in()) {
        return false;
    }

    $user = auth_user();

    // Jika admin, berhak melihat semua pesanan
    if ($user['role'] === 'admin') {
        $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email 
                               FROM orders o 
                               JOIN users u ON o.user_id = u.id 
                               WHERE o.id = ?");
        $stmt->execute([$order_id]);
        return $stmt->fetch();
    }

    // Jika customer biasa, query WAJIB menyertakan `user_id = ?` (Mencegah IDOR)
    $stmt = $pdo->prepare("SELECT o.*, u.name as customer_name, u.email as customer_email 
                           FROM orders o 
                           JOIN users u ON o.user_id = u.id 
                           WHERE o.id = ? AND o.user_id = ?");
    $stmt->execute([$order_id, $user['id']]);
    return $stmt->fetch();
}

// -------------------------------------------------------------
// 8. FLASH MESSAGES HELPER (Notifikasi UI)
// -------------------------------------------------------------
function set_flash($type, $message) {
    $_SESSION['flash'] = [
        'type'    => $type, // 'success', 'error', 'warning', 'info'
        'message' => $message
    ];
}

function get_flash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

// -------------------------------------------------------------
// 9. HELPER RESOLUSI URL GAMBAR (INTERNAL / EKSTERNAL)
// -------------------------------------------------------------
function image_url($path, $isAdmin = false) {
    if (empty($path)) {
        return null;
    }
    // Jika URL eksternal (http:// atau https://)
    if (strpos($path, 'http://') === 0 || strpos($path, 'https://') === 0) {
        return $path;
    }
    // Jika berkas lokal di folder uploads/
    $prefix = $isAdmin ? '../' : '';
    return $prefix . ltrim($path, '/');
}

// -------------------------------------------------------------
// 10. SECURE FILE UPLOAD HANDLER (Mitigasi Arbitrary File Upload & WebShell)
// Standar Keamanan: Whitelist Ekstensi, Verifikasi MIME Asli, Random Hash Filename
// -------------------------------------------------------------
function upload_product_image($fileInputName, &$error) {
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null; // Tidak ada berkas baru yang diunggah
    }

    $file = $_FILES[$fileInputName];

    // 1. Cek status upload
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = "Terjadi kegagalan saat proses transfer berkas gambar.";
        return false;
    }

    // 2. Batasi ukuran berkas (Maksimal 2 MB - Mitigasi DoS)
    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        $error = "Ukuran gambar terlalu besar! Maksimal 2 MB.";
        return false;
    }

    // 3. Validasi ekstensi dengan Whitelist Ketat (Cegah upload .php, .phtml, .exe)
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($extension, $allowedExtensions, true)) {
        $error = "Format berkas tidak diizinkan! Hanya diperbolehkan JPG, PNG, atau WEBP.";
        return false;
    }

    // 4. Verifikasi MIME Type Asli dengan Fileinfo (Cegah pemalsuan MIME-type header)
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $realMime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($realMime, $allowedMimes, true)) {
        $error = "Berkas terdeteksi tidak valid atau berbahaya (MIME: " . htmlspecialchars($realMime) . ").";
        return false;
    }

    // 5. Verifikasi Header Gambar dengan getimagesize (Cegah Polyglot WebShell)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $error = "Berkas gambar rusak atau bukan berkas gambar sah.";
        return false;
    }

    // 6. Buat Nama Acak Menggunakan random_bytes (Cegah Path Traversal & Eksekusi Langsung)
    $uploadDir = dirname(__DIR__) . '/uploads/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $randomName = 'prod_' . bin2hex(random_bytes(10)) . '.' . $extension;
    $destination = $uploadDir . $randomName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        $error = "Gagal memindahkan berkas ke folder penyimpanan.";
        return false;
    }

    // Simpan path relatif ke database
    return 'uploads/' . $randomName;
}
