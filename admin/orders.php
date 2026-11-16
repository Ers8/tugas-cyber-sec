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
        set_flash('success', "Status pesanan #{$orderId} diubah menjadi: " . strtoupper($newStatus));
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

$pageTitle = "Kelola Pesanan";
require_once __DIR__ . '/header.php';
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-zinc-900">Kelola Pesanan</h1>
        <p class="text-xs text-zinc-500 mt-0.5">Pantau status transaksi pelanggan dan update progres pengiriman.</p>
    </div>
    
    <!-- Filter Status Bersih -->
    <div class="flex gap-1.5 text-xs">
        <a href="orders.php" class="px-2.5 py-1 rounded-lg font-medium transition <?= empty($statusFilter) ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">Semua</a>
        <a href="orders.php?status=pending" class="px-2.5 py-1 rounded-lg font-medium transition <?= $statusFilter === 'pending' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">Pending</a>
        <a href="orders.php?status=processing" class="px-2.5 py-1 rounded-lg font-medium transition <?= $statusFilter === 'processing' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">Diproses</a>
        <a href="orders.php?status=completed" class="px-2.5 py-1 rounded-lg font-medium transition <?= $statusFilter === 'completed' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">Selesai</a>
        <a href="orders.php?status=cancelled" class="px-2.5 py-1 rounded-lg font-medium transition <?= $statusFilter === 'cancelled' ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-50' ?>">Batal</a>
    </div>
</div>

<div class="bg-white rounded-xl border border-zinc-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-zinc-600">
            <thead class="bg-zinc-50 text-zinc-400 uppercase font-bold text-[10px] border-b border-zinc-200">
                <tr>
                    <th class="py-2.5 px-3">No. Pesanan</th>
                    <th class="py-2.5 px-3">Customer</th>
                    <th class="py-2.5 px-3">Tanggal</th>
                    <th class="py-2.5 px-3 text-right">Total</th>
                    <th class="py-2.5 px-3 text-center">Status</th>
                    <th class="py-2.5 px-3 text-center">Ubah Status</th>
                    <th class="py-2.5 px-3 text-center">Faktur</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                <?php if (empty($orders)): ?>
                    <tr><td colspan="7" class="py-8 text-center text-zinc-400">Tidak ada data pesanan.</td></tr>
                <?php else: ?>
                    <?php foreach ($orders as $o): 
                        $statusBadges = [
                            'pending'    => 'bg-amber-50 text-amber-800 border-amber-200',
                            'processing' => 'bg-blue-50 text-blue-800 border-blue-200',
                            'completed'  => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                            'cancelled'  => 'bg-rose-50 text-rose-800 border-rose-200',
                        ];
                    ?>
                        <tr class="hover:bg-zinc-50/50 transition">
                            <td class="py-3 px-3 font-mono font-medium text-zinc-900"><?= e($o['order_number']) ?></td>
                            <td class="py-3 px-3">
                                <span class="font-medium text-zinc-900 block"><?= e($o['customer_name']) ?></span>
                                <span class="text-[10px] text-zinc-400"><?= e($o['customer_email']) ?></span>
                            </td>
                            <td class="py-3 px-3 text-zinc-500 text-[11px]">
                                <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                            </td>
                            <td class="py-3 px-3 text-right font-medium text-zinc-900">
                                Rp <?= number_format($o['total_amount'], 0, ',', '.') ?>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium border <?= $statusBadges[$o['status']] ?? 'bg-zinc-100' ?>">
                                    <?= strtoupper(e($o['status'])) ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <form action="orders.php" method="POST" class="inline-flex items-center space-x-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="update_status">
                                    <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                    <select name="status" class="text-[11px] px-2 py-1 border border-zinc-200 rounded-md bg-zinc-50 focus:outline-none focus:ring-1 focus:ring-zinc-900">
                                        <option value="pending" <?= $o['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                        <option value="processing" <?= $o['status'] === 'processing' ? 'selected' : '' ?>>Diproses</option>
                                        <option value="completed" <?= $o['status'] === 'completed' ? 'selected' : '' ?>>Selesai</option>
                                        <option value="cancelled" <?= $o['status'] === 'cancelled' ? 'selected' : '' ?>>Batal</option>
                                    </select>
                                    <button type="submit" class="bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700 px-2 py-1 rounded-md text-[11px] font-medium">
                                        Simpan
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <a href="../order_detail.php?id=<?= $o['id'] ?>" class="text-zinc-600 hover:text-zinc-900 underline text-[11px]">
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

<?php require_once __DIR__ . '/footer.php'; ?>
