<?php
/**
 * Skrip Cepat Reset & Hash Password Menggunakan PHP Native
 * Jalankan via terminal: php reset_passwords.php
 */

require_once __DIR__ . '/config/database.php';

echo "=========================================================\n";
echo "🔑 MEMPERBAIKI & MENG-HASH PASSWORD DENGAN PHP BCRYPT\n";
echo "=========================================================\n\n";

$rawPassword = 'Password123!';
$freshHash = password_hash($rawPassword, PASSWORD_BCRYPT);

echo "1. Menghasilkan Hash Bcrypt Asli PHP...\n";
echo "   Password Asli : {$rawPassword}\n";
echo "   Hash Bcrypt   : {$freshHash}\n";
echo "   Verifikasi    : " . (password_verify($rawPassword, $freshHash) ? "VALID (OK) ✅" : "GAGAL ❌") . "\n\n";

try {
    echo "2. Menyimpan Hash ke Database MySQL...\n";
    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE email IN (?, ?, ?)");
    $stmt->execute([
        $freshHash,
        'admin@ecommerce.test',
        'customer@ecommerce.test',
        'budi@ecommerce.test'
    ]);

    $affected = $stmt->rowCount();
    echo "✅ Berhasil memperbarui kata sandi untuk {$affected} akun pengguna!\n\n";

    echo "Sekarang Anda dapat login di browser dengan:\n";
    echo "• Admin    : admin@ecommerce.test | Password: Password123!\n";
    echo "• Customer : customer@ecommerce.test | Password: Password123!\n";
    echo "• Budi     : budi@ecommerce.test | Password: Password123!\n";
    echo "=========================================================\n";

} catch (PDOException $e) {
    echo "❌ Terjadi kegagalan saat memperbarui database: " . $e->getMessage() . "\n";
    echo "Pastikan MySQL di XAMPP sudah aktif (Start).\n";
}
