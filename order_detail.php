<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

require_login('login.php');

$orderId = (int)($_GET['id'] ?? 0);

if ($orderId <= 0) {
    header("Location: orders.php");
    exit;
}

// ==============================================================
// VERIFIKASI KEAMANAN: PROTEKSI IDOR (INSECURE DIRECT OBJECT REFERENCE)
// Menguji apakah user yang meminta invoice adalah pemilik sah atau Admin
// ==============================================================
$order = get_order_with_idor_protection($pdo, $orderId);

if (!$order) {
    // Cek apakah order ini sebenarnya ada di database tapi milik user lain
    $checkExists = $pdo->prepare("SELECT id, user_id FROM orders WHERE id = ?");
    $checkExists->execute([$orderId]);
    $rawOrder = $checkExists->fetch();

    if ($rawOrder) {
        // Terbukti upaya IDOR! User mencoba membuka order ID milik orang lain
        http_response_code(403);
        $pageTitle = "403 Akses Ditolak";
        require_once __DIR__ . '/includes/header.php';
        ?>
        <div class="max-w-xl mx-auto my-12 bg-white rounded-xl border border-rose-200 p-8 text-center">
            <span class="inline-block px-2.5 py-1 bg-rose-50 text-rose-700 text-[11px] font-semibold rounded border border-rose-200 mb-3 uppercase tracking-wider">
                HTTP 403 Forbidden &bull; IDOR Protection
            </span>
            <h1 class="text-xl font-bold text-zinc-900 mb-2">Akses Ditolak: Pelanggaran Otorisasi</h1>
            <p class="text-xs text-zinc-600 leading-relaxed mb-6">
                Sistem mendeteksi bahwa akun Anda (<strong><?= e(auth_user()['email']) ?></strong>) mencoba mengakses data faktur transaksi ID #<strong><?= e($orderId) ?></strong> milik pengguna lain tanpa izin.
            </p>
            <div class="p-4 bg-zinc-50 rounded-lg text-left text-xs font-mono text-zinc-700 mb-6 border border-zinc-200">
                <span class="font-bold block text-zinc-900 mb-1">Mekanisme Pengamanan Backend:</span>
                Query otorisasi memvalidasi relasi kepemilikan data:
                <code class="block mt-1 bg-white p-2 border border-zinc-200 rounded text-zinc-800">
                    WHERE id = ? AND user_id = ?
                </code>
            </div>
            <a href="orders.php" class="inline-block bg-zinc-900 hover:bg-zinc-800 text-white font-medium px-4 py-2 rounded-lg text-xs transition">
                &larr; Kembali ke Riwayat Pesanan
            </a>
        </div>
        <?php
        require_once __DIR__ . '/includes/footer.php';
        exit;
    } else {
        set_flash('error', 'Pesanan tidak ditemukan!');
        header("Location: orders.php");
        exit;
    }
}

// Ambil item pesanan
$itemsStmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
$itemsStmt->execute([$orderId]);
$items = $itemsStmt->fetchAll();

$pageTitle = "Faktur " . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-3xl mx-auto">
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <a href="<?= is_admin() ? 'admin/orders.php' : 'orders.php' ?>" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 transition flex items-center space-x-1">
            <span>&larr;</span>
            <span>Kembali ke <?= is_admin() ? 'Kelola Pesanan' : 'Riwayat Pesanan' ?></span>
        </a>

        <button onclick="window.print()" class="bg-white border border-zinc-200 hover:bg-zinc-50 text-zinc-700 text-xs font-medium px-3 py-1.5 rounded-lg transition">
            Cetak Faktur
        </button>
    </div>

    <!-- KARTU FAKTUR BERSIH -->
    <div class="bg-white rounded-xl border border-zinc-200 p-8 sm:p-10 print:border-none print:shadow-none text-xs">
        
        <!-- Header Faktur -->
        <div class="flex flex-wrap items-center justify-between border-b border-zinc-100 pb-6 mb-6 gap-4">
            <div>
                <span class="text-base font-bold text-zinc-900 tracking-tight block">SecureStore</span>
                <p class="text-zinc-400 text-[11px]">Faktur Transaksi Pelanggan</p>
            </div>
            <div class="text-right">
                <span class="text-zinc-400 text-[11px] block">Nomor Pesanan</span>
                <span class="text-sm font-bold text-zinc-900 font-mono"><?= e($order['order_number']) ?></span>
                <span class="text-zinc-500 text-[11px] block"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?> WIB</span>
            </div>
        </div>

        <!-- Info Pemesan & Status -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 mb-6">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Tujuan Pengiriman</span>
                <p class="font-semibold text-zinc-900"><?= e($order['customer_name']) ?></p>
                <p class="text-zinc-500 text-[11px] mb-2"><?= e($order['customer_email']) ?></p>
                <p class="text-zinc-600 whitespace-pre-line leading-relaxed"><?= e($order['shipping_address']) ?></p>
                <?php if (!empty($order['notes'])): ?>
                    <p class="mt-2 text-zinc-600 bg-zinc-50 p-2 rounded border border-zinc-200 text-[11px]">
                        <strong>Catatan:</strong> <?= e($order['notes']) ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="sm:text-right">
                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400 block mb-1">Status Transaksi</span>
                <?php 
                    $statusBadges = [
                        'pending'    => 'bg-amber-50 text-amber-800 border-amber-200',
                        'processing' => 'bg-blue-50 text-blue-800 border-blue-200',
                        'completed'  => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                        'cancelled'  => 'bg-rose-50 text-rose-800 border-rose-200',
                    ];
                    $badge = $statusBadges[$order['status']] ?? 'bg-zinc-100 text-zinc-700 border-zinc-200';
                ?>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-[11px] font-semibold border <?= $badge ?>">
                    <?= strtoupper(e($order['status'])) ?>
                </span>
                <p class="text-zinc-400 text-[11px] mt-2">Metode: Bank Transfer (Lunas)</p>
            </div>
        </div>

        <!-- Rincian Produk -->
        <div class="border border-zinc-200 rounded-lg overflow-hidden mb-6">
            <table class="w-full text-left text-xs text-zinc-600">
                <thead class="bg-zinc-50 text-zinc-400 uppercase text-[10px] font-bold border-b border-zinc-200">
                    <tr>
                        <th class="py-2.5 px-4">Nama Produk</th>
                        <th class="py-2.5 px-3 text-center">Harga</th>
                        <th class="py-2.5 px-3 text-center">Jumlah</th>
                        <th class="py-2.5 px-4 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="py-3 px-4 font-medium text-zinc-900"><?= e($it['product_name']) ?></td>
                            <td class="py-3 px-3 text-center text-zinc-500">Rp <?= number_format($it['price'], 0, ',', '.') ?></td>
                            <td class="py-3 px-3 text-center font-medium"><?= $it['quantity'] ?></td>
                            <td class="py-3 px-4 text-right font-medium text-zinc-900">Rp <?= number_format($it['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-zinc-50 border-t border-zinc-200 font-bold text-zinc-900">
                    <tr>
                        <td colspan="3" class="py-3 px-4 text-right">Total Transaksi :</td>
                        <td class="py-3 px-4 text-right text-sm">
                            Rp <?= number_format($order['total_amount'], 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="p-3 bg-zinc-50 rounded-lg border border-zinc-200 flex items-center justify-between text-[11px] text-zinc-500">
            <span>Status Otorisasi: Valid (Kepemilikan diverifikasi)</span>
            <span class="font-mono text-zinc-400">UID: #<?= e($order['user_id']) ?></span>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
