<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: index.php");
    exit;
}

// Prepared Statement (Anti SQL Injection)
$stmt = $pdo->prepare("SELECT p.*, c.name as category_name 
                       FROM products p 
                       JOIN categories c ON p.category_id = c.id 
                       WHERE p.id = ? LIMIT 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Produk tidak ditemukan atau telah dihapus.');
    header("Location: index.php");
    exit;
}

// Handle Form Tambah ke Keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token CSRF tidak valid!');
        header("Location: product_detail.php?id=" . $id);
        exit;
    }

    $qty = max(1, (int)($_POST['quantity'] ?? 1));
    if ($qty > $product['stock']) {
        set_flash('error', 'Jumlah pesanan melebihi stok yang tersedia!');
    } else {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        if (isset($_SESSION['cart'][$id])) {
            $_SESSION['cart'][$id] += $qty;
        } else {
            $_SESSION['cart'][$id] = $qty;
        }

        set_flash('success', "Berhasil menambahkan {$qty} pcs ke keranjang belanja!");
        header("Location: cart.php");
        exit;
    }
}

$pageTitle = $product['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-6">
    <a href="index.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center space-x-1">
        <span>&larr;</span>
        <span>Kembali ke Katalog Produk</span>
    </a>
</div>

<div class="bg-white rounded-3xl border border-gray-100 shadow-sm overflow-hidden p-6 sm:p-10">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-10 items-center">
        
        <!-- Foto Produk -->
        <div class="bg-gray-50 rounded-2xl overflow-hidden border border-gray-100 flex items-center justify-center min-h-[320px]">
            <?php if (!empty($product['image_url'])): ?>
                <img src="<?= e($product['image_url']) ?>" alt="<?= e($product['name']) ?>" class="w-full h-96 object-cover">
            <?php else: ?>
                <div class="text-7xl">🛍️</div>
            <?php endif; ?>
        </div>

        <!-- Detail Produk -->
        <div>
            <span class="inline-block bg-indigo-50 text-indigo-700 text-xs font-bold px-3 py-1 rounded-full mb-3">
                <?= e($product['category_name']) ?>
            </span>
            
            <h1 class="text-2xl sm:text-3xl font-extrabold text-gray-900 mb-3">
                <?= e($product['name']) ?>
            </h1>

            <div class="text-3xl font-black text-indigo-600 mb-6">
                Rp <?= number_format($product['price'], 0, ',', '.') ?>
            </div>

            <div class="prose prose-sm text-gray-600 mb-8 border-y border-gray-100 py-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 mb-2">Deskripsi Produk:</h4>
                <p class="leading-relaxed whitespace-pre-line"><?= e($product['description']) ?></p>
            </div>

            <div class="flex items-center space-x-4 mb-6 text-sm">
                <span class="text-gray-500">Status Stok:</span>
                <?php if ($product['stock'] > 0): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">
                        Tersedia (<?= e($product['stock']) ?> pcs)
                    </span>
                <?php else: ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">
                        Stok Habis
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($product['stock'] > 0): ?>
                <form action="product_detail.php?id=<?= $id ?>" method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_to_cart">
                    
                    <div class="flex items-center space-x-4">
                        <label class="text-sm font-semibold text-gray-700">Jumlah:</label>
                        <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
                               class="w-24 px-3 py-2 border border-gray-300 rounded-xl text-center font-bold text-sm focus:ring-2 focus:ring-indigo-500">
                        
                        <button type="submit" 
                                class="flex-1 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-xl shadow-md transition text-sm flex items-center justify-center space-x-2">
                            <span>🛒</span>
                            <span>Masukkan ke Keranjang</span>
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="p-4 bg-gray-50 rounded-xl border border-gray-200 text-center text-sm text-gray-500 font-medium">
                    Mohon maaf, stok produk ini saat ini sedang kosong.
                </div>
            <?php endif; ?>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
