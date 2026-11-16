<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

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

        if ($categoryId <= 0 || empty($name) || empty($description) || $price === false || $stock === false) {
            $error = "Semua kolom bertanda bintang wajib diisi dengan format yang benar!";
        } elseif ($price <= 0) {
            $error = "Harga produk harus lebih besar dari 0!";
        } elseif ($stock < 0) {
            $error = "Jumlah stok tidak boleh bernilai negatif!";
        } else {
            // Proses Unggah Gambar Secara Aman (Secure File Upload)
            $uploadError = '';
            $uploadedImagePath = upload_product_image('image_file', $uploadError);

            if ($uploadedImagePath === false) {
                // Terjadi kesalahan validasi berkas
                $error = $uploadError;
            } else {
                // Prepared Statement (Anti SQL Injection)
                $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, price, stock, image_url) 
                                       VALUES (?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $categoryId,
                    $name,
                    $description,
                    $price,
                    $stock,
                    $uploadedImagePath
                ]);

                set_flash('success', "Produk '" . e($name) . "' berhasil ditambahkan ke katalog!");
                header("Location: products.php");
                exit;
            }
        }
    }
}

$pageTitle = "Tambah Produk";
require_once __DIR__ . '/header.php';
?>

<div class="max-w-xl mx-auto">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-xl font-bold text-zinc-900">Tambah Produk</h1>
        <a href="products.php" class="text-xs font-medium text-zinc-500 hover:text-zinc-900">&larr; Kembali</a>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 bg-rose-50 border border-rose-200 p-3 rounded-lg text-xs text-rose-800">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <div class="bg-white rounded-xl border border-zinc-200 p-6 text-xs">
        <form action="product_add.php" method="POST" enctype="multipart/form-data" class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label class="block font-medium text-zinc-700 mb-1">Kategori Produk *</label>
                <select name="category_id" required class="w-full px-3 py-2 border border-zinc-300 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-zinc-900">
                    <option value="">-- Pilih Kategori --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>" <?= (isset($_POST['category_id']) && (int)$_POST['category_id'] === $cat['id']) ? 'selected' : '' ?>>
                            <?= e($cat['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block font-medium text-zinc-700 mb-1">Nama Produk *</label>
                <input type="text" name="name" required value="<?= isset($_POST['name']) ? e($_POST['name']) : '' ?>"
                       class="w-full px-3 py-2 border border-zinc-300 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-zinc-900"
                       placeholder="Contoh: SSD NVMe 1TB">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-medium text-zinc-700 mb-1">Harga (Rp) *</label>
                    <input type="number" min="0" step="1" name="price" required value="<?= isset($_POST['price']) ? e($_POST['price']) : '' ?>"
                           class="w-full px-3 py-2 border border-zinc-300 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-zinc-900"
                           placeholder="Contoh: 13000000">
                </div>
                <div>
                    <label class="block font-medium text-zinc-700 mb-1">Jumlah Stok *</label>
                    <input type="number" min="0" name="stock" required value="<?= isset($_POST['stock']) ? e($_POST['stock']) : '10' ?>"
                           class="w-full px-3 py-2 border border-zinc-300 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-zinc-900">
                </div>
            </div>

            <div>
                <label class="block font-medium text-zinc-700 mb-1">Pilih Berkas Gambar Produk</label>
                <input type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp"
                       class="w-full px-3 py-1.5 border border-zinc-300 rounded-lg text-xs bg-white text-zinc-600 file:mr-3 file:py-1 file:px-2.5 file:rounded file:border-0 file:text-xs file:font-medium file:bg-zinc-100 file:text-zinc-700 hover:file:bg-zinc-200 cursor-pointer">
                <span class="text-[10px] text-zinc-400 mt-1 block">Format yang didukung: JPG, JPEG, PNG, WEBP (Maksimal 2 MB).</span>
            </div>

            <div>
                <label class="block font-medium text-zinc-700 mb-1">Deskripsi Lengkap *</label>
                <textarea name="description" required rows="4"
                          class="w-full px-3 py-2 border border-zinc-300 rounded-lg text-xs focus:outline-none focus:ring-1 focus:ring-zinc-900"
                          placeholder="Jelaskan spesifikasi produk..."><?= isset($_POST['description']) ? e($_POST['description']) : '' ?></textarea>
            </div>

            <div class="pt-2 flex justify-end space-x-2">
                <a href="products.php" class="px-3.5 py-1.5 border border-zinc-300 text-zinc-700 rounded-lg text-xs font-medium hover:bg-zinc-50">
                    Batal
                </a>
                <button type="submit" class="px-4 py-1.5 bg-zinc-900 hover:bg-zinc-800 text-white rounded-lg text-xs font-medium transition">
                    Simpan Produk
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
