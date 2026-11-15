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

    set_flash('success', 'Produk berhasil ditambahkan ke keranjang belanja!');
    header("Location: index.php");
    exit;
}

$pageTitle = "Katalog Produk Aman";
require_once __DIR__ . '/includes/header.php';
?>

<!-- BANNER HERO -->
<div class="bg-gradient-to-r from-indigo-900 via-indigo-800 to-indigo-950 text-white rounded-3xl p-8 sm:p-12 mb-10 shadow-lg relative overflow-hidden">
    <div class="max-w-2xl relative z-10">
        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-indigo-500/30 text-indigo-200 border border-indigo-400/30 mb-4">
            🔒 Keamanan Berlapis Berstandar Cyber Security
        </span>
        <h1 class="text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight mb-4">
            Platform Belanja Online Aman & Terpercaya
        </h1>
        <p class="text-indigo-200 text-sm sm:text-base leading-relaxed mb-6">
            Aplikasi e-commerce ini dilengkapi pengamanan terhadap SQL Injection, Cross-Site Scripting (XSS), IDOR, Brute Force, serta manajemen sesi berenkripsi.
        </p>
        <div class="flex flex-wrap gap-3">
            <a href="#katalog" class="bg-white text-indigo-950 font-bold px-6 py-3 rounded-xl shadow hover:bg-indigo-50 transition text-sm">
                Jelajahi Produk
            </a>
            <?php if (!is_logged_in()): ?>
                <a href="login.php" class="bg-indigo-700/60 hover:bg-indigo-700 text-white font-semibold px-5 py-3 rounded-xl border border-indigo-500/40 transition text-sm">
                    Masuk Akun Uji Coba
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- FILTER KATEGORI -->
<div id="katalog" class="mb-8 flex flex-wrap items-center justify-between gap-4">
    <div class="flex flex-wrap gap-2 items-center">
        <a href="index.php" 
           class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= ($categoryId === 0 && empty($search)) ? 'bg-indigo-600 text-white shadow' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-100' ?>">
            Semua Produk
        </a>
        <?php foreach ($categories as $cat): ?>
            <a href="index.php?category=<?= $cat['id'] ?>" 
               class="px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition <?= ($categoryId === (int)$cat['id']) ? 'bg-indigo-600 text-white shadow' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-100' ?>">
                <?= e($cat['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if (!empty($search)): ?>
        <div class="text-xs text-gray-500">
            Hasil pencarian untuk: <strong class="text-gray-800">"<?= e($search) ?>"</strong>
            <a href="index.php" class="text-indigo-600 hover:underline ml-2">Reset</a>
        </div>
    <?php endif; ?>
</div>

<!-- GRID PRODUK -->
<?php if (empty($products)): ?>
    <div class="bg-white rounded-2xl p-12 text-center border border-gray-100 shadow-sm">
        <div class="text-5xl mb-4">🔍</div>
        <h3 class="text-lg font-bold text-gray-800 mb-1">Produk Tidak Ditemukan</h3>
        <p class="text-sm text-gray-500 mb-6">Coba kata kunci lain atau pilih kategori yang berbeda.</p>
        <a href="index.php" class="inline-block bg-indigo-600 text-white text-xs font-semibold px-5 py-2.5 rounded-lg shadow hover:bg-indigo-700 transition">
            Lihat Semua Produk
        </a>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
        <?php foreach ($products as $p): ?>
            <div class="bg-white rounded-2xl border border-gray-100 shadow-sm hover:shadow-md transition flex flex-col overflow-hidden group">
                
                <!-- Foto Produk (dengan fallback) -->
                <div class="h-48 bg-gray-100 overflow-hidden relative">
                    <?php if (!empty($p['image_url'])): ?>
                        <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" class="w-full h-full object-cover group-hover:scale-105 transition duration-300">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center text-4xl text-gray-300">🛍️</div>
                    <?php endif; ?>
                    <span class="absolute top-3 left-3 bg-indigo-900/80 backdrop-blur-sm text-white text-[11px] font-semibold px-2.5 py-1 rounded-full">
                        <?= e($p['category_name']) ?>
                    </span>
                </div>

                <!-- Informasi Produk -->
                <div class="p-5 flex flex-col flex-grow">
                    <h3 class="font-bold text-gray-900 text-base mb-1 line-clamp-1" title="<?= e($p['name']) ?>">
                        <?= e($p['name']) ?>
                    </h3>
                    <p class="text-xs text-gray-500 mb-4 line-clamp-2 leading-relaxed">
                        <?= e($p['description']) ?>
                    </p>

                    <div class="mt-auto pt-3 border-t border-gray-50 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-gray-400 block">Harga</span>
                            <span class="text-base font-extrabold text-indigo-600">
                                Rp <?= number_format($p['price'], 0, ',', '.') ?>
                            </span>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-gray-400 block">Stok</span>
                            <span class="text-xs font-semibold <?= $p['stock'] > 0 ? 'text-emerald-600' : 'text-rose-500' ?>">
                                <?= $p['stock'] > 0 ? e($p['stock']) . ' pcs' : 'Habis' ?>
                            </span>
                        </div>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="mt-4 grid grid-cols-2 gap-2">
                        <a href="product_detail.php?id=<?= $p['id'] ?>" 
                           class="text-center py-2 px-3 border border-gray-200 text-gray-700 rounded-xl text-xs font-semibold hover:bg-gray-50 transition">
                            Detail
                        </a>
                        
                        <?php if ($p['stock'] > 0): ?>
                            <form action="index.php" method="POST">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="add_to_cart">
                                <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" 
                                        class="w-full text-center py-2 px-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-semibold shadow transition">
                                    + Keranjang
                                </button>
                            </form>
                        <?php else: ?>
                            <button disabled class="w-full text-center py-2 px-3 bg-gray-100 text-gray-400 rounded-xl text-xs font-semibold cursor-not-allowed">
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
