<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

// Wajib login untuk checkout
require_login('login.php');

$currentUser = auth_user();

if (empty($_SESSION['cart'])) {
    set_flash('warning', 'Keranjang belanja Anda kosong!');
    header("Location: index.php");
    exit;
}

// Ambil item produk untuk diverifikasi harganya
$productIds = array_keys($_SESSION['cart']);
$placeholders = implode(',', array_fill(0, count($productIds), '?'));
$stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ({$placeholders})");
$stmt->execute($productIds);
$products = $stmt->fetchAll();

$cartItems = [];
$totalAmount = 0;

foreach ($products as $p) {
    $qty = $_SESSION['cart'][$p['id']] ?? 1;
    if ($qty > $p['stock']) {
        set_flash('error', "Stok untuk produk {$p['name']} tidak mencukupi (tersisa {$p['stock']} unit).");
        header("Location: cart.php");
        exit;
    }
    $subtotal = $p['price'] * $qty;
    $totalAmount += $subtotal;
    $cartItems[] = [
        'product'  => $p,
        'quantity' => $qty,
        'subtotal' => $subtotal
    ];
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan CSRF tidak valid!";
    } else {
        $address = trim($_POST['shipping_address'] ?? '');
        $notes = trim($_POST['notes'] ?? '');

        if (empty($address)) {
            $error = "Alamat pengiriman wajib diisi dengan lengkap!";
        } else {
            try {
                // MULAI TRANSAKSI DATABASE (Atomis & Konsisten)
                $pdo->beginTransaction();

                $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));

                // 1. Simpan ke tabel orders
                $insertOrder = $pdo->prepare("INSERT INTO orders (order_number, user_id, total_amount, status, shipping_address, notes) 
                                             VALUES (?, ?, ?, 'pending', ?, ?)");
                $insertOrder->execute([
                    $orderNumber,
                    $currentUser['id'],
                    $totalAmount,
                    $address,
                    $notes
                ]);
                $orderId = $pdo->lastInsertId();

                // 2. Simpan setiap item ke order_items dan kurangi stok produk
                $insertItem = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, price, quantity, subtotal) 
                                             VALUES (?, ?, ?, ?, ?, ?)");
                $updateStock = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");

                foreach ($cartItems as $item) {
                    $p = $item['product'];
                    $qty = $item['quantity'];

                    $insertItem->execute([
                        $orderId,
                        $p['id'],
                        $p['name'],
                        $p['price'],
                        $qty,
                        $item['subtotal']
                    ]);

                    $updateStock->execute([$qty, $p['id']]);
                }

                $pdo->commit();
                unset($_SESSION['cart']);

                set_flash('success', "Pesanan {$orderNumber} berhasil dibuat!");
                header("Location: order_detail.php?id=" . $orderId);
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                $error = "Terjadi kegagalan saat memproses pesanan: " . $e->getMessage();
            }
        }
    }
}

$pageTitle = "Checkout Pesanan";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="cart.php" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 transition flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Keranjang</span>
        </a>
        <h1 class="text-xl font-bold text-zinc-900">Konfirmasi Pesanan</h1>
        <p class="text-xs text-zinc-500 mt-0.5">Lengkapi data pengiriman untuk menyelesaikan pesanan.</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-6 bg-rose-50 border border-rose-200 p-3 rounded-lg text-xs text-rose-800">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        
        <!-- Formulir Alamat Pengiriman -->
        <div class="md:col-span-2 bg-white rounded-xl border border-zinc-200 p-6">
            <h3 class="text-xs font-semibold text-zinc-900 uppercase tracking-wider mb-4 pb-2 border-b border-zinc-100">
                Data Pengiriman
            </h3>

            <form action="checkout.php" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 mb-1">Nama Pemesan</label>
                    <input type="text" disabled value="<?= e($currentUser['name']) ?> (<?= e($currentUser['email']) ?>)"
                           class="w-full px-3 py-2 bg-zinc-50 rounded-lg border border-zinc-200 text-xs text-zinc-500 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 mb-1">Alamat Lengkap *</label>
                    <textarea name="shipping_address" required rows="3"
                              class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:ring-1 focus:ring-zinc-900 text-xs"
                              placeholder="Alamat jalan, nomor rumah, kota/kabupaten, kode pos..."><?= isset($_POST['shipping_address']) ? e($_POST['shipping_address']) : '' ?></textarea>
                </div>

                <div>
                    <label class="block text-xs font-medium text-zinc-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <input type="text" name="notes" value="<?= isset($_POST['notes']) ? e($_POST['notes']) : '' ?>"
                           class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:ring-1 focus:ring-zinc-900 text-xs"
                           placeholder="Contoh: Titipkan di resepsionis / satpam">
                </div>

                <div class="pt-3">
                    <button type="submit" 
                            class="w-full bg-zinc-900 hover:bg-zinc-800 text-white font-medium py-2.5 px-4 rounded-lg transition text-xs">
                        Konfirmasi & Buat Pesanan (Rp <?= number_format($totalAmount, 0, ',', '.') ?>)
                    </button>
                </div>
            </form>
        </div>

        <!-- Rincian Ringkas -->
        <div class="bg-white rounded-xl border border-zinc-200 p-5 h-fit text-xs">
            <span class="font-semibold text-zinc-900 text-xs uppercase tracking-wider block mb-3 pb-2 border-b border-zinc-100">Item Pesanan</span>
            
            <div class="divide-y divide-zinc-100 text-zinc-600 mb-4">
                <?php foreach ($cartItems as $item): ?>
                    <div class="py-2 flex justify-between items-center">
                        <div>
                            <p class="font-medium text-zinc-900"><?= e($item['product']['name']) ?></p>
                            <span class="text-[10px] text-zinc-400"><?= $item['quantity'] ?> &times; Rp <?= number_format($item['product']['price'], 0, ',', '.') ?></span>
                        </div>
                        <span class="font-medium text-zinc-900">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-2 border-t border-zinc-100 flex justify-between font-bold text-sm text-zinc-900">
                <span>Total</span>
                <span>Rp <?= number_format($totalAmount, 0, ',', '.') ?></span>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
