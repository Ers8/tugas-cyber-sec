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
    $placeholders = implode(',', array_fill(0, count($productIds), '?'));
    
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ({$placeholders})");
    $stmt->execute($productIds);
    $products = $stmt->fetchAll();

    foreach ($products as $p) {
        $qty = $_SESSION['cart'][$p['id']] ?? 1;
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
    <h1 class="text-xl font-bold text-zinc-900">Keranjang Belanja</h1>
    <p class="text-xs text-zinc-500 mt-0.5">Periksa kembali barang sebelum melakukan pembayaran.</p>
</div>

<?php if (empty($cartItems)): ?>
    <div class="bg-white rounded-xl p-12 text-center border border-zinc-200">
        <h3 class="text-sm font-semibold text-zinc-800 mb-1">Keranjang Masih Kosong</h3>
        <p class="text-xs text-zinc-500 mb-4">Anda belum memasukkan produk apapun ke dalam keranjang.</p>
        <a href="index.php" class="inline-block bg-zinc-900 text-white text-xs font-medium px-4 py-2 rounded-lg hover:bg-zinc-800 transition">
            Mulai Belanja &rarr;
        </a>
    </div>
<?php else: ?>
    <form action="cart.php" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Tabel Item Keranjang -->
            <div class="lg:col-span-2 bg-white rounded-xl border border-zinc-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs text-zinc-600">
                        <thead class="bg-zinc-50 text-zinc-400 uppercase text-[10px] font-bold border-b border-zinc-200">
                            <tr>
                                <th class="py-3 px-4">Produk</th>
                                <th class="py-3 px-3 text-center">Jumlah</th>
                                <th class="py-3 px-4 text-right">Subtotal</th>
                                <th class="py-3 px-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100">
                            <?php foreach ($cartItems as $item): 
                                $p = $item['product'];
                            ?>
                                <tr class="hover:bg-zinc-50/50 transition">
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center space-x-3">
                                            <div class="w-10 h-10 bg-zinc-100 rounded overflow-hidden flex-shrink-0 border border-zinc-200">
                                                <?php if (!empty($p['image_url'])): ?>
                                                    <img src="<?= e(image_url($p['image_url'])) ?>" alt="<?= e($p['name']) ?>" class="w-full h-full object-cover">
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <a href="product_detail.php?id=<?= $p['id'] ?>" class="font-semibold text-zinc-900 hover:underline block">
                                                    <?= e($p['name']) ?>
                                                </a>
                                                <span class="text-[10px] text-zinc-400">Rp <?= number_format($p['price'], 0, ',', '.') ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <input type="number" name="quantities[<?= $p['id'] ?>]" value="<?= $item['quantity'] ?>" 
                                               min="1" max="<?= $p['stock'] ?>"
                                               class="w-14 px-2 py-1 border border-zinc-300 rounded text-center font-medium text-xs focus:ring-1 focus:ring-zinc-900">
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium text-zinc-900">
                                        Rp <?= number_format($item['subtotal'], 0, ',', '.') ?>
                                    </td>
                                    <td class="py-3.5 px-3 text-center">
                                        <button type="button" 
                                                onclick="removeCartItem(<?= $p['id'] ?>)" 
                                                class="text-zinc-400 hover:text-rose-600 text-[11px] font-medium transition">
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-zinc-50 border-t border-zinc-200 flex items-center justify-between text-xs">
                    <button type="submit" class="font-medium text-zinc-700 hover:text-zinc-900 bg-white border border-zinc-200 px-3 py-1.5 rounded-lg transition">
                        Perbarui Jumlah
                    </button>
                    <button type="button" onclick="clearAllCart()" class="text-zinc-400 hover:text-rose-600 font-medium">
                        Kosongkan Keranjang
                    </button>
                </div>
            </div>

            <!-- Ringkasan Belanja & Checkout -->
            <div class="bg-white rounded-xl border border-zinc-200 p-5 h-fit text-xs">
                <span class="font-semibold text-zinc-900 text-sm block mb-4 pb-2 border-b border-zinc-100">Ringkasan Pesanan</span>
                
                <div class="space-y-2.5 text-zinc-600 mb-5">
                    <div class="flex justify-between">
                        <span>Total Barang</span>
                        <span class="font-medium text-zinc-900">Rp <?= number_format($totalAmount, 0, ',', '.') ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span>Biaya Pengiriman</span>
                        <span class="text-emerald-700 font-medium">Gratis</span>
                    </div>
                    <div class="pt-2.5 border-t border-zinc-100 flex justify-between font-bold text-sm text-zinc-900">
                        <span>Total Pembayaran</span>
                        <span>Rp <?= number_format($totalAmount, 0, ',', '.') ?></span>
                    </div>
                </div>

                <a href="checkout.php" class="w-full block text-center bg-zinc-900 hover:bg-zinc-800 text-white font-medium py-2.5 rounded-lg transition">
                    Lanjut ke Checkout
                </a>
            </div>

        </div>
    </form>

    <form id="form-remove-item" action="cart.php" method="POST" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="remove">
        <input type="hidden" name="product_id" id="remove-product-id" value="">
    </form>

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
            if (confirm('Kosongkan seluruh isi keranjang?')) {
                document.getElementById('form-clear-cart').submit();
            }
        }
    </script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
