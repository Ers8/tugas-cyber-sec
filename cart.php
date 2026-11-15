<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

// Handle aksi update atau hapus item di keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token CSRF tidak valid!');
        header("Location: cart.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    if ($action === 'update') {
        $quantities = $_POST['quantities'] ?? [];
        if (is_array($quantities)) {
            foreach ($quantities as $pId => $qty) {
                $pId = (int)$pId;
                $qty = (int)$qty;
                if ($qty <= 0) {
                    unset($_SESSION['cart'][$pId]);
                } else {
                    $_SESSION['cart'][$pId] = $qty;
                }
            }
            set_flash('success', 'Keranjang belanja berhasil diperbarui.');
        }
    } elseif ($action === 'remove') {
        $pId = (int)($_POST['product_id'] ?? 0);
        unset($_SESSION['cart'][$pId]);
        set_flash('info', 'Item dihapus dari keranjang.');
    } elseif ($action === 'clear') {
        unset($_SESSION['cart']);
        set_flash('info', 'Seluruh isi keranjang telah dikosongkan.');
    }

    header("Location: cart.php");
    exit;
}

// Ambil data produk berdasarkan ID di session cart
$cartItems = [];
$totalAmount = 0;

if (!empty($_SESSION['cart'])) {
    $productIds = array_keys($_SESSION['cart']);
    // Parameterized placeholders (?, ?, ?)
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ({$placeholders})");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = $_SESSION['cart'][$p['id']] ?? 1;
        // Batasi qty tidak melebihi stok yang ada
        if ($qty > $p['stock']) {
            $qty = $p['stock'];
            $_SESSION['cart'][$p['id']] = $qty;
        }
        $subtotal = $p['price'] * $qty;
        $totalAmount += $subtotal;

        $cartItems[] = [
            'product'  => $p,
            'quantity' => $qty,
            'subtotal' => $subtotal
        ];
    }
}

$pageTitle = "Keranjang Belanja";
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-black text-gray-900">Keranjang Belanja Anda</h1>
    <p class="text-sm text-gray-500">Periksa kembali barang belanjaan Anda sebelum checkout.</p>
</div>

<?php if (empty($cartItems)): ?>
    <div class="bg-white rounded-3xl p-12 text-center border border-gray-100 shadow-sm">
        <div class="text-6xl mb-4">🛒</div>
        <h3 class="text-lg font-bold text-gray-800 mb-2">Keranjang Anda Masih Kosong</h3>
        <p class="text-sm text-gray-500 mb-6">Pilih produk-produk unggulan di katalog dan masukkan ke keranjang.</p>
        <a href="index.php" class="inline-flex items-center space-x-2 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold px-6 py-3 rounded-xl shadow transition text-sm">
            <span>Mulai Belanja</span>
            <span>&rarr;</span>
        </a>
    </div>
<?php else: ?>
    <form action="cart.php" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            
            <!-- Tabel Item Keranjang -->
            <div class="lg:col-span-2 bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600">
                        <thead class="bg-gray-50 text-gray-400 uppercase text-[11px] font-bold border-b border-gray-100">
                            <tr>
                                <th class="py-4 px-6">Produk</th>
                                <th class="py-4 px-4 text-center">Jumlah</th>
                                <th class="py-4 px-6 text-right">Subtotal</th>
                                <th class="py-4 px-4 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($cartItems as $item): 
                                $p = $item['product'];
                            ?>
                                <tr class="hover:bg-gray-50/50 transition">
                                    <td class="py-4 px-6">
                                        <div class="flex items-center space-x-4">
                                            <div class="w-14 h-14 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0 border border-gray-200">
                                                <?php if (!empty($p['image_url'])): ?>
                                                    <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" class="w-full h-full object-cover">
                                                <?php else: ?>
                                                    <div class="w-full h-full flex items-center justify-center text-xl">🛍️</div>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <a href="product_detail.php?id=<?= $p['id'] ?>" class="font-bold text-gray-900 hover:text-indigo-600 transition block">
                                                    <?= e($p['name']) ?>
                                                </a>
                                                <span class="text-xs text-gray-400">Rp <?= number_format($p['price'], 0, ',', '.') ?> / unit</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        <input type="number" name="quantities[<?= $p['id'] ?>]" value="<?= $item['quantity'] ?>" 
                                               min="1" max="<?= $p['stock'] ?>"
                                               class="w-16 px-2 py-1.5 border border-gray-300 rounded-lg text-center font-bold text-xs focus:ring-2 focus:ring-indigo-500">
                                    </td>
                                    <td class="py-4 px-6 text-right font-bold text-gray-900">
                                        Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                                    </td>
                                    <td class="py-4 px-4 text-center">
                                        <!-- Tombol Hapus per item -->
                                        <button type="button" 
                                                onclick="removeCartItem(<?= $p['id'] ?>)" 
                                                class="text-red-500 hover:text-red-700 text-xs font-semibold p-1 hover:bg-red-50 rounded">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-4 bg-gray-50 border-t border-gray-100 flex items-center justify-between">
                    <button type="submit" class="text-xs font-semibold text-indigo-700 hover:text-indigo-900 bg-indigo-50 hover:bg-indigo-100 px-4 py-2 rounded-lg transition">
                        🔄 Perbarui Jumlah
                    </button>
                    <button type="button" onclick="clearAllCart()" class="text-xs font-semibold text-red-600 hover:text-red-800">
                        Kosongkan Keranjang
                    </button>
                </div>
            </div>

            <!-- Ringkasan Belanja & Checkout -->
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm p-6 h-fit">
                <h3 class="text-base font-bold text-gray-900 mb-4 pb-3 border-b border-gray-100">Ringkasan Pesanan</h3>
                
                <div class="space-y-3 text-sm text-gray-600 mb-6">
                    <div class="flex justify-between">
                        <span>Total Harga Barang</span>
                        <span class="font-semibold text-gray-900">Rp <?= number_format($totalAmount, 0, ',', '.') ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span>Biaya Pengiriman</span>
                        <span class="text-emerald-600 font-semibold">Gratis (Promo)</span>
                    </div>
                    <div class="pt-3 border-t border-gray-100 flex justify-between text-base font-black text-gray-900">
                        <span>Total Pembayaran</span>
                        <span class="text-indigo-600">Rp <?= number_format($totalAmount, 0, ',', '.') ?></span>
                    </div>
                </div>

                <a href="checkout.php" class="w-full block text-center bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 rounded-xl shadow-md transition text-sm">
                    Lanjut ke Checkout &rarr;
                </a>

                <div class="mt-4 flex items-center justify-center space-x-1.5 text-[11px] text-gray-400">
                    <span>🛡️</span>
                    <span>Transaksi aman & terenkripsi</span>
                </div>
            </div>

        </div>
    </form>

    <!-- Form tersembunyi untuk hapus 1 item -->
    <form id="form-remove-item" action="cart.php" method="POST" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="remove">
        <input type="hidden" name="product_id" id="remove-product-id" value="">
    </form>

    <!-- Form tersembunyi untuk clear all -->
    <form id="form-clear-cart" action="cart.php" method="POST" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="clear">
    </form>

    <script>
        function removeCartItem(productId) {
            if (confirm('Hapus produk ini dari keranjang?')) {
                document.getElementById('remove-product-id').value = productId;
                document.getElementById('form-remove-item').submit();
            }
        }
        function clearAllCart() {
            if (confirm('Apakah Anda yakin ingin mengosongkan seluruh isi keranjang?')) {
                document.getElementById('form-clear-cart').submit();
            }
        }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
