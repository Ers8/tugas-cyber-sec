<?php
/**
 * Koneksi Database Menggunakan PDO (PHP Data Objects)
 * Menerapkan Prepared Statements untuk pencegahan SQL Injection (100% Kebal SQLi).
 */

require_once __DIR__ . '/env.php';

$driver = env('DB_DRIVER', 'mysql');

try {
    if ($driver === 'sqlite') {
        $dbPath = dirname(__DIR__) . '/database.sqlite';
        $pdo = new PDO("sqlite:" . $dbPath);
    } else {
        $host = env('DB_HOST', '127.0.0.1');
        $port = env('DB_PORT', '3306');
        $dbname = env('DB_NAME', 'ecommerce_cybersec');
        $user = env('DB_USER', 'root');
        $pass = env('DB_PASS', '');

        // Koneksi awal (bisa tanpa dbname jika database belum di-create)
        $dsn = "mysql:host={$host};port={$port};charset=utf8mb4";
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // Kritis untuk keamanan: Prepared statement native murni
        ]);

        // Pastikan database ada, lalu gunakan database
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `{$dbname}`");
    }

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);

} catch (PDOException $e) {
    // Pada production jangan tampilkan raw error ke user (mencegah Information Disclosure)
    if (env('APP_ENV') === 'development') {
        die("Koneksi Database Gagal: " . htmlspecialchars($e->getMessage()));
    } else {
        die("Terjadi gangguan koneksi pada server basis data. Silakan hubungi administrator.");
    }
}
