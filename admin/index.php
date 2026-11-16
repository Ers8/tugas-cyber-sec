<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

$pageTitle = "Dashboard";
require_once __DIR__ . '/header.php';

// 1. Hitung Total Omset Penjualan
$revenueStmt = $pdo->query("SELECT SUM(total_amount) AS total_revenue FROM orders WHERE status != 'cancelled'");
$totalRevenue = $revenueStmt->fetch()['total_revenue'] ?? 0;

// 2. Hitung Total Pesanan & Status
$ordersCountStmt = $pdo->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_orders,
    SUM(CASE WHEN status = 'processing' THEN 1 ELSE 0 END) as processing_orders,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_orders
    FROM orders");
$orderStats = $ordersCountStmt->fetch();

// 3. Hitung Total Produk & User
$productsCount = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$usersCount = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

// 4. Ambil 5 Pesanan Terbaru
$recentOrdersStmt = $pdo->query("SELECT o.*, u.name as customer_name, u.email as customer_email 
                                 FROM orders o 
                                 JOIN users u ON o.user_id = u.id 
                                 ORDER BY o.id DESC LIMIT 5");
$recentOrders = $recentOrdersStmt->fetchAll();

// 5. Produk Stok Rendah
$lowStockStmt = $pdo->query("SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC");
$lowStockProducts = $lowStockStmt->fetchAll();
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-zinc-900">Ringkasan Sistem & Laporan</h1>
        <p class="text-xs text-zinc-500 mt-0.5">Pantauan data transaksi, performa katalog, dan pengguna.</p>
    </div>
    <div class="flex items-center space-x-2">
        <a href="export_csv.php" class="bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700 text-xs font-medium px-3 py-1.5 rounded-lg transition">
            Unduh CSV
        </a>
        <a href="product_add.php" class="bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium px-3.5 py-1.5 rounded-lg transition">
            Tambah Produk
        </a>
    </div>
</div>

<!-- STATISTIK KARTU BERSIH -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    
    <!-- Total Pendapatan -->
    <div class="bg-white p-5 rounded-xl border border-zinc-200">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Total Omset</span>
        <div class="text-xl font-bold text-zinc-900">
            Rp <?= number_format($totalRevenue, 0, ',', '.') ?>
        </div>
        <span class="text-[10px] text-zinc-400 mt-1 block">Pesanan aktif sah</span>
    </div>

    <!-- Total Pesanan -->
    <div class="bg-white p-5 rounded-xl border border-zinc-200">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Total Transaksi</span>
        <div class="text-xl font-bold text-zinc-900">
            <?= (int)$orderStats['total_orders'] ?> Pesanan
        </div>
        <span class="text-[10px] text-zinc-400 mt-1 block"><?= (int)$orderStats['completed_orders'] ?> selesai &bull; <?= (int)$orderStats['pending_orders'] ?> pending</span>
    </div>

    <!-- Total Produk -->
    <div class="bg-white p-5 rounded-xl border border-zinc-200">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Katalog Produk</span>
        <div class="text-xl font-bold text-zinc-900">
            <?= (int)$productsCount ?> Item
        </div>
        <a href="products.php" class="text-[10px] text-zinc-500 hover:text-zinc-800 underline mt-1 block">Kelola produk &rarr;</a>
    </div>

    <!-- Total Pelanggan -->
    <div class="bg-white p-5 rounded-xl border border-zinc-200">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Pelanggan</span>
        <div class="text-xl font-bold text-zinc-900">
            <?= (int)$usersCount ?> Akun
        </div>
        <span class="text-[10px] text-zinc-400 mt-1 block">Role customer</span>
    </div>

</div>

<!-- DUA KOLOM: PESANAN TERBARU & PERINGATAN STOK -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    
    <!-- 5 Pesanan Terbaru -->
    <div class="lg:col-span-2 bg-white rounded-xl border border-zinc-200 overflow-hidden">
        <div class="p-4 border-b border-zinc-100 flex items-center justify-between">
            <span class="font-semibold text-zinc-900 text-xs">Transaksi Pesanan Terbaru</span>
            <a href="orders.php" class="text-[11px] text-zinc-500 hover:text-zinc-900">Lihat Semua &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-zinc-600">
                <thead class="bg-zinc-50 text-zinc-400 uppercase font-bold text-[10px] border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5 px-3">No. Pesanan</th>
                        <th class="py-2.5 px-3">Customer</th>
                        <th class="py-2.5 px-3 text-right">Total</th>
                        <th class="py-2.5 px-3 text-center">Status</th>
                        <th class="py-2.5 px-3 text-center">Faktur</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="5" class="py-6 text-center text-zinc-400 text-xs">Belum ada transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ro): 
                            $statusBadges = [
                                'pending'    => 'bg-amber-50 text-amber-800 border-amber-200',
                                'processing' => 'bg-blue-50 text-blue-800 border-blue-200',
                                'completed'  => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'cancelled'  => 'bg-rose-50 text-rose-800 border-rose-200',
                            ];
                        ?>
                            <tr class="hover:bg-zinc-50/50">
                                <td class="py-3 px-3 font-mono font-medium text-zinc-900"><?= e($ro['order_number']) ?></td>
                                <td class="py-3 px-3">
                                    <span class="font-medium text-zinc-900"><?= e($ro['customer_name']) ?></span>
                                    <span class="block text-[10px] text-zinc-400"><?= e($ro['customer_email']) ?></span>
                                </td>
                                <td class="py-3 px-3 text-right font-medium text-zinc-900">Rp <?= number_format($ro['total_amount'], 0, ',', '.') ?></td>
                                <td class="py-3 px-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-medium border <?= $statusBadges[$ro['status']] ?? 'bg-zinc-100' ?>">
                                        <?= strtoupper(e($ro['status'])) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-center">
                                    <a href="../order_detail.php?id=<?= $ro['id'] ?>" class="text-zinc-600 hover:text-zinc-900 underline text-[11px]">
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Peringatan Stok Menipis -->
    <div class="bg-white rounded-xl border border-zinc-200 p-4 h-fit text-xs">
        <div class="flex items-center justify-between pb-2 mb-3 border-b border-zinc-100">
            <span class="font-semibold text-zinc-900">Stok Menipis (&le; 5 unit)</span>
            <span class="text-[10px] bg-zinc-100 text-zinc-700 font-medium px-2 py-0.5 rounded"><?= count($lowStockProducts) ?></span>
        </div>

        <?php if (empty($lowStockProducts)): ?>
            <p class="text-zinc-400 text-center py-4 text-xs">Seluruh stok produk mencukupi.</p>
        <?php else: ?>
            <div class="divide-y divide-zinc-100 text-xs">
                <?php foreach ($lowStockProducts as $lp): ?>
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-medium text-zinc-900"><?= e($lp['name']) ?></p>
                            <span class="text-zinc-400 text-[10px]">Rp <?= number_format($lp['price'], 0, ',', '.') ?></span>
                        </div>
                        <div class="text-right">
                            <span class="text-[11px] font-medium <?= $lp['stock'] == 0 ? 'text-rose-600' : 'text-amber-700' ?>">
                                <?= $lp['stock'] ?> unit
                            </span>
                            <a href="product_edit.php?id=<?= $lp['id'] ?>" class="block text-[10px] text-zinc-500 hover:text-zinc-900 underline mt-0.5">Ubah</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
