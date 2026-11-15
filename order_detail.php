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
    // Cek apakah order ini sebenarnya ada di database tapi milik orang lain?
    $checkExists = $pdo->prepare("SELECT id, user_id FROM orders WHERE id = ?");
    $checkExists->execute([$orderId]);
    $rawOrder = $checkExists->fetch();

    if ($rawOrder) {
        // Terbukti upaya IDOR! User mencoba membuka order ID milik user lain!
        http_response_code(403);
        $pageTitle = "403 Akses Ditolak (IDOR Protection)";
        require_once __DIR__ . '/includes/header.php';
        ?>
        <div class="max-w-xl mx-auto my-12 bg-white rounded-3xl border-2 border-red-200 p-8 text-center shadow-lg">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-red-100 rounded-full text-red-600 text-3xl mb-4">
                🚫
            </div>
            <span class="inline-block px-3 py-1 bg-red-100 text-red-800 text-xs font-bold rounded-full mb-3 uppercase tracking-wider">
                IDOR Protection Triggered (HTTP 403)
            </span>
            <h1 class="text-2xl font-black text-gray-900 mb-2">Akses Ditolak: Pelanggaran Otorisasi!</h1>
            <p class="text-sm text-gray-600 leading-relaxed mb-6">
                Sistem mendeteksi bahwa Anda (<strong><?= e(auth_user()['email']) ?></strong>) mencoba mengakses data faktur transaksi ID #<strong><?= e($orderId) ?></strong> milik pengguna lain tanpa izin.
            </p>
            <div class="p-4 bg-gray-50 rounded-xl text-left text-xs font-mono text-gray-600 mb-6 border border-gray-200">
                <strong>🛡️ Penjelasan Keamanan Cyber:</strong><br>
                Sistem menerapkan verifikasi kepemilikan data (<em>Authorization Check</em>) di tingkat query backend dengan parameter <code class="text-indigo-600 font-bold">WHERE id = ? AND user_id = ?</code> sehingga manipulasi parameter URL (IDOR) berhasil dicegah secara menyeluruh.
            </div>
            <a href="orders.php" class="inline-block bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-2.5 rounded-xl text-sm transition">
                &larr; Kembali ke Riwayat Pesanan Saya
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

$pageTitle = "Faktur Pesanan " . $order['order_number'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <a href="<?= is_admin() ? 'admin/orders.php' : 'orders.php' ?>" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1">
            <span>&larr;</span>
            <span>Kembali ke <?= is_admin() ? 'Kelola Pesanan Admin' : 'Riwayat Pesanan' ?></span>
        </a>

        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold px-4 py-2 rounded-xl transition flex items-center space-x-1">
                <span>🖨️</span>
                <span>Cetak Faktur</span>
            </button>
        </div>
    </div>

    <!-- KARTU FAKTUR -->
    <div class="bg-white rounded-3xl border border-gray-200 shadow-sm overflow-hidden p-8 sm:p-12 print:border-none print:shadow-none">
        
        <!-- Header Faktur -->
        <div class="flex flex-wrap items-center justify-between border-b border-gray-100 pb-8 mb-8 gap-4">
            <div>
                <div class="flex items-center space-x-2 text-xl font-black text-indigo-950 mb-1">
                    <span>🛡️</span>
                    <span>SecureShop</span>
                </div>
                <p class="text-xs text-gray-400">Bukti Pembayaran & Faktur Transaksi Sah</p>
            </div>
            <div class="text-right">
                <span class="text-xs font-mono text-gray-400 block">Nomor Pesanan</span>
                <span class="text-lg font-black text-indigo-900 font-mono"><?= e($order['order_number']) ?></span>
                <span class="text-xs text-gray-500 block"><?= date('d F Y, H:i', strtotime($order['created_at'])) ?> WIB</span>
            </div>
        </div>

        <!-- Info Pemesan & Status -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 mb-8 text-sm">
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Tujuan Pengiriman:</h4>
                <p class="font-bold text-gray-900"><?= e($order['customer_name']) ?></p>
                <p class="text-xs text-gray-500 mb-2"><?= e($order['customer_email']) ?></p>
                <p class="text-gray-600 text-xs leading-relaxed whitespace-pre-line"><?= e($order['shipping_address']) ?></p>
                <?php if (!empty($order['notes'])): ?>
                    <p class="mt-2 text-xs text-amber-700 bg-amber-50 p-2 rounded-lg border border-amber-200">
                        <strong>Catatan:</strong> <?= e($order['notes']) ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="sm:text-right">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Status Pesanan:</h4>
                <?php 
                    $statusBadges = [
                        'pending'    => 'bg-amber-100 text-amber-800 border-amber-200',
                        'processing' => 'bg-blue-100 text-blue-800 border-blue-200',
                        'completed'  => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                        'cancelled'  => 'bg-rose-100 text-rose-800 border-rose-200',
                    ];
                    $badge = $statusBadges[$order['status']] ?? 'bg-gray-100 text-gray-800';
                ?>
                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border <?= $badge ?>">
                    <?= strtoupper(e($order['status'])) ?>
                </span>
                <p class="text-xs text-gray-400 mt-3">Metode Pembayaran: <span class="font-semibold text-gray-700">Bank Transfer / QRIS (Lunas)</span></p>
            </div>
        </div>

        <!-- Rincian Produk -->
        <div class="border border-gray-100 rounded-2xl overflow-hidden mb-8">
            <table class="w-full text-left text-sm text-gray-600">
                <thead class="bg-gray-50 text-gray-400 uppercase text-[11px] font-bold border-b border-gray-100">
                    <tr>
                        <th class="py-3.5 px-6">Nama Produk</th>
                        <th class="py-3.5 px-4 text-center">Harga Satuan</th>
                        <th class="py-3.5 px-4 text-center">Jumlah</th>
                        <th class="py-3.5 px-6 text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td class="py-4 px-6 font-semibold text-gray-900"><?= e($it['product_name']) ?></td>
                            <td class="py-4 px-4 text-center text-xs">Rp <?= number_format($it['price'], 0, ',', '.') ?></td>
                            <td class="py-4 px-4 text-center text-xs font-bold"><?= $it['quantity'] ?></td>
                            <td class="py-4 px-6 text-right font-bold text-gray-900">Rp <?= number_format($it['subtotal'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="bg-gray-50 border-t border-gray-100 font-bold text-gray-900">
                    <tr>
                        <td colspan="3" class="py-4 px-6 text-right">Total Transaksi :</td>
                        <td class="py-4 px-6 text-right text-indigo-600 text-base">
                            Rp <?= number_format($order['total_amount'], 0, ',', '.') ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="p-4 bg-emerald-50 rounded-xl border border-emerald-200 flex items-center justify-between text-xs text-emerald-800">
            <div class="flex items-center space-x-2">
                <span>🛡️</span>
                <span>Faktur ini diverifikasi aman dengan kontrol otorisasi Anti-IDOR.</span>
            </div>
            <span class="font-mono text-[11px]">User ID: #<?= e($order['user_id']) ?></span>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
