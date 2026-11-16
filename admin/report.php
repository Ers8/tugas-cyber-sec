<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

require_admin('../index.php');

$statusFilter = $_GET['status'] ?? '';
$period = $_GET['period'] ?? 'all';

// Query dasar dengan LEFT JOIN
$sql = "SELECT o.*, 
               COALESCE(u.name, 'Akun Tamu / Terhapus') AS customer_name, 
               COALESCE(u.email, '-') AS customer_email,
               COALESCE(GROUP_CONCAT(CONCAT(oi.product_name, ' (', oi.quantity, 'x)') SEPARATOR '<br>'), '-') AS items_detail,
               COALESCE(SUM(oi.quantity), 0) AS total_items_qty
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id 
        LEFT JOIN order_items oi ON o.id = oi.order_id
        WHERE 1=1";

$params = [];

if (!empty($statusFilter)) {
    $sql .= " AND o.status = ?";
    $params[] = $statusFilter;
}

if ($period === 'month') {
    $sql .= " AND o.created_at >= DATE_SUB(NOW(), INTERVAL 1 MONTH)";
} elseif ($period === 'week') {
    $sql .= " AND o.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
}

$sql .= " GROUP BY o.id ORDER BY o.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Hitung total ringkasan
$totalOmset = 0;
$totalQty = 0;
$completedCount = 0;

foreach ($orders as $o) {
    if ($o['status'] !== 'cancelled') {
        $totalOmset += (float)$o['total_amount'];
        $totalQty += (int)$o['total_items_qty'];
    }
    if ($o['status'] === 'completed') {
        $completedCount++;
    }
}

$pageTitle = "Laporan Penjualan Lengkap";
require_once __DIR__ . '/header.php';
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4 print:hidden">
    <div>
        <h1 class="text-xl font-bold text-zinc-900">Rekapitulasi Laporan Penjualan</h1>
        <p class="text-xs text-zinc-500 mt-0.5">Laporan komprehensif transaksi pesanan dan rincian produk yang terjual.</p>
    </div>
    
    <div class="flex items-center space-x-2">
        <button onclick="window.print()" class="bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700 text-xs font-medium px-3.5 py-1.5 rounded-lg transition flex items-center space-x-1">
            <span>Cetak / Simpan PDF</span>
        </button>
        <a href="export_csv.php" class="bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium px-3.5 py-1.5 rounded-lg transition">
            Unduh CSV
        </a>
    </div>
</div>

<!-- Header Cetak Print Only -->
<div class="hidden print:block mb-6 border-b border-zinc-200 pb-4">
    <h2 class="text-lg font-bold text-zinc-900">SecureStore - Laporan Penjualan Resmi</h2>
    <p class="text-xs text-zinc-500">Dicetak pada: <?= date('d F Y, H:i') ?> WIB | Oleh: <?= e(auth_user()['name']) ?></p>
</div>

<!-- RINGKASAN METRIK LAPORAN -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-4 rounded-xl border border-zinc-200">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Total Pendapatan</span>
        <span class="text-lg font-bold text-zinc-900">Rp <?= number_format($totalOmset, 0, ',', '.') ?></span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-zinc-200">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Total Transaksi</span>
        <span class="text-lg font-bold text-zinc-900"><?= count($orders) ?> Pesanan</span>
        <span class="text-[10px] text-zinc-400 block mt-0.5"><?= $completedCount ?> pesanan telah selesai</span>
    </div>
    <div class="bg-white p-4 rounded-xl border border-zinc-200">
        <span class="text-[10px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Total Barang Terjual</span>
        <span class="text-lg font-bold text-zinc-900"><?= $totalQty ?> Unit</span>
    </div>
</div>

<!-- FILTER PERIODE (Print Hidden) -->
<div class="mb-5 flex flex-wrap items-center justify-between gap-3 print:hidden text-xs">
    <div class="flex gap-1.5">
        <a href="report.php" class="px-3 py-1 rounded-lg font-medium <?= $period === 'all' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">Semua Waktu</a>
        <a href="report.php?period=month" class="px-3 py-1 rounded-lg font-medium <?= $period === 'month' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">30 Hari Terakhir</a>
        <a href="report.php?period=week" class="px-3 py-1 rounded-lg font-medium <?= $period === 'week' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">7 Hari Terakhir</a>
    </div>

    <div class="text-zinc-500 text-[11px]">
        Menampilkan <strong><?= count($orders) ?></strong> data transaksi
    </div>
</div>

<!-- TABEL LAPORAN LENGKAP -->
<div class="bg-white rounded-xl border border-zinc-200 overflow-hidden text-xs">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-zinc-600">
            <thead class="bg-zinc-50 text-zinc-400 uppercase font-bold text-[10px] border-b border-zinc-200">
                <tr>
                    <th class="py-2.5 px-3">No</th>
                    <th class="py-2.5 px-3">No. Pesanan</th>
                    <th class="py-2.5 px-3">Tanggal</th>
                    <th class="py-2.5 px-3">Pelanggan</th>
                    <th class="py-2.5 px-4">Rincian Produk</th>
                    <th class="py-2.5 px-3 text-right">Total Transaksi</th>
                    <th class="py-2.5 px-3 text-center">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="py-8 text-center text-zinc-400">Belum ada catatan transaksi pada periode ini.</td></tr>
                <?php else: ?>
                    <?php 
                    $no = 1;
                    foreach ($orders as $o): 
                        $statusBadges = [
                            'pending'    => 'bg-amber-50 text-amber-800 border-amber-200',
                            'processing' => 'bg-blue-50 text-blue-800 border-blue-200',
                            'completed'  => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            'cancelled'  => 'bg-rose-50 text-rose-800 border-rose-200',
                        ];
                    ?>
                        <tr class="hover:bg-zinc-50/50">
                            <td class="py-3 px-3 text-zinc-400"><?= $no++ ?></td>
                            <td class="py-3 px-3 font-mono font-medium text-zinc-900"><?= e($o['order_number']) ?></td>
                            <td class="py-3 px-3 text-[11px] text-zinc-500"><?= date('d/m/Y H:i', strtotime($o['created_at'])) ?></td>
                            <td class="py-3 px-3">
                                <span class="font-medium text-zinc-900 block"><?= e($o['customer_name']) ?></span>
                                <span class="text-[10px] text-zinc-400"><?= e($o['customer_email']) ?></span>
                            </td>
                            <td class="py-3 px-4 text-[11px] leading-relaxed text-zinc-700">
                                <?= $o['items_detail'] ?>
                            </td>
                            <td class="py-3 px-3 text-right font-medium text-zinc-900">
                                Rp <?= number_format($o['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium border <?= $statusBadges[$o['status']] ?? 'bg-zinc-100' ?>">
                                    <?= strtoupper(e($o['status'])) ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="bg-zinc-50 border-t border-zinc-200 font-bold text-zinc-900">
                <tr>
                    <td colspan="5" class="py-3 px-3 text-right">Total Akumulasi :</td>
                    <td class="py-3 px-3 text-right text-sm">Rp <?= number_format($totalOmset, 0, ',', '.') ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
