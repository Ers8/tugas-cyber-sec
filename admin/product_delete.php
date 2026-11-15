<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

require_admin('../index.php');

// HANYA TERIMA METHOD POST (Mencegah serangan CSRF via link GET)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die("Metode HTTP tidak diizinkan. Penghapusan data harus melalui metode POST dengan CSRF Token.");
}

// Verifikasi CSRF Token
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    set_flash('error', 'Token keamanan CSRF tidak valid. Tindakan dibatalkan!');
    header("Location: products.php");
    exit;
}

$id = (int)($_POST['id'] ?? 0);

if ($id > 0) {
    // Prepared Statement (Anti SQL Injection)
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    set_flash('success', 'Produk berhasil dihapus dari katalog.');
} else {
    set_flash('error', 'ID produk tidak valid.');
}

header("Location: products.php");
exit;
