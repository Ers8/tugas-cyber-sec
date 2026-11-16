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

$pageTitle = "Katalog Produk";
require_once __DIR__ . '/header.php';
?>

<div class="mb-6 flex flex-wrap items-center justify-between gap-4">
    <div>
        <h1 class="text-xl font-bold text-zinc-900">Katalog Produk</h1>
        <p class="text-xs text-zinc-500 mt-0.5">Kelola data, stok, dan harga produk toko.</p>
    </div>
    <a href="product_add.php" class="bg-zinc-900 hover:bg-zinc-800 text-white text-xs font-medium px-3.5 py-1.5 rounded-lg transition">
        + Tambah Produk
    </a>
</div>

<!-- Form Pencarian Admin -->
<div class="mb-5 max-w-sm">
    <form action="products.php" method="GET" class="flex gap-2">
        <input type="text" name="q" value="<?= e($search) ?>" placeholder="Cari produk..."
               class="flex-1 px-3 py-1.5 border border-zinc-300 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-zinc-900">
        <button type="submit" class="bg-white border border-zinc-300 hover:bg-zinc-50 text-zinc-700 px-3 py-1.5 rounded-lg text-xs font-medium">
            Cari
        </button>
        <?php if (!empty($search)): ?>
            <a href="products.php" class="text-zinc-400 hover:text-zinc-700 text-xs flex items-center px-2">Reset</a>
        <?php endif; ?>
    </form>
</div>

<!-- Tabel CRUD Produk -->
<div class="bg-white rounded-xl border border-zinc-200 overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-xs text-zinc-600">
            <thead class="bg-zinc-50 text-zinc-400 uppercase font-bold text-[10px] border-b border-zinc-200">
                <tr>
                    <th class="py-2.5 px-3">ID</th>
                    <th class="py-2.5 px-3">Produk</th>
                    <th class="py-2.5 px-3">Kategori</th>
                    <th class="py-2.5 px-3 text-right">Harga</th>
                    <th class="py-2.5 px-3 text-center">Stok</th>
                    <th class="py-2.5 px-3 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-zinc-100">
                <?php if (empty($products)): ?>
                    <tr><td colspan="6" class="py-8 text-center text-zinc-400">Belum ada produk yang cocok.</td></tr>
                <?php else: ?>
                    <?php foreach ($products as $p): ?>
                        <tr class="hover:bg-zinc-50/50 transition">
                            <td class="py-3 px-3 font-mono text-zinc-400">#<?= $p['id'] ?></td>
                            <td class="py-3 px-3">
                                <div class="flex items-center space-x-3">
                                    <div class="w-8 h-8 bg-zinc-100 rounded overflow-hidden flex-shrink-0 border border-zinc-200">
                                        <?php if (!empty($p['image_url'])): ?>
                                            <img src="<?= e(image_url($p['image_url'], true)) ?>" alt="<?= e($p['name']) ?>" class="w-full h-full object-cover">
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <p class="font-medium text-zinc-900"><?= e($p['name']) ?></p>
                                        <p class="text-[10px] text-zinc-400 line-clamp-1 max-w-xs"><?= e($p['description']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3">
                                <span class="bg-zinc-100 text-zinc-600 px-2 py-0.5 rounded text-[10px] font-medium border border-zinc-200/60">
                                    <?= e($p['category_name']) ?>
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right font-medium text-zinc-900">
                                Rp <?= number_format($p['price'], 0, ',', '.') ?>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <span class="text-[11px] font-medium <?= $p['stock'] <= 5 ? 'text-amber-700' : 'text-zinc-600' ?>">
                                    <?= $p['stock'] ?> unit
                                </span>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <div class="flex items-center justify-center space-x-2">
                                    <a href="product_edit.php?id=<?= $p['id'] ?>" 
                                       class="text-zinc-600 hover:text-zinc-900 font-medium underline text-[11px]">
                                        Ubah
                                    </a>

                                    <form action="product_delete.php" method="POST" onsubmit="return confirm('Hapus produk ini?');" class="inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                        <button type="submit" 
                                                class="text-rose-600 hover:text-rose-800 font-medium underline text-[11px]">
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
