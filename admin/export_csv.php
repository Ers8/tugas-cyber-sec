<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

// Wajib Hak Akses Administrator
require_admin('../index.php');

$filename = "laporan_penjualan_" . date('Ymd_His') . ".csv";

// Atur HTTP Headers untuk unduhan file CSV secara aman
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// Buka output stream PHP
$output = fopen('php://output', 'w');

// Tulis UTF-8 BOM agar terbaca sempurna di Microsoft Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Kolom CSV
fputcsv($output, [
    'No',
    'Nomor Pesanan',
    'Tanggal Transaksi',
    'Nama Pelanggan',
    'Email Pelanggan',
    'Total Pembayaran (Rp)',
    'Status Pesanan',
    'Alamat Pengiriman',
    'Catatan Khusus'
]);

// Ambil seluruh data transaksi pesanan
$stmt = $pdo->query("SELECT o.*, u.name as customer_name, u.email as customer_email 
                     FROM orders o 
                     JOIN users u ON o.user_id = u.id 
                     ORDER BY o.id DESC");
$orders = $stmt->fetchAll();

$no = 1;
foreach ($orders as $o) {
    fputcsv($output, [
        $no++,
        $o['order_number'],
        $o['created_at'],
        $o['customer_name'],
        $o['customer_email'],
        number_format($o['total_amount'], 2, '.', ''),
        strtoupper($o['status']),
        $o['shipping_address'],
        $o['notes'] ?? '-'
    ]);
}

fclose($output);
exit;
