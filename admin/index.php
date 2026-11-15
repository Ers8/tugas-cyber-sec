<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

$pageTitle = "Dashboard Laporan Penjualan";
require_once __DIR__ . '/header.php';

// 1. Hitung Total Omset Penjualan (Hanya yang statusnya bukan 'cancelled')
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

// 5. Produk Stok Rendah (Warning)
$lowStockStmt = $pdo->query("SELECT * FROM products WHERE stock <= 5 ORDER BY stock ASC");
$lowStockProducts = $lowStockStmt->fetchAll();
?>

<div class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-gray-900">Dashboard Laporan & Statistik</h1>
        <p class="text-sm text-gray-500">Rekapitulasi penjualan, stok produk, dan pemantauan sistem toko.</p>
    </div>
    <div class="flex items-center space-x-3">
        <a href="export_csv.php" class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition flex items-center space-x-1.5">
            <span>📥</span>
            <span>Ekspor Rekap Laporan Penjualan (CSV)</span>
        </a>
        <a href="product_add.php" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition flex items-center space-x-1">
            <span>+</span>
            <span>Tambah Produk Baru</span>
        </a>
    </div>
</div>

<!-- STATISTIK KARTU -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
    
    <!-- Total Pendapatan -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Omset Penjualan</span>
            <div class="text-2xl font-black text-indigo-700 mt-1">
                Rp <?= number_format($totalRevenue, 0, ',', '.') ?>
            </div>
            <span class="text-[11px] text-emerald-600 font-semibold">Aktif dari pesanan sah</span>
        </div>
        <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-2xl">
            💰
        </div>
    </div>

    <!-- Total Pesanan -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Total Transaksi</span>
            <div class="text-2xl font-black text-gray-900 mt-1">
                <?= (int)$orderStats['total_orders'] ?> Pesanan
            </div>
            <span class="text-[11px] text-amber-600 font-semibold"><?= (int)$orderStats['pending_orders'] ?> Pending &bull; <?= (int)$orderStats['completed_orders'] ?> Selesai</span>
        </div>
        <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-2xl">
            📦
        </div>
    </div>

    <!-- Total Produk -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Katalog Produk</span>
            <div class="text-2xl font-black text-gray-900 mt-1">
                <?= (int)$productsCount ?> Item
            </div>
            <a href="products.php" class="text-[11px] text-indigo-600 font-semibold hover:underline">Kelola Katalog &rarr;</a>
        </div>
        <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-2xl">
            🛍️
        </div>
    </div>

    <!-- Total Pelanggan -->
    <div class="bg-white p-6 rounded-2xl border border-gray-200/80 shadow-sm flex items-center justify-between">
        <div>
            <span class="text-xs font-bold uppercase tracking-wider text-gray-400">Pelanggan Terdaftar</span>
            <div class="text-2xl font-black text-gray-900 mt-1">
                <?= (int)$usersCount ?> Akun
            </div>
            <span class="text-[11px] text-gray-400">Role customer aktif</span>
        </div>
        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-2xl">
            👥
        </div>
    </div>

</div>

<!-- DUA KOLOM: PESANAN TERBARU & PERINGATAN STOK -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- 5 Pesanan Terbaru -->
    <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-gray-100 flex items-center justify-between">
            <h3 class="font-bold text-gray-900 text-sm">📋 Transaksi Pesanan Terbaru</h3>
            <a href="orders.php" class="text-xs text-indigo-600 font-semibold hover:underline">Lihat Semua &rarr;</a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-gray-600">
                <thead class="bg-gray-50 text-gray-400 uppercase font-bold text-[10px] border-b border-gray-100">
                    <tr>
                        <th class="py-3 px-4">No. Pesanan</th>
                        <th class="py-3 px-4">Customer</th>
                        <th class="py-3 px-4 text-right">Total</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($recentOrders)): ?>
                        <tr><td colspan="5" class="py-6 text-center text-gray-400">Belum ada transaksi.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentOrders as $ro): 
                            $statusBadges = [
                                'pending'    => 'bg-amber-100 text-amber-800',
                                'processing' => 'bg-blue-100 text-blue-800',
                                'completed'  => 'bg-emerald-100 text-emerald-800',
                                'cancelled'  => 'bg-rose-100 text-rose-800',
                            ];
                        ?>
                            <tr class="hover:bg-gray-50/50">
                                <td class="py-3 px-4 font-mono font-bold text-indigo-900"><?= e($ro['order_number']) ?></td>
                                <td class="py-3 px-4">
                                    <span class="font-semibold text-gray-800"><?= e($ro['customer_name']) ?></span>
                                    <span class="block text-[10px] text-gray-400"><?= e($ro['customer_email']) ?></span>
                                </td>
                                <td class="py-3 px-4 text-right font-bold text-gray-900">Rp <?= number_format($ro['total_amount'], 0, ',', '.') ?></td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $statusBadges[$ro['status']] ?? 'bg-gray-100' ?>">
                                        <?= strtoupper(e($ro['status'])) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <a href="../order_detail.php?id=<?= $ro['id'] ?>" class="text-indigo-600 hover:text-indigo-900 font-semibold">
                                        Faktur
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
    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-5 h-fit">
        <h3 class="font-bold text-gray-900 text-sm mb-4 pb-2 border-b border-gray-100 flex items-center justify-between">
            <span>⚠️ Stok Menipis (&le; 5 pcs)</span>
            <span class="text-xs bg-rose-100 text-rose-800 font-bold px-2 py-0.5 rounded-full"><?= count($lowStockProducts) ?></span>
        </h3>

        <?php if (empty($lowStockProducts)): ?>
            <p class="text-xs text-gray-400 text-center py-4">Semua stok produk dalam kondisi aman.</p>
        <?php else: ?>
            <div class="divide-y divide-gray-100 text-xs">
                <?php foreach ($lowStockProducts as $lp): ?>
                    <div class="py-2.5 flex items-center justify-between">
                        <div>
                            <p class="font-bold text-gray-800"><?= e($lp['name']) ?></p>
                            <span class="text-gray-400 text-[10px]">Rp <?= number_format($lp['price'], 0, ',', '.') ?></span>
                        </div>
                        <div class="text-right">
                            <span class="inline-block px-2 py-0.5 rounded font-bold <?= $lp['stock'] == 0 ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800' ?>">
                                <?= $lp['stock'] ?> pcs
                            </span>
                            <a href="product_edit.php?id=<?= $lp['id'] ?>" class="block text-[10px] text-indigo-600 hover:underline mt-1">Tambah Stok</a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php require_once __DIR__ . '/footer.php'; ?>
