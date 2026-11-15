<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

$search = trim($_GET['q'] ?? '');

$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$query .= " ORDER BY p.id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$products = $stmt->fetchAll();

$pageTitle = "Kelola Produk (CRUD)";
require_once __DIR__ . '/header.php';
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-gray-900">Pengelolaan Katalog Produk (CRUD)</h1>
        <p class="text-sm text-gray-500">Tambah, lihat, perbarui, dan hapus data produk toko.</p>
    </div>
    <a href="product_add.php" class="bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold px-4 py-2.5 rounded-xl shadow transition flex items-center space-x-1.5">
        <span>+</span>
        <span>Tambah Produk Baru</span>
    </a>
</div>

<!-- Form Pencarian Admin -->
<div class="mb-6 max-w-md">
    <form action="products.php" method="GET" class="flex gap-2">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari nama atau deskripsi produk..."
               class="flex-1 px-4 py-2 border border-gray-300 rounded-xl text-xs focus:ring-2 focus:ring-indigo-500">
        <button type="submit" class="bg-gray-800 hover:bg-gray-900 text-white px-4 py-2 rounded-xl text-xs font-semibold">
            Cari
        </button>
        <?php if (!empty($search)): ?>
            <a href="products.php" class="bg-gray-200 text-gray-700 px-3 py-2 rounded-xl text-xs font-semibold flex items-center">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Tabel CRUD Produk -->
<div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-gray-600">
            <thead class="bg-gray-50 text-gray-400 uppercase font-bold text-[10px] border-b border-gray-100">
                <tr>
                    <th class="py-3 px-4">ID</th>
                    <th class="py-3 px-4">Produk</th>
                    <th class="py-3 px-4">Kategori</th>
                    <th class="py-3 px-4 text-right">Harga</th>
                    <th class="py-3 px-4 text-center">Stok</th>
                    <th class="py-3 px-4 text-center">Aksi (Update / Delete)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php if (empty($products)): ?>
                    <tr><td colspan="6" class="py-8 text-center text-gray-400">Belum ada produk yang cocok.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr class="hover:bg-gray-50/50 transition">
                            <td class="py-3 px-4 font-mono font-bold text-gray-400">#<?= $p['id'] ?></td>
                            <td class="py-3 px-4">
                                <div class="flex items-center space-x-3">
                                    <div class="w-10 h-10 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0 border border-gray-200">
                                        <?php if (!empty($p['image_url'])): ?>
                                            <img src="<?= e($p['image_url']) ?>" alt="<?= e($p['name']) ?>" class="w-full h-full object-cover">
                                        <?php else: ?>
                                            <div class="w-full h-full flex items-center justify-center text-base">🛍️</div>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <p class="font-bold text-gray-900"><?= e($p['name']) ?></p>
                                        <p class="text-[10px] text-gray-400 line-clamp-1 max-w-xs"><?= e($p['description']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="bg-indigo-50 text-indigo-700 px-2 py-0.5 rounded text-[10px] font-semibold">
                                    <?= e($p['category_name']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-gray-900">
                                Rp <?= number_format($p['price'], 0, ',', '.') ?>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded font-bold <?= $p['stock'] <= 5 ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' ?>">
                                    <?= $p['stock'] ?> pcs
                                </span>
                            </td>
                            <td class="py-3 px-4 text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <!-- Edit Link -->
                                    <a href="product_edit.php?id=<?= $p['id'] ?>" 
                                       class="bg-blue-50 hover:bg-blue-100 text-blue-700 px-2.5 py-1 rounded font-semibold transition">
                                        Ubah
                                    </a>

                                    <!-- Delete Button (POST + CSRF Protected) -->
                                    <form action="product_delete.php" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus produk ini?');" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <button type="submit" 
                                                class="bg-rose-50 hover:bg-rose-100 text-rose-700 px-2.5 py-1 rounded font-semibold transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
