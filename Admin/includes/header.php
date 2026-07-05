<?php
/**
 * Admin Header Include
 */
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/functions.php';

// Check if admin is logged in
$isAdminLoggedIn = mcs_session_has('admin_logged_in') && mcs_session_get('admin_logged_in') === true;

// Get stats for sidebar
$stats = getDashboardStats();
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?>MCS Admin</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= url('favicon.svg') ?>">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        .animate-fade-in { animation: fadeIn 0.3s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
    </style>
</head>
<body class="bg-[#F8F9FB] h-screen overflow-hidden">
    <div class="flex h-full">
        <!-- Sidebar -->
        <aside class="w-64 bg-[#111111] text-white flex flex-col flex-shrink-0">
            <div class="p-6">
                <a href="<?= url('Admin/index.php') ?>" class="block">
                    <img src="<?= url('mcs-logo.svg') ?>" alt="MCS" class="h-8 w-auto brightness-0 invert">
                </a>
                <p class="text-gray-400 text-sm mt-1">Admin Panel</p>
            </div>
            
            <?php if ($isAdminLoggedIn): ?>
            <nav class="mt-6 flex-1 overflow-y-auto">
                <a href="<?= url('Admin/index.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'index.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-home w-5"></i>
                    <span>Dashboard</span>
                </a>
                <a href="<?= url('Admin/products.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'products.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-box w-5"></i>
                    <span>Products</span>
                    <span class="ml-auto bg-[#C1121F] text-xs px-2 py-0.5 rounded-full text-white"><?= $stats['total_products'] ?></span>
                </a>
                <a href="<?= url('Admin/categories.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'categories.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-tags w-5"></i>
                    <span>Categories</span>
                </a>
                <a href="<?= url('Admin/orders.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= in_array($currentPage, ['orders.php', 'order-details.php']) ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-shopping-bag w-5"></i>
                    <span>Orders</span>
                    <?php if ($stats['pending_orders'] > 0): ?>
                    <span class="ml-auto bg-[#C1121F] text-xs px-2 py-0.5 rounded-full text-white"><?= $stats['pending_orders'] ?></span>
                    <?php endif; ?>
                </a>
                <a href="<?= url('Admin/order-tracking.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'order-tracking.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-truck w-5"></i>
                    <span>Tracking</span>
                </a>
                <a href="<?= url('Admin/banners.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'banners.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-image w-5"></i>
                    <span>Banners</span>
                </a>
                <a href="<?= url('Admin/subscribers.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'subscribers.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-envelope w-5"></i>
                    <span>Subscribers</span>
                </a>
                <a href="<?= url('Admin/settings.php') ?>" 
                   class="flex items-center gap-3 px-6 py-3 hover:bg-white/10 transition-colors <?= $currentPage === 'settings.php' ? 'bg-white/10 border-r-4 border-[#C1121F]' : 'text-gray-400' ?>">
                    <i class="fas fa-cog w-5"></i>
                    <span>Settings</span>
                </a>
            </nav>
            <?php endif; ?>
            
            <div class="p-6 border-t border-white/10">
                <?php if ($isAdminLoggedIn): ?>
                <a href="<?= url('Admin/logout.php') ?>" 
                   class="flex items-center gap-3 text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-sign-out-alt w-5"></i>
                    <span>Logout</span>
                </a>
                <?php else: ?>
                <a href="<?= url('Admin/login.php') ?>" 
                   class="flex items-center gap-3 text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-sign-in-alt w-5"></i>
                    <span>Admin Login</span>
                </a>
                <?php endif; ?>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-1 flex flex-col min-w-0 h-full">
            <!-- Top Bar -->
            <header class="bg-white border-b border-[rgba(0,0,0,0.1)] px-8 py-4 flex items-center justify-between sticky top-0 z-10 flex-shrink-0">
                <h1 class="text-2xl font-bold text-[#111111]"><?= isset($pageTitle) ? $pageTitle : 'Dashboard' ?></h1>
                <div class="flex items-center gap-4">
                    <a href="<?= url('index.php') ?>" target="_blank" 
                       class="flex items-center gap-2 text-[#6B7280] hover:text-[#C1121F] transition-colors">
                        <i class="fas fa-external-link-alt"></i>
                        <span class="hidden sm:inline">View Site</span>
                    </a>
                    <?php if ($isAdminLoggedIn): ?>
                    <div class="w-8 h-8 rounded-full bg-[#C1121F] text-white flex items-center justify-center">
                        <i class="fas fa-user"></i>
                    </div>
                    <?php endif; ?>
                </div>
            </header>

            <!-- Page Content -->
            <div class="p-8 overflow-y-auto flex-1">
                <!-- Flash Messages In-Place -->
                <?php if ($error = flash('error')): ?>
                <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 rounded-lg flex items-center gap-2 animate-fade-in">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?= $error ?></span>
                </div>
                <?php endif; ?>

                <?php if ($success = flash('success')): ?>
                <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-600 rounded-lg flex items-center gap-2 animate-fade-in">
                    <i class="fas fa-check-circle"></i>
                    <span><?= $success ?></span>
                </div>
                <?php endif; ?>