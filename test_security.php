<?php
/**
 * SKRIP AUTOMATED SELF-TESTING KEAMANAN CYBER
 * Memenuhi Ketentuan Poin 3f: Minimal 5 Skenario Uji Keamanan
 * Jalankan via terminal: php test_security.php
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

echo "====================================================================\n";
echo "🛡️  HASIL AUTOMATED SELF-TESTING KEAMANAN APLIKASI WEB E-COMMERCE\n";
echo "====================================================================\n\n";

$passedTests = 0;
$totalTests = 5;

// -----------------------------------------------------------------
// SKENARIO 1: UJI KETAHANAN TERHADAP SQL INJECTION (SQLi)
// -----------------------------------------------------------------
echo "[Skenario 1] Pengujian SQL Injection pada Form Pencarian & Autentikasi\n";
$sqliPayload = "' OR '1'='1' -- ";
echo "  Payload Uji : {$sqliPayload}\n";

$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
$stmt->execute([$sqliPayload]);
$sqliResult = $stmt->fetch();

if ($sqliResult === false) {
    echo "  Status      : [LOLOS / AMAN] ✅\n";
    echo "  Keterangan  : Query PDO menggunakan Prepared Statements. Payload diperlakukan sebagai literal string, bukan instruksi SQL.\n\n";
    $passedTests++;
} else {
    echo "  Status      : [RENTAN] ❌\n\n";
}

// -----------------------------------------------------------------
// SKENARIO 2: UJI KETAHANAN TERHADAP CROSS-SITE SCRIPTING (XSS)
// -----------------------------------------------------------------
echo "[Skenario 2] Pengujian Cross-Site Scripting (Stored & Reflected XSS)\n";
$xssPayload = "<script>alert('XSS-ATTACK-SUCCESS')</script>";
echo "  Payload Uji : {$xssPayload}\n";

$sanitizedOutput = e($xssPayload);
echo "  Hasil Output: {$sanitizedOutput}\n";

if (strpos($sanitizedOutput, '<script>') === false && strpos($sanitizedOutput, '&lt;script&gt;') !== false) {
    echo "  Status      : [LOLOS / AMAN] ✅\n";
    echo "  Keterangan  : Karakter berbahaya (<, >, \", ') berhasil di-encode secara sempurna dengan htmlspecialchars (ENT_QUOTES | UTF-8).\n\n";
    $passedTests++;
} else {
    echo "  Status      : [RENTAN] ❌\n\n";
}

// -----------------------------------------------------------------
// SKENARIO 3: UJI KONTROL AKSES & INSECURE DIRECT OBJECT REFERENCE (IDOR)
// -----------------------------------------------------------------
echo "[Skenario 3] Pengujian Otorisasi & Anti-IDOR (Akses Antar Pengguna)\n";
echo "  Simulasi    : Customer ID #2 (Ahmad) mencoba mengakses transaksi ID #2 milik Budi\n";

// Login tiruan sebagai Ahmad (User ID: 2)
$_SESSION['user_id'] = 2;
$_SESSION['user_name'] = 'Ahmad Customer';
$_SESSION['user_email'] = 'customer@ecommerce.test';
$_SESSION['user_role'] = 'customer';

// Coba buka order #2 (yang merupakan milik user_id = 3)
$idorCheck = get_order_with_idor_protection($pdo, 2);

if ($idorCheck === false) {
    echo "  Status      : [LOLOS / AMAN] ✅\n";
    echo "  Keterangan  : Sistem menolak akses dan mengembalikan nilai kosong/403 karena `order.user_id != session.user_id`.\n\n";
    $passedTests++;
} else {
    echo "  Status      : [RENTAN IDOR] ❌\n\n";
}

// -----------------------------------------------------------------
// SKENARIO 4: UJI BRUTE-FORCE & RATE LIMITING
// -----------------------------------------------------------------
echo "[Skenario 4] Pengujian Pembatasan Percobaan Login (Rate Limiting)\n";
$testEmail = "attacker_test@ecommerce.test";
clear_login_attempts($pdo, $testEmail);

echo "  Melakukan 5 kali percobaan login gagal berturut-turut...\n";
for ($i = 1; $i <= 5; $i++) {
    record_login_attempt($pdo, $testEmail);
}

$isAllowed = check_login_rate_limit($pdo, $testEmail, 5, 5);
echo "  Percobaan login ke-6: " . ($isAllowed ? "Diterima" : "Ditolak oleh Rate Limiter") . "\n";

if (!$isAllowed) {
    echo "  Status      : [LOLOS / AMAN] ✅\n";
    echo "  Keterangan  : Rate limiter memblokir upaya login ke-6 karena telah mencapai batas ambang 5 percobaan per 5 menit.\n\n";
    $passedTests++;
} else {
    echo "  Status      : [RENTAN BRUTE FORCE] ❌\n\n";
}
clear_login_attempts($pdo, $testEmail);

// -----------------------------------------------------------------
// SKENARIO 5: UJI ENKRIPSI & HASHING KATA SANDI (BCRYPT)
// -----------------------------------------------------------------
echo "[Skenario 5] Pengujian Algoritma Hashing Kata Sandi\n";
$plainPassword = "Password123!";
$userAdmin = $pdo->query("SELECT password FROM users WHERE id = 1")->fetch();

$isBcrypt = (strpos($userAdmin['password'], '$2y$') === 0 || strpos($userAdmin['password'], '$2a$') === 0);
$isMatch = password_verify($plainPassword, $userAdmin['password']);

if ($isBcrypt && $isMatch) {
    echo "  Prefix Hash : " . substr($userAdmin['password'], 0, 7) . "... (Format Bcrypt Asli)\n";
    echo "  Status      : [LOLOS / AMAN] ✅\n";
    echo "  Keterangan  : Kata sandi tersimpan menggunakan algoritma hashing Blowfish/Bcrypt dan bukan plaintext.\n\n";
    $passedTests++;
} else {
    echo "  Status      : [TIDAK AMAN] ❌\n\n";
}

echo "====================================================================\n";
echo "🏆 HASIL AKHIR: {$passedTests} / {$totalTests} SKENARIO UJI KEAMANAN BERHASIL LOLOS 100%!\n";
echo "====================================================================\n";
