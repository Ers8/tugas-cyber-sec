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

// Tulis UTF-8 BOM agar aksen dan karakter terbaca sempurna di Microsoft Excel
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Header Kolom Lengkap & Rapi
fputcsv($output, [
    'No',
    'Nomor Pesanan',
    'Tanggal Transaksi',
    'Nama Pelanggan',
    'Email Pelanggan',
    'Rincian Produk Dipesan',
    'Total Jumlah Barang',
    'Total Pembayaran (Rp)',
    'Status Pesanan',
    'Alamat Pengiriman',
    'Catatan'
]);

// Query Menggunakan LEFT JOIN agar tidak ada data pesanan yang hilang
// Ditambah GROUP_CONCAT untuk mengambil rincian nama produk dan jumlah per pesanan
$query = "SELECT o.*, 
                 COALESCE(u.name, 'Akun Tamu / Terhapus') AS customer_name, 
                 COALESCE(u.email, '-') AS customer_email,
                 COALESCE(GROUP_CONCAT(CONCAT(oi.product_name, ' (', oi.quantity, 'x)') SEPARATOR '; '), 'Tidak ada rincian item') AS items_detail,
                 COALESCE(SUM(oi.quantity), 0) AS total_items_qty
          FROM orders o 
          LEFT JOIN users u ON o.user_id = u.id 
          LEFT JOIN order_items oi ON o.id = oi.order_id
          GROUP BY o.id
          ORDER BY o.id DESC";

$stmt = $pdo->query($query);
$orders = $stmt->fetchAll();

$no = 1;
foreach ($orders as $o) {
    // Bersihkan karakter baris baru (\r, \n) agar data alamat tidak merusak baris tabel di Excel
    $cleanAddress = trim(preg_replace('/\s+/', ' ', $o['shipping_address'] ?? ''));
    $cleanNotes = trim(preg_replace('/\s+/', ' ', $o['notes'] ?? ''));
    if (empty($cleanNotes)) {
        $cleanNotes = '-';
    }

    fputcsv($output, [
        $no++,
        $o['order_number'],
        date('d/m/Y H:i', strtotime($o['created_at'])),
        $o['customer_name'],
        $o['customer_email'],
        $o['items_detail'],
        $o['total_items_qty'],
        (int)$o['total_amount'],
        strtoupper($o['status']),
        $cleanAddress,
        $cleanNotes
    ]);
}

fclose($output);
exit;
