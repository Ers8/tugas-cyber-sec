<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

require_login('login.php');

$currentUser = auth_user();

// Query hanya mengambil pesanan milik user yang sedang login (IDOR Protection)
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$currentUser['id']]);
$orders = $stmt->fetchAll();

$pageTitle = "Riwayat Pesanan Saya";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-black text-gray-900">Riwayat Pesanan Saya</h1>
            <p class="text-sm text-gray-500">Daftar seluruh transaksi belanja atas nama akun Anda.</p>
        </div>
        <a href="index.php" class="bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-bold px-4 py-2.5 rounded-xl transition">
            + Belanja Lagi
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-3xl p-12 text-center border border-gray-100 shadow-sm">
            <div class="text-6xl mb-4">📦</div>
            <h3 class="text-lg font-bold text-gray-800 mb-2">Belum Ada Riwayat Pesanan</h3>
            <p class="text-sm text-gray-500 mb-6">Anda belum pernah melakukan transaksi pembelian di SecureShop.</p>
            <a href="index.php" class="inline-flex items-center space-x-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-xl shadow transition text-sm">
                <span>Mulai Belanja</span>
                <span>&rarr;</span>
            </a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50 text-gray-400 uppercase text-[11px] font-bold border-b border-gray-100">
                        <tr>
                            <th class="py-4 px-6">No. Pesanan</th>
                            <th class="py-4 px-4">Tanggal</th>
                            <th class="py-4 px-4">Status</th>
                            <th class="py-4 px-6 text-right">Total Transaksi</th>
                            <th class="py-4 px-6 text-center">Faktur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($orders as $o): 
                            $statusBadges = [
                                'pending'    => 'bg-amber-100 text-amber-800 border-amber-200',
                                'processing' => 'bg-blue-100 text-blue-800 border-blue-200',
                                'completed'  => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                'cancelled'  => 'bg-rose-100 text-rose-800 border-rose-200',
                            ];
                            $badge = $statusBadges[$o['status']] ?? 'bg-gray-100 text-gray-800';
                        ?>
                            <tr class="hover:bg-gray-50/50 transition">
                                <td class="py-4 px-6 font-mono font-bold text-indigo-900">
                                    <?= e($o['order_number']) ?>
                                </td>
                                <td class="py-4 px-4 text-xs text-gray-500">
                                    <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                                </td>
                                <td class="py-4 px-4">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border <?= $badge ?>">
                                        <?= ucfirst(e($o['status'])) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-right font-bold text-gray-900">
                                    Rp <?= number_format($o['total_amount'], 0, ',', '.') ?>
                                </td>
                                <td class="py-4 px-6 text-center">
                                    <a href="order_detail.php?id=<?= $o['id'] ?>" 
                                       class="inline-block bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold px-3 py-1.5 rounded-lg transition">
                                        Lihat Rincian &rarr;
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
