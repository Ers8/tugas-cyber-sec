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

        set_flash('success', "Berhasil menambahkan {$qty} item ke keranjang.");
        header("Location: cart.php");
        exit;
    }
}

$pageTitle = $product['name'];
require_once __DIR__ . '/includes/header.php';
?>

<div class="mb-6">
    <a href="index.php" class="text-xs font-medium text-zinc-500 hover:text-zinc-900 transition flex items-center space-x-1">
        <span>&larr;</span>
        <span>Kembali ke Katalog Produk</span>
    </a>
</div>

<div class="bg-white rounded-xl border border-zinc-200 overflow-hidden p-6 sm:p-8">
    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 items-start">
        
        <!-- Foto Produk -->
        <div class="bg-zinc-100 rounded-lg overflow-hidden border border-zinc-200/80 flex items-center justify-center min-h-[300px]">
            <?php if (!empty($product['image_url'])): ?>
                <img src="<?= e(image_url($product['image_url'])) ?>" alt="<?= e($product['name']) ?>" class="w-full h-80 object-cover">
            <?php else: ?>
                <span class="text-xs text-zinc-400">Foto tidak tersedia</span>
            <?php endif; ?>
        </div>

        <!-- Detail Produk -->
        <div class="flex flex-col">
            <span class="self-start text-[11px] font-medium text-zinc-600 bg-zinc-100 px-2.5 py-0.5 rounded border border-zinc-200/60 mb-2">
                <?= e($product['category_name']) ?>
            </span>
            
            <h1 class="text-xl sm:text-2xl font-bold text-zinc-900 mb-2">
                <?= e($product['name']) ?>
            </h1>

            <div class="text-2xl font-bold text-zinc-900 mb-5">
                Rp <?= number_format($product['price'], 0, ',', '.') ?>
            </div>

            <div class="text-xs text-zinc-600 mb-6 border-y border-zinc-100 py-4 leading-relaxed">
                <span class="text-[11px] font-semibold text-zinc-900 block mb-1">Deskripsi</span>
                <p class="whitespace-pre-line text-zinc-600"><?= e($product['description']) ?></p>
            </div>

            <div class="flex items-center space-x-2 mb-6 text-xs text-zinc-600">
                <span>Ketersediaan:</span>
                <?php if ($product['stock'] > 0): ?>
                    <span class="font-medium text-zinc-900">
                        Tersedia (<?= e($product['stock']) ?> unit)
                    </span>
                <?php else: ?>
                    <span class="font-medium text-rose-600">Stok Habis</span>
                <?php endif; ?>
            </div>

            <?php if ($product['stock'] > 0): ?>
                <form action="product_detail.php?id=<?= $id ?>" method="POST" class="space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="add_to_cart">
                    
                    <div class="flex items-center space-x-3">
                        <label class="text-xs font-medium text-zinc-700">Jumlah:</label>
                        <input type="number" name="quantity" value="1" min="1" max="<?= $product['stock'] ?>"
                               class="w-20 px-3 py-2 border border-zinc-300 rounded-lg text-center font-semibold text-xs focus:ring-1 focus:ring-zinc-900">
                        
                        <button type="submit" 
                                class="flex-1 bg-zinc-900 hover:bg-zinc-800 text-white font-medium py-2.5 px-5 rounded-lg transition text-xs">
                            Masukkan ke Keranjang
                        </button>
                    </div>
                </form>
            <?php else: ?>
                <div class="p-3 bg-zinc-50 rounded-lg border border-zinc-200 text-center text-xs text-zinc-500">
                    Stok produk ini sedang kosong.
                </div>
            <?php endif; ?>

        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
