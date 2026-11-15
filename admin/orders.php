<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

// Handle Perubahan Status Pesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token CSRF tidak valid!');
        header("Location: orders.php");
        exit;
    }

    $orderId = (int)($_POST['order_id'] ?? 0);
    $newStatus = $_POST['status'] ?? '';
    $allowedStatuses = ['pending', 'processing', 'completed', 'cancelled'];

    if ($orderId > 0 && in_array($newStatus, $allowedStatuses, true)) {
        $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $orderId]);
        set_flash('success', "Status pesanan #{$orderId} berhasil diubah menjadi: " . strtoupper($newStatus));
    } else {
        set_flash('error', 'Data status pesanan tidak valid.');
    }

    header("Location: orders.php");
    exit;
}

$statusFilter = $_GET['status'] ?? '';

$query = "SELECT o.*, u.name as customer_name, u.email as customer_email 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE 1=1";
$params = [];

if (!empty($statusFilter)) {
    $query .= " AND o.status = ?";
    $params[] = $statusFilter;
}

$query .= " ORDER BY o.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$pageTitle = "Kelola Seluruh Pesanan";
require_once __DIR__ . '/header.php';
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-gray-900">Kelola Seluruh Pesanan Pelanggan</h1>
        <p class="text-sm text-gray-500">Pantau dan ubah status pengiriman pesanan pembeli.</p>
    </div>
    
    <!-- Filter Status -->
    <div class="flex gap-2 text-xs">
        <a href="orders.php" class="px-3 py-1.5 rounded-lg font-semibold <?= empty($statusFilter) ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border' ?>">Semua</a>
        <a href="orders.php?status=pending" class="px-3 py-1.5 rounded-lg font-semibold <?= $statusFilter === 'pending' ? 'bg-amber-500 text-white' : 'bg-white text-gray-700 border' ?>">Pending</a>
        <a href="orders.php?status=processing" class="px-3 py-1.5 rounded-lg font-semibold <?= $statusFilter === 'processing' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border' ?>">Diproses</a>
        <a href="orders.php?status=completed" class="px-3 py-1.5 rounded-lg font-semibold <?= $statusFilter === 'completed' ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700 border' ?>">Selesai</a>
        <a href="orders.php?status=cancelled" class="px-3 py-1.5 rounded-lg font-semibold <?= $statusFilter === 'cancelled' ? 'bg-rose-600 text-white' : 'bg-white text-gray-700 border' ?>">Batal</a>
    </div>
</div>

<div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-gray-600">
            <thead class="bg-gray-50 text-gray-400 uppercase font-bold text-[10px] border-b border-gray-100">
                <tr>
                    <th class="py-3.5 px-4">No. Pesanan</th>
                    <th class="py-3.5 px-4">Customer</th>
                    <th class="py-3.5 px-4">Tanggal</th>
                    <th class="py-3.5 px-4 text-right">Total Transaksi</th>
                    <th class="py-3.5 px-4 text-center">Status Saat Ini</th>
                    <th class="py-3.5 px-4 text-center">Ubah Status</th>
                    <th class="py-3.5 px-4 text-center">Faktur</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="py-8 text-center text-gray-400">Tidak ada data pesanan.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): 
                        $statusBadges = [
                            'pending'    => 'bg-amber-100 text-amber-800',
                            'processing' => 'bg-blue-100 text-blue-800',
                            'completed'  => 'bg-emerald-100 text-emerald-800',
                            'cancelled'  => 'bg-rose-100 text-rose-800',
                        ];
                    ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-3 px-4 font-mono font-bold text-indigo-900"><?= e($o['order_number']) ?></td>
                            <td class="py-3 px-4">
                                <span class="font-bold text-gray-800 block"><?= e($o['customer_name']) ?></span>
                                <span class="text-[10px] text-gray-400"><?= e($o['customer_email']) ?></span>
                            </td>
                            <td class="py-3 px-4 text-gray-500 text-[11px]">
                                <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-gray-900">
                                Rp <?= number_format($o['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $statusBadges[$o['status']] ?? 'bg-gray-100' ?>">
                                    <?= strtoupper(e($o['status'])) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <form action="orders.php" method="POST" class="inline-flex items-center space-x-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" class="text-[11px] px-2 py-1 border border-gray-200 rounded-lg bg-gray-50 focus:ring-1 focus:ring-indigo-500">
                                        <option value="pending" <?= $o['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="processing" <?= $o['status'] === 'processing' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="completed" <?= $o['status'] === 'completed' ? 'selected' : '' ?>>Selesai</option>
                                        <option value="cancelled" <?= $o['status'] === 'cancelled' ? 'selected' : '' ?>>Batal</option>
                                    </select>
                                    <button type="submit" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 px-2 py-1 rounded text-[11px] font-semibold">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <a href="../order_detail.php?id=<?= $o['id'] ?>" class="text-indigo-600 hover:text-indigo-800 font-semibold text-xs">
                                    Lihat Detail &rarr;
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
