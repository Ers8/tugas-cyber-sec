<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

// Ambil kategori untuk filter navigasi
$categoriesStmt = $pdo->query("SELECT * FROM categories ORDER BY name ASC");
$categories = $categoriesStmt->fetchAll();

// Filter & Pencarian (Prepared Statement aman dari SQL Injection)
$search = trim($_GET['q'] ?? '');
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : 0;

$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    // Parameterized search (Anti SQL Injection)
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

if ($categoryId > 0) {
    $query .= " AND p.category_id = ?";
    $params[] = $categoryId;
}

$query .= " ORDER BY p.id DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Handle aksi cepat Tambah ke Keranjang
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_to_cart') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Token CSRF tidak valid!');
        header("Location: index.php");
        exit;
    }

    $productId = (int)($_POST['product_id'] ?? 0);
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }

    if (isset($_SESSION['cart'][$productId])) {
        $_SESSION['cart'][$productId] += $qty;
    } else {
        $_SESSION['cart'][$productId] = $qty;
    }

    set_flash('success', 'Produk berhasil ditambahkan ke keranjang.');
    header("Location: index.php");
    exit;
}

$pageTitle = "Katalog Produk";
require_once __DIR__ . '/includes/header.php';
?>

<!-- HEADER JUDUL BERSIH -->
<div class="mb-8 pb-6 border-b border-zinc-200">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-zinc-900">Katalog Produk</h1>
            <p class="text-xs text-zinc-500 mt-1">
                Katalog produk toko online berstandar secure coding dan perlindungan data transaksi.
            </p>
        </div>
        
        <!-- Search bar mobile -->
        <div class="sm:hidden w-full">
            <form action="index.php" method="GET">
                <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari produk..." 
                       class="w-full bg-white text-zinc-800 placeholder-zinc-400 text-xs rounded-lg px-3 py-2 border border-zinc-300">
            </form>
        </div>
    </div>
</div>

<!-- FILTER KATEGORI MINIMALIS -->
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap gap-1.5 items-center">
        <a href="index.php" 
           class="px-3 py-1.5 rounded-lg text-xs font-medium transition <?= ($categoryId === 0 && empty($search)) ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-100' ?>">
            Semua
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?= $cat['id'] ?>" 
               class="px-3 py-1.5 rounded-lg text-xs font-medium transition <?= ($categoryId === (int)$cat['id']) ? 'bg-zinc-900 text-white' : 'bg-white text-zinc-600 border border-zinc-200 hover:bg-zinc-100' ?>">
                <?= e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($search)): ?>
        <div class="text-xs text-zinc-500">
            Pencarian: <span class="font-medium text-zinc-800">"<?= e($search) ?>"</span>
            <a href="index.php" class="text-zinc-400 hover:text-zinc-700 ml-2">Reset</a>
        </div>
    <?php endif; ?>
</div>

<!-- GRID PRODUK MINIMALIS -->
<?php if (empty($products)): ?>
    <div class="bg-white rounded-xl p-12 text-center border border-zinc-200">
        <h3 class="text-sm font-semibold text-zinc-800 mb-1">Produk Tidak Ditemukan</h3>
        <p class="text-xs text-zinc-500 mb-4">Tidak ada produk yang cocok dengan filter atau kata kunci Anda.</p>
        <a href="index.php" class="inline-block bg-zinc-900 text-white text-xs font-medium px-4 py-2 rounded-lg hover:bg-zinc-800 transition">
            Lihat Semua Produk
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        <?php foreach ($products as $p): ?>
            <div class="bg-white rounded-xl border border-zinc-200/90 hover:border-zinc-300 transition flex flex-col overflow-hidden">
                
                <!-- Foto Produk -->
                <div class="h-44 bg-zinc-100 overflow-hidden relative">
                    <?php if (!empty($p['image_url'])): ?>
                        <img src="<?= e(image_url($p['image_url'])) ?>" alt="<?= e($p['name']) ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-xs text-zinc-400">
                            Foto tidak tersedia
                        </div>
                    <?php endif; ?>
                    <span class="absolute top-2.5 left-2.5 bg-white/90 backdrop-blur-sm text-zinc-700 text-[10px] font-medium px-2 py-0.5 rounded border border-zinc-200/60">
                        <?= e($p['category_name']) ?>
                    </span>
                </div>

                <!-- Informasi Produk -->
                <div class="p-4 flex flex-col flex-grow">
                    <h3 class="font-semibold text-zinc-900 text-sm mb-1 line-clamp-1" title="<?= e($p['name']) ?>">
                        <?= e($p['name']) ?>
                    </h3>
                    <p class="text-xs text-zinc-500 mb-4 line-clamp-2 leading-relaxed">
                        <?= e($p['description']) ?>
                    </p>

                    <div class="mt-auto pt-3 border-t border-zinc-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] text-zinc-400 block">Harga</span>
                            <span class="text-sm font-semibold text-zinc-900">
                                Rp <?= number_format($p['price'], 0, ',', '.') ?>
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-zinc-400 block">Stok</span>
                            <span class="text-xs font-medium <?= $p['stock'] > 0 ? 'text-zinc-600' : 'text-rose-500' ?>">
                                <?= $p['stock'] > 0 ? e($p['stock']) . ' pcs' : 'Habis' ?>
                            </span>
                        </div>
                    </div>

                    <!-- Tombol Aksi Bersih -->
                    <div class="mt-3.5 grid grid-cols-2 gap-2">
                        <a href="product_detail.php?id=<?= $p['id'] ?>" 
                           class="text-center py-1.5 px-3 border border-zinc-200 text-zinc-700 rounded-lg text-xs font-medium hover:bg-zinc-50 transition">
                            Detail
                        </a>
                        
                        <?php if ($p['stock'] > 0): ?>
                            <form action="index.php" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_to_cart">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" 
                                        class="w-full text-center py-1.5 px-3 bg-zinc-900 hover:bg-zinc-800 text-white rounded-lg text-xs font-medium transition">
                                    + Keranjang
                                </button>
                            </form>
                        <?php else: ?>
                            <button disabled class="w-full text-center py-1.5 px-3 bg-zinc-100 text-zinc-400 rounded-lg text-xs font-medium cursor-not-allowed">
                                Habis
                            </button>
                        <?php endif; ?>
                    </div>

                </div>

            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
