<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/security.php';

// Jika sudah login, redirect sesuai role
if (is_logged_in()) {
    header("Location: " . (is_admin() ? 'admin/index.php' : 'index.php'));
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Verifikasi CSRF Token
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "Token keamanan CSRF tidak valid. Silakan coba lagi.";
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = "Email dan kata sandi wajib diisi.";
        } else {
            // 2. Cek Rate Limiting (Pencegahan Brute-Force)
            if (!check_login_rate_limit($pdo, $email, 5, 5)) {
                $error = "Terlalu banyak percobaan login gagal. Demi keamanan, akun/IP dibatasi sementara selama 5 menit.";
            } else {
                // 3. Query dengan PDO Prepared Statement (Anti SQL Injection)
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // 4. Verifikasi Password Hashing Bcrypt
                if ($user && password_verify($password, $user['password'])) {
                    clear_login_attempts($pdo, $email);
                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];

                    set_flash('success', "Selamat datang, " . e($user['name']) . ".");
                    
                    if ($user['role'] === 'admin') {
                        header("Location: admin/index.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit;
                } else {
                    record_login_attempt($pdo, $email);
                    $error = "Alamat email atau kata sandi tidak sesuai.";
                }
            }
        }
    }
}

$pageTitle = "Masuk";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-sm mx-auto my-10 bg-white p-6 sm:p-8 rounded-xl border border-zinc-200">
    <div class="mb-6">
        <h2 class="text-xl font-bold text-zinc-900 tracking-tight">Masuk</h2>
        <p class="text-xs text-zinc-500 mt-1">Masukkan kredensial akun Anda untuk melanjutkan.</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 bg-rose-50 border border-rose-200 p-3 rounded-lg text-xs text-rose-800">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST" class="space-y-4 text-xs">
        <?= csrf_field() ?>

        <div>
            <label class="block font-medium text-zinc-700 mb-1">Email</label>
            <input type="email" name="email" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>"
                   class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:outline-none focus:ring-1 focus:ring-zinc-900 text-xs"
                   placeholder="nama@email.com">
        </div>

        <div>
            <label class="block font-medium text-zinc-700 mb-1">Kata Sandi</label>
            <input type="password" name="password" required
                   class="w-full px-3 py-2 rounded-lg border border-zinc-300 focus:outline-none focus:ring-1 focus:ring-zinc-900 text-xs"
                   placeholder="••••••••">
        </div>

        <button type="submit" 
                class="w-full bg-zinc-900 hover:bg-zinc-800 text-white font-medium py-2 rounded-lg transition text-xs mt-2">
            Masuk
        </button>
    </form>

    <div class="mt-5 pt-5 border-t border-zinc-100 text-center text-xs text-zinc-500">
        Belum memiliki akun? 
        <a href="register.php" class="text-zinc-900 font-semibold hover:underline">Daftar sekarang</a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
