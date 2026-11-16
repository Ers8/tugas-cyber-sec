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
            $error = "Semua kolom formulir wajib diisi.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Format alamat email tidak valid.";
        } elseif (strlen($password) < 8) {
            $error = "Kata sandi minimal harus 8 karakter.";
        } elseif ($password !== $passwordConfirm) {
            $error = "Konfirmasi kata sandi tidak cocok.";
        } else {
            // 3. Cek apakah email sudah terdaftar (Anti SQLi via Prepared Statement)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = "Alamat email ini sudah terdaftar. Silakan masuk atau gunakan email lain.";
            } else {
                // 4. Hashing Password dengan Bcrypt (Wajib Poin 3b)
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);

                // 5. Simpan user baru (Role dikunci ke 'customer')
                $insertStmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'customer')");
                $insertStmt->execute([$name, $email, $hashedPassword]);

                set_flash('success', "Pendaftaran berhasil. Silakan masuk menggunakan akun baru Anda.");
                header("Location: login.php");
                exit;
            }
        }
    }
}

$pageTitle = "Daftar Akun";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-sm mx-auto my-10 bg-white p-6 sm:p-8 rounded-xl border border-zinc-200">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-zinc-900 tracking-tight">Daftar Akun</h2>
        <p class="text-xs text-zinc-500 mt-1">Buat akun untuk memulai transaksi belanja aman.</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 bg-rose-50 border border-rose-200 p-3 rounded-lg text-xs text-rose-800">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form action="register.php" method="POST" class="space-y-4 text-xs">
        <?= csrf_field() ?>

        <div>
            <label class="block font-medium text-zinc-700 mb-1">Nama Lengkap</label>
            <input type="text" name="name" required value="<?= isset($_POST['name']) ? e($_POST['name']) : '' ?>"
                   class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:outline-none focus:ring-1 focus:ring-zinc-900 text-xs"
                   placeholder="Nama Anda">
        </div>

        <div>
            <label class="block font-medium text-zinc-700 mb-1">Email</label>
            <input type="email" name="email" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>"
                   class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:outline-none focus:ring-1 focus:ring-zinc-900 text-xs"
                   placeholder="nama@email.com">
        </div>

        <div>
            <label class="block font-medium text-zinc-700 mb-1">Kata Sandi (Min. 8 karakter)</label>
            <input type="password" name="password" required minlength="8"
                   class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:outline-none focus:ring-1 focus:ring-zinc-900 text-xs"
                   placeholder="••••••••">
        </div>

        <div>
            <label class="block font-medium text-zinc-700 mb-1">Konfirmasi Kata Sandi</label>
            <input type="password" name="password_confirm" required minlength="8"
                   class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:outline-none focus:ring-1 focus:ring-zinc-900 text-xs"
                   placeholder="••••••••">
        </div>

        <button type="submit" 
                class="w-full bg-zinc-900 hover:bg-zinc-800 text-white font-medium py-2 rounded-lg transition text-xs mt-2">
            Daftar Akun
        </button>
    </form>

    <div class="mt-5 pt-5 border-t border-zinc-100 text-center text-xs text-zinc-500">
        Sudah memiliki akun? 
        <a href="login.php" class="text-zinc-900 font-semibold hover:underline">Masuk</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
