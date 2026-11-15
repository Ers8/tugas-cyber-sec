<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verifikasi CSRF Token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan CSRF tidak valid. Silakan coba lagi.";
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $passwordConfirm = $_POST['password_confirm'] ?? '';

        // 2. Validasi Input Lengkap
        if (empty($name) || empty($email) || empty($password)) {
            $error = "Semua kolom formulir wajib diisi!";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format alamat email tidak valid!";
        } elseif (strlen($password) < 8) {
            $error = "Kata sandi minimal harus 8 karakter!";
        } elseif ($password !== $passwordConfirm) {
            $error = "Konfirmasi kata sandi tidak cocok!";
        } else {
            // 3. Cek apakah email sudah terdaftar (Anti SQLi via Prepared Statement)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Alamat email ini sudah terdaftar. Silakan gunakan email lain atau login.";
            } else {
                // 4. Hashing Password dengan Bcrypt (Wajib Poin 3b)
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                // 5. Simpan user baru (Role dikunci secara aman ke 'customer' untuk mencegah Privilege Escalation)
                $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
                $insertStmt->execute([$name, $email, $hashedPassword]);

                set_flash('success', "Pendaftaran berhasil! Silakan login dengan akun baru Anda.");
                header("Location: login.php");
                exit;
            }
        }
    }
}

$pageTitle = "Daftar Akun Baru";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto my-12 bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-12 h-12 bg-emerald-100 rounded-full text-emerald-700 text-2xl mb-3">
            ✨
        </div>
        <h2 class="text-2xl font-bold text-gray-900">Buat Akun Baru</h2>
        <p class="text-sm text-gray-500 mt-1">Kata sandi Anda akan diamankan dengan hashing Bcrypt</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <p class="text-sm text-red-700"><?= e($error) ?></p>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST" class="space-y-4">
        <?= csrf_field() ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Nama Lengkap</label>
            <input type="text" name="name" required value="<?= isset($_POST['name']) ? e($_POST['name']) : '' ?>"
                   class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                   placeholder="Contoh: Ahmad Fauzi">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Email</label>
            <input type="email" name="email" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>"
                   class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                   placeholder="nama@email.com">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Kata Sandi (Min. 8 karakter)</label>
            <input type="password" name="password" required minlength="8"
                   class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                   placeholder="••••••••">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Ulangi Kata Sandi</label>
            <input type="password" name="password_confirm" required minlength="8"
                   class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                   placeholder="••••••••">
        </div>

        <button type="submit" 
                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-lg shadow transition text-sm">
            Daftar Sekarang
        </button>
    </form>

    <div class="mt-6 pt-6 border-t border-gray-100 text-center text-sm text-gray-500">
        Sudah memiliki akun? 
        <a href="login.php" class="text-indigo-600 font-semibold hover:underline">Masuk di sini</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
