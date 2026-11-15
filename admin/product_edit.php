<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: products.php");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    set_flash('error', 'Produk tidak ditemukan!');
    header("Location: products.php");
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan CSRF tidak valid!";
    } else {
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $stock = filter_var($_POST['stock'] ?? 0, FILTER_VALIDATE_INT);
        $imageUrl = trim($_POST['image_url'] ?? '');

        if ($categoryId <= 0 || empty($name) || empty($description) || $price === false || $stock === false) {
            $error = "Semua kolom bertanda bintang wajib diisi dengan format yang benar!";
        } elseif ($price <= 0) {
            $error = "Harga produk harus lebih besar dari 0!";
        } elseif ($stock < 0) {
            $error = "Jumlah stok tidak boleh bernilai negatif!";
        } else {
            // Prepared Statement (Anti SQL Injection)
            $updateStmt = $pdo->prepare("UPDATE products 
                                         SET category_id = ?, name = ?, description = ?, price = ?, stock = ?, image_url = ? 
                                         WHERE id = ?");
            $updateStmt->execute([
                $categoryId,
                $name,
                $description,
                $price,
                $stock,
                !empty($imageUrl) ? $imageUrl : null,
                $id
            ]);

            set_flash('success', "Produk '" . e($name) . "' berhasil diperbarui!");
            header("Location: products.php");
            exit;
        }
    }
}

$pageTitle = "Ubah Produk #" . $product['id'];
require_once __DIR__ . '/header.php';
?>

<div class="max-w-2xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl font-black text-gray-900">Ubah Produk: <?= e($product['name']) ?></h1>
        <a href="products.php" class="text-xs font-semibold text-gray-500 hover:text-gray-800">&larr; Batal & Kembali</a>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <p class="text-xs text-red-700"><?= e($error) ?></p>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6 sm:p-8">
        <form action="product_edit.php?id=<?= $id ?>" method="POST" class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Kategori Produk *</label>
                <select name="category_id" required class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500">
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= ((int)$product['category_id'] === $cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Nama Produk *</label>
                <input type="text" name="name" required value="<?= e($product['name']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500">
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Harga (Rp) *</label>
                    <input type="number" step="1000" min="1" name="price" required value="<?= (int)$product['price'] ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Jumlah Stok *</label>
                    <input type="number" min="0" name="stock" required value="<?= (int)$product['stock'] ?>"
                           class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">URL Gambar Produk (Opsional)</label>
                <input type="url" name="image_url" value="<?= e($product['image_url']) ?>"
                       class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-gray-700 uppercase mb-1">Deskripsi Lengkap *</label>
                <textarea name="description" required rows="4"
                          class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs focus:ring-2 focus:ring-indigo-500"><?= e($product['description']) ?></textarea>
            </div>

            <div class="pt-4 flex justify-end space-x-3">
                <a href="products.php" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg text-xs font-semibold hover:bg-gray-50">
                    Batal
                </a>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-xs font-semibold shadow">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
