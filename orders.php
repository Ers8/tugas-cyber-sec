<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

require_login('login.php');

$currentUser = auth_user();

// Query hanya mengambil pesanan milik user yang sedang login (IDOR Protection)
$stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC");
$stmt->execute([$currentUser['id']]);
$orders = $stmt->fetchAll();

$pageTitle = "Riwayat Pesanan";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-5xl mx-auto">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-zinc-900">Riwayat Pesanan</h1>
            <p class="text-xs text-zinc-500 mt-0.5">Daftar transaksi yang dilakukan melalui akun Anda.</p>
        </div>
        <a href="index.php" class="bg-white border border-zinc-200 hover:bg-zinc-50 text-zinc-700 text-xs font-medium px-3 py-1.5 rounded-lg transition">
            Belanja Lagi
        </a>
    </div>

    <?php if (empty($orders)): ?>
        <div class="bg-white rounded-xl p-12 text-center border border-zinc-200">
            <h3 class="text-sm font-semibold text-zinc-800 mb-1">Belum Ada Pesanan</h3>
            <p class="text-xs text-zinc-500 mb-4">Anda belum memiliki riwayat transaksi pembelian.</p>
            <a href="index.php" class="inline-block bg-zinc-900 text-white text-xs font-medium px-4 py-2 rounded-lg hover:bg-zinc-800 transition">
                Mulai Belanja &rarr;
            </a>
        </div>
    <?php else: ?>
        <div class="bg-white rounded-xl border border-zinc-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-zinc-600">
                    <thead class="bg-zinc-50 text-zinc-400 uppercase text-[10px] font-bold border-b border-zinc-200">
                        <tr>
                            <th class="py-3 px-4">No. Pesanan</th>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Total</th>
                            <th class="py-3 px-4 text-center">Faktur</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100">
                        <?php foreach ($orders as $o): 
                            $statusBadges = [
                                'pending'    => 'bg-amber-50 text-amber-800 border-amber-200',
                                'processing' => 'bg-blue-50 text-blue-800 border-blue-200',
                                'completed'  => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'cancelled'  => 'bg-rose-50 text-rose-800 border-rose-200',
                            ];
                            $badge = $statusBadges[$o['status']] ?? 'bg-zinc-100 text-zinc-700 border-zinc-200';
                        ?>
                            <tr class="hover:bg-zinc-50/50 transition">
                                <td class="py-3.5 px-4 font-mono font-semibold text-zinc-900">
                                    <?= e($o['order_number']) ?>
                                </td>
                                <td class="py-3.5 px-4 text-zinc-500 text-[11px]">
                                    <?= date('d M Y, H:i', strtotime($o['created_at'])) ?>
                                </td>
                                <td class="py-3.5 px-4">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium border <?= $badge ?>">
                                        <?= ucfirst(e($o['status'])) ?>
                                    </span>
                                </td>
                                <td class="py-3.5 px-4 text-right font-medium text-zinc-900">
                                    Rp <?= number_format($o['total_amount'], 0, ',', '.') ?>
                                </td>
                                <td class="py-3.5 px-4 text-center">
                                    <a href="order_detail.php?id=<?= $o['id'] ?>" 
                                       class="text-zinc-600 hover:text-zinc-900 font-medium underline text-[11px]">
                                        Lihat Rincian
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
