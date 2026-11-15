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
        set_flash('error', "Stok untuk produk {$p['name']} tidak mencukupi (tersisa {$p['stock']} pcs).");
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

                // Komit transaksi
                $pdo->commit();

                // Kosongkan keranjang belanja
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
    <div class="mb-8">
        <a href="cart.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1 mb-2">
            <span>&larr;</span>
            <span>Kembali ke Keranjang</span>
        </a>
        <h1 class="text-2xl font-black text-gray-900">Konfirmasi & Checkout Pesanan</h1>
        <p class="text-sm text-gray-500">Lengkapi alamat pengiriman untuk menyelesaikan pesanan Anda.</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <p class="text-sm text-red-700"><?= e($error) ?></p>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
        
        <!-- Formulir Alamat Pengiriman -->
        <div class="md:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm p-6 sm:p-8">
            <h3 class="text-base font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">
                📍 Data Pengiriman
            </h3>

            <form action="checkout.php" method="POST" class="space-y-4">
                <?= csrf_field() ?>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Penerima</label>
                    <input type="text" disabled value="<?= e($currentUser['name']) ?> (<?= e($currentUser['email']) ?>)"
                           class="w-full px-4 py-2 bg-gray-50 rounded-lg border border-gray-200 text-sm text-gray-500 cursor-not-allowed">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Lengkap Pengiriman *</label>
                    <textarea name="shipping_address" required rows="3"
                              class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 text-sm"
                              placeholder="Masukkan nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota/kabupaten, dan kode pos..."><?= isset($_POST['shipping_address']) ? e($_POST['shipping_address']) : '' ?></textarea>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-1">Catatan Tambahan (Opsional)</label>
                    <input type="text" name="notes" value="<?= isset($_POST['notes']) ? e($_POST['notes']) : '' ?>"
                           class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 text-sm"
                           placeholder="Contoh: Titipkan di satpam jika tidak ada orang">
                </div>

                <div class="pt-4">
                    <button type="submit" 
                            class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-bold py-3.5 px-6 rounded-xl shadow-md transition text-sm">
                        Bayar & Konfirmasi Pesanan Sekarang (Rp <?= number_format($totalAmount, 0, ',', '.') ?>)
                    </button>
                </div>
            </form>
        </div>

        <!-- Rincian Ringkas -->
        <div class="bg-gray-50 rounded-2xl border border-gray-200 p-6 h-fit">
            <h3 class="text-sm font-bold uppercase tracking-wider text-gray-700 mb-4">Item yang Dipesan</h3>
            
            <div class="divide-y divide-gray-200 text-xs text-gray-600 mb-6">
                <?php foreach ($cartItems as $item): ?>
                    <div class="py-2.5 flex justify-between items-center">
                        <div>
                            <p class="font-bold text-gray-800"><?= e($item['product']['name']) ?></p>
                            <span class="text-gray-400"><?= $item['quantity'] ?> x Rp <?= number_format($item['product']['price'], 0, ',', '.') ?></span>
                        </div>
                        <span class="font-semibold text-gray-900">Rp <?= number_format($item['subtotal'], 0, ',', '.') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="pt-3 border-t border-gray-200 flex justify-between text-base font-black text-gray-900">
                <span>Total Biaya</span>
                <span class="text-indigo-600">Rp <?= number_format($totalAmount, 0, ',', '.') ?></span>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
