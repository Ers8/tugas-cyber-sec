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
