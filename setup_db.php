<?php
/**
 * Skrip Inisialisasi Database Otomatis
 * Jalankan via terminal: php setup_db.php
 * Skrip ini akan membuat tabel dan menyuntikkan data awal (Seed Data).
 */

require_once __DIR__ . '/config/database.php';

echo "=========================================================\n";
echo "🛠️  MEMULAI INISIALISASI DATABASE E-COMMERCE CYBER SECURITY\n";
echo "=========================================================\n\n";

$schemaFile = __DIR__ . '/sql/schema.sql';

if (!file_exists($schemaFile)) {
    die("❌ File sql/schema.sql tidak ditemukan!\n");
}

$sql = file_get_contents($schemaFile);

try {
    // Jalankan skema SQL
    $pdo->exec($sql);
    echo "✅ Berhasil mengeksekusi skrip skema database sql/schema.sql!\n\n";

    echo "📊 Verifikasi Data Awal:\n";
    $usersCount = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $prodCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
    $ordersCount = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();

    echo "- Total Pengguna : {$usersCount} akun\n";
    echo "- Total Produk   : {$prodCount} item\n";
    echo "- Total Pesanan  : {$ordersCount} transaksi\n\n";

    echo "🔑 Akun Pengujian Siap Digunakan:\n";
    echo "1. Admin    : admin@ecommerce.test | Password: Password123!\n";
    echo "2. Customer : customer@ecommerce.test | Password: Password123!\n";
    echo "3. Budi     : budi@ecommerce.test | Password: Password123! (Uji IDOR)\n\n";
    echo "=========================================================\n";
    echo "🚀 SETUP SELESAI! Anda bisa menjalankan server dengan:\n";
    echo "   php -S localhost:8000\n";
    echo "=========================================================\n";

} catch (PDOException $e) {
    echo "❌ Terjadi kegagalan saat inisialisasi: " . $e->getMessage() . "\n";
    echo "Pastikan service MySQL di XAMPP Control Panel sudah dalam keadaan 'Start' (Hijau).\n";
}
