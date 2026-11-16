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
        body { 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
    </style>
</head>
<body class="bg-zinc-100 text-zinc-800 flex flex-col min-h-screen">

    <!-- NAVBAR ADMIN MINIMALIS -->
    <header class="bg-zinc-900 text-white border-b border-zinc-800 sticky top-0 z-50">
        <div class="max-w-6xl mx-auto px-4 sm:px-6">
            <div class="flex items-center justify-between h-16">
                
                <div class="flex items-center space-x-6">
                    <a href="index.php" class="text-sm font-semibold tracking-tight text-white flex items-center space-x-2">
                        <span>SecureStore</span>
                        <span class="text-[10px] uppercase tracking-wider bg-zinc-800 text-zinc-300 px-1.5 py-0.5 rounded border border-zinc-700">Admin</span>
                    </a>

                    <nav class="hidden md:flex items-center space-x-1 text-xs">
                        <a href="index.php" class="text-zinc-300 hover:text-white px-3 py-1.5 rounded-lg hover:bg-zinc-800 transition font-medium">
                            Dashboard
                        </a>
                        <a href="products.php" class="text-zinc-300 hover:text-white px-3 py-1.5 rounded-lg hover:bg-zinc-800 transition font-medium">
                            Katalog Produk
                        </a>
                        <a href="orders.php" class="text-zinc-300 hover:text-white px-3 py-1.5 rounded-lg hover:bg-zinc-800 transition font-medium">
                            Kelola Pesanan
                        </a>
                        <a href="report.php" class="text-zinc-300 hover:text-white px-3 py-1.5 rounded-lg hover:bg-zinc-800 transition font-medium">
                            Laporan
                        </a>
                        <a href="export_csv.php" class="text-zinc-300 hover:text-white px-3 py-1.5 rounded-lg hover:bg-zinc-800 transition font-medium">
                            Ekspor CSV
                        </a>
                    </nav>
                </div>

                <div class="flex items-center space-x-4 text-xs">
                    <a href="../index.php" class="text-zinc-400 hover:text-white transition">
                        &larr; Lihat Toko
                    </a>

                    <div class="border-l border-zinc-800 pl-4 hidden sm:block">
                        <span class="font-medium text-white block leading-tight"><?= e($currentUser['name']) ?></span>
                        <span class="text-[10px] text-zinc-400">Administrator</span>
                    </div>

                    <a href="../logout.php" class="text-zinc-400 hover:text-rose-400 font-medium transition" title="Logout">
                        Keluar
                    </a>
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

    <!-- MAIN ADMIN -->
    <main class="flex-grow max-w-6xl mx-auto px-4 sm:px-6 py-8 w-full">
