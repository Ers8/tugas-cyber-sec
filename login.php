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
            $error = "Email dan password wajib diisi!";
        } else {
            // 2. Cek Rate Limiting (Pencegahan Brute-Force)
            if (!check_login_rate_limit($pdo, $email, 5, 5)) {
                $error = "Terlalu banyak percobaan login gagal. Demi keamanan, akun/IP Anda dibatasi sementara selama 5 menit.";
            } else {
                // 3. Query dengan PDO Prepared Statement (Anti SQL Injection)
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
                $stmt->execute([$email]);
                $user = $stmt->fetch();

                // 4. Verifikasi Password Hashing Bcrypt
                if ($user && password_verify($password, $user['password'])) {
                    // Bersihkan log percobaan login gagal
                    clear_login_attempts($pdo, $email);

                    // Mencegah Session Fixation
                    session_regenerate_id(true);

                    // Simpan data sesi pengguna
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['role'];

                    set_flash('success', "Selamat datang kembali, " . e($user['name']) . "!");
                    
                    if ($user['role'] === 'admin') {
                        header("Location: admin/index.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit;
                } else {
                    // Catat percobaan login gagal untuk rate limiter
                    record_login_attempt($pdo, $email);
                    $error = "Email atau password yang Anda masukkan salah!";
                }
            }
        }
    }
}

$pageTitle = "Login Akun";
require_once __DIR__ . '/includes/header.php';
?>

<div class="max-w-md mx-auto my-12 bg-white p-8 rounded-2xl shadow-sm border border-gray-100">
    <div class="text-center mb-6">
        <div class="inline-flex items-center justify-center w-12 h-12 bg-indigo-100 rounded-full text-indigo-700 text-2xl mb-3">
            🔐
        </div>
        <h2 class="text-2xl font-bold text-gray-900">Masuk ke Akun Anda</h2>
        <p class="text-sm text-gray-500 mt-1">Sistem terlindungi enkripsi dan rate limiter</p>
    </div>

    <?php if ($error): ?>
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 p-4 rounded-r-lg">
            <p class="text-sm text-red-700"><?= e($error) ?></p>
        </div>
    <?php endif; ?>

    <form action="login.php" method="POST" class="space-y-4">
        <?= csrf_field() ?>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Alamat Email</label>
            <input type="email" name="email" required value="<?= isset($_POST['email']) ? e($_POST['email']) : '' ?>"
                   class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                   placeholder="nama@email.com">
        </div>

        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-1">Kata Sandi</label>
            <input type="password" name="password" required
                   class="w-full px-4 py-2.5 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 text-sm"
                   placeholder="••••••••">
        </div>

        <button type="submit" 
                class="w-full bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-2.5 rounded-lg shadow transition text-sm">
            Masuk Sekarang
        </button>
    </form>

    <div class="mt-6 pt-6 border-t border-gray-100 text-center text-sm text-gray-500">
        Belum memiliki akun? 
        <a href="register.php" class="text-indigo-600 font-semibold hover:underline">Daftar Akun Baru</a>
    </div>

    <div class="mt-4 p-3 bg-indigo-50 rounded-lg text-xs text-indigo-900">
        <strong>💡 Info Akun Uji Coba:</strong><br>
        • Admin: <span class="font-mono">admin@ecommerce.test</span> (Pass: <span class="font-mono">Password123!</span>)<br>
        • Customer: <span class="font-mono">customer@ecommerce.test</span> (Pass: <span class="font-mono">Password123!</span>)
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
