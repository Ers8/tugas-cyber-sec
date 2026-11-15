<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/security.php';

// Proteksi Wajib: Hanya user dengan role 'admin' yang bisa mengakses folder admin/
require_admin('../index.php');

$currentUser = auth_user();
$flash = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? e($pageTitle) . ' - ' : '' ?>Admin Panel | <?= e(env('APP_NAME', 'Secure E-Commerce')) ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; }
    </style>
</head>
<body class="bg-gray-100 text-gray-800 flex flex-col min-h-screen">

    <!-- NAVBAR ADMIN -->
    <header class="bg-gray-900 text-white shadow-md border-b border-gray-800 sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                
                <div class="flex items-center space-x-3">
                    <a href="index.php" class="flex items-center space-x-2 text-lg font-black tracking-tight text-white hover:text-amber-400 transition">
                        <span class="p-1 bg-amber-500 rounded text-gray-950 font-bold text-sm">ADMIN</span>
                        <span>Secure<span class="text-amber-400">Shop</span></span>
                    </a>
                </div>

                <nav class="hidden md:flex items-center space-x-1">
                    <a href="index.php" class="text-gray-300 hover:text-white hover:bg-gray-800 px-3 py-2 rounded-lg text-xs font-semibold transition">
                        📊 Dashboard Laporan
                    </a>
                    <a href="products.php" class="text-gray-300 hover:text-white hover:bg-gray-800 px-3 py-2 rounded-lg text-xs font-semibold transition">
                        🛍️ Kelola Produk (CRUD)
                    </a>
                    <a href="orders.php" class="text-gray-300 hover:text-white hover:bg-gray-800 px-3 py-2 rounded-lg text-xs font-semibold transition">
                        📦 Kelola Pesanan
                    </a>
                    <a href="export_csv.php" class="text-emerald-400 hover:text-emerald-300 hover:bg-gray-800 px-3 py-2 rounded-lg text-xs font-semibold transition flex items-center space-x-1">
                        <span>📥</span>
                        <span>Ekspor CSV</span>
                    </a>
                </nav>

                <div class="flex items-center space-x-3">
                    <a href="../index.php" class="text-xs font-semibold text-indigo-300 hover:text-white bg-indigo-950 px-3 py-1.5 rounded-lg border border-indigo-800 transition">
                        &larr; Lihat Toko Publik
                    </a>

                    <div class="text-right hidden sm:block">
                        <p class="text-xs text-white font-bold leading-tight"><?= e($currentUser['name']) ?></p>
                        <span class="text-[10px] text-amber-400 uppercase font-bold tracking-wider">Super Administrator</span>
                    </div>

                    <a href="../logout.php" class="text-red-400 hover:text-red-200 text-xs font-semibold p-1.5 rounded-lg hover:bg-gray-800 transition" title="Logout">
                        🚪
                    </a>
                </div>

            </div>
        </div>
    </header>

    <!-- NOTIFIKASI FLASH ALERT -->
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
                <p class="text-sm font-medium"><?= e($flash['message']) ?></p>
                <button onclick="this.parentElement.remove()" class="text-gray-400 hover:text-gray-600">&times;</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- MAIN ADMIN -->
    <main class="flex-grow max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 w-full">
