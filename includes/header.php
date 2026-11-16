<?php
require_once __DIR__ . '/../config/security.php';
$currentUser = auth_user();
$flash = get_flash();

// Hitung total item dalam keranjang belanja
$cartCount = 0;
if (!empty($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $qty) {
        $cartCount += (int)$qty;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?><?= e(env('APP_NAME', 'Secure E-Commerce')) ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>
<body class="bg-zinc-50 text-zinc-800 flex flex-col min-h-screen">

    <!-- NAVBAR MINIMALIS -->
    <header class="bg-white border-b border-zinc-200 sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-16">
                
                <!-- Logo & Brand Minimalis -->
                <div class="flex items-center space-x-6">
                    <a href="index.php" class="text-base font-semibold tracking-tight text-zinc-900 hover:text-zinc-600 transition">
                        Secure<span class="text-zinc-400 font-normal">Store</span>
                    </a>
                    
                    <nav class="hidden sm:flex items-center space-x-5 text-xs font-medium text-zinc-600">
                        <a href="index.php" class="hover:text-zinc-900 transition">Katalog</a>
                        <?php if ($currentUser && $currentUser['role'] !== 'admin'): ?>
                            <a href="orders.php" class="hover:text-zinc-900 transition">Pesanan Saya</a>
                        <?php endif; ?>
                        <?php if ($currentUser && $currentUser['role'] === 'admin'): ?>
                            <a href="admin/index.php" class="text-zinc-900 font-semibold hover:underline">Panel Admin</a>
                        <?php endif; ?>
                    </nav>
                </div>

                <!-- Form Pencarian Minimalis -->
                <div class="hidden md:flex flex-1 max-w-xs mx-6">
                    <form action="index.php" method="GET" class="w-full">
                        <input type="text" name="q" value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>" 
                               placeholder="Cari produk..." 
                               class="w-full bg-zinc-100 text-zinc-800 placeholder-zinc-400 text-xs rounded-lg px-3 py-1.5 focus:outline-none focus:bg-white focus:ring-1 focus:ring-zinc-400 border border-transparent focus:border-zinc-300 transition">
                    </form>
                </div>

                <!-- Menu Navigasi Kanan & Auth -->
                <div class="flex items-center space-x-4">
                    <!-- Keranjang -->
                    <a href="cart.php" class="text-xs font-medium text-zinc-700 hover:text-zinc-900 transition flex items-center space-x-1.5 py-1 px-2.5 rounded-lg border border-zinc-200 hover:border-zinc-300 bg-white">
                        <span>Keranjang</span>
                        <?php if ($cartCount > 0): ?>
                            <span class="bg-zinc-900 text-white text-[10px] font-bold px-1.5 py-0.2 rounded-full">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- User Status -->
                    <?php if ($currentUser): ?>
                        <div class="flex items-center space-x-3 text-xs border-l border-zinc-200 pl-4">
                            <div class="text-right">
                                <span class="font-medium text-zinc-900 block"><?= e($currentUser['name']) ?></span>
                                <span class="text-[10px] text-zinc-400 uppercase tracking-wider"><?= e($currentUser['role']) ?></span>
                            </div>
                            <a href="logout.php" class="text-zinc-500 hover:text-red-600 transition font-medium" title="Logout">
                                Keluar
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="flex items-center space-x-2 border-l border-zinc-200 pl-4 text-xs font-medium">
                            <a href="login.php" class="text-zinc-600 hover:text-zinc-900 px-2.5 py-1 transition">Masuk</a>
                            <a href="register.php" class="bg-zinc-900 hover:bg-zinc-800 text-white px-3 py-1.5 rounded-lg transition">Daftar</a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </header>

    <!-- NOTIFIKASI FLASH ALERT MINIMALIS -->
    <?php if ($flash): ?>
        <div class="max-w-6xl mx-auto px-4 sm:px-6 mt-4">
            <?php 
                $alertClasses = [
                    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
                    'error'   => 'bg-rose-50 border-rose-200 text-rose-900',
                    'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                    'info'    => 'bg-zinc-100 border-zinc-300 text-zinc-800'
                ];
                $class = $alertClasses[$flash['type']] ?? $alertClasses['info'];
            ?>
            <div class="border px-4 py-2.5 rounded-lg text-xs font-medium flex items-center justify-between <?= $class ?>">
                <p><?= e($flash['message']) ?></p>
                <button onclick="this.parentElement.remove()" class="text-zinc-400 hover:text-zinc-700 ml-4 font-bold text-sm leading-none">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- KONTEN UTAMA -->
    <main class="flex-grow max-w-6xl mx-auto px-4 sm:px-6 py-8 w-full">
