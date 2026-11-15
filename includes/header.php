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
        /* Mencegah FOUC dan styling dasar */
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, Cantarell, sans-serif; }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 flex flex-col min-h-screen">

    <!-- NAVBAR UTAMA -->
    <header class="bg-indigo-900 text-white shadow-md sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <!-- Logo & Brand -->
                <div class="flex items-center space-x-3">
                    <a href="index.php" class="flex items-center space-x-2 text-xl font-bold tracking-tight text-white hover:text-indigo-200 transition">
                        <span class="p-1.5 bg-indigo-600 rounded-lg shadow">🛡️</span>
                        <span>Secure<span class="text-indigo-300">Shop</span></span>
                    </a>
                    <span class="hidden md:inline-block px-2 py-0.5 text-xs font-semibold bg-indigo-800 text-indigo-200 rounded border border-indigo-700">CyberSec Edition</span>
                </div>

                <!-- Form Pencarian (PDO Parameterized) -->
                <div class="hidden md:flex flex-1 max-w-md mx-6">
                    <form action="index.php" method="GET" class="w-full relative">
                        <input type="text" name="q" value="<?= isset($_GET['q']) ? e($_GET['q']) : '' ?>" 
                               placeholder="Cari produk terpercaya..." 
                               class="w-full bg-indigo-950/60 text-white placeholder-indigo-300 text-sm rounded-full pl-10 pr-4 py-2 focus:outline-none focus:ring-2 focus:ring-indigo-400 border border-indigo-700">
                        <svg class="w-4 h-4 text-indigo-300 absolute left-3.5 top-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                    </form>
                </div>

                <!-- Menu Navigasi & Auth -->
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-indigo-200 hover:text-white text-sm font-medium transition">Katalog</a>
                    
                    <!-- Keranjang Belanja -->
                    <a href="cart.php" class="relative text-indigo-200 hover:text-white transition flex items-center">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path>
                        </svg>
                        <?php if ($cartCount > 0): ?>
                            <span class="absolute -top-2 -right-2 bg-red-500 text-white text-xs font-bold w-5 h-5 flex items-center justify-center rounded-full shadow animate-pulse">
                                <?= $cartCount ?>
                            </span>
                        <?php endif; ?>
                    </a>

                    <!-- User Auth Info -->
                    <?php if ($currentUser): ?>
                        <div class="flex items-center space-x-3 border-l border-indigo-700 pl-4">
                            <?php if ($currentUser['role'] === 'admin'): ?>
                                <a href="admin/index.php" class="bg-amber-500 hover:bg-amber-600 text-gray-900 text-xs font-bold px-3 py-1.5 rounded-lg shadow transition flex items-center space-x-1">
                                    <span>⚙️</span>
                                    <span>Panel Admin</span>
                                </a>
                            <?php else: ?>
                                <a href="orders.php" class="text-indigo-200 hover:text-white text-sm font-medium transition">Pesanan Saya</a>
                            <?php endif; ?>

                            <div class="text-right hidden sm:block">
                                <p class="text-xs text-indigo-200 font-semibold leading-tight"><?= e($currentUser['name']) ?></p>
                                <span class="text-[10px] uppercase font-bold tracking-wider px-1.5 py-0.5 rounded <?= $currentUser['role'] === 'admin' ? 'bg-amber-400 text-gray-900' : 'bg-indigo-700 text-indigo-100' ?>">
                                    <?= e($currentUser['role']) ?>
                                </span>
                            </div>

                            <a href="logout.php" class="text-red-300 hover:text-red-100 text-sm font-medium transition" title="Logout">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                                </svg>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="flex items-center space-x-2 border-l border-indigo-700 pl-4">
                            <a href="login.php" class="text-indigo-200 hover:text-white text-sm font-medium px-3 py-1.5 rounded-md hover:bg-indigo-800 transition">Masuk</a>
                            <a href="register.php" class="bg-indigo-600 hover:bg-indigo-500 text-white text-sm font-medium px-3.5 py-1.5 rounded-lg shadow transition">Daftar</a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </header>

    <!-- NOTIFIKASI FLASH ALERT (Pesan Sukses / Error) -->
    <?php if ($flash): ?>
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
            <?php 
                $alertClasses = [
                    'success' => 'bg-emerald-50 border-emerald-500 text-emerald-800',
                    'error'   => 'bg-rose-50 border-rose-500 text-rose-800',
                    'warning' => 'bg-amber-50 border-amber-500 text-amber-800',
                    'info'    => 'bg-blue-50 border-blue-500 text-blue-800'
                ];
                $class = $alertClasses[$flash['type']] ?? $alertClasses['info'];
            ?>
            <div class="border-l-4 p-4 rounded-r-lg shadow-sm flex items-center justify-between <?= $class ?>">
                <div class="flex items-center space-x-2">
                    <span class="text-lg">
                        <?= $flash['type'] === 'success' ? '✅' : ($flash['type'] === 'error' ? '⚠️' : 'ℹ️') ?>
                    </span>
                    <p class="text-sm font-medium"><?= e($flash['message']) ?></p>
                </div>
                <button onclick="this.parentElement.remove()" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- KONTEN UTAMA -->
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
