<?php
/**
 * Header Include
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

$cartCount = getCartCount();
$categories = getCategories();
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle . ' - ' : '' ?><?= getSetting('site_name', 'MCS') ?></title>
    <meta name="description" content="<?= isset($pageDescription) ? $pageDescription : getSetting('site_tagline', 'Premium Footwear in Pakistan') ?>">
    <meta name="generator" content="SkelerSecurity">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="<?= url('favicon.svg') ?>">
<link rel="apple-touch-icon" href="<?= url('favicon.svg') ?>">
    
    <!-- Tailwind CSS (Development) -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Slick Slider -->
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.css"/>
    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick-theme.css"/>
    
    <!-- Scripts -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/slick-carousel@1.8.1/slick/slick.min.js"></script>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
        
        /* Banner Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        .animate-fade-in { animation: fadeIn 0.8s ease-out forwards; }
        .animate-fade-in-delay { opacity: 0; animation: fadeIn 0.8s ease-out 0.2s forwards; }
        .animate-fade-in-delay-2 { opacity: 0; animation: fadeIn 0.8s ease-out 0.4s forwards; }
        .animate-float { animation: float 4s ease-in-out infinite; }

        /* Text Outline Effect - Theme Friendly */
        .text-outline {
            -webkit-text-stroke: 1px rgba(193, 18, 31, 0.08);
            color: transparent;
        }

        /* Slick Custom Styling */
        .slick-slide {
            margin: 0 10px;
        }
        .slick-list {
            margin: 0 -10px;
        }
        .slick-dots {
            bottom: -35px;
            z-index: 30;
            pointer-events: auto;
        }
        .slick-dots li {
            pointer-events: auto;
        }
        .slick-dots li button:before {
            font-size: 12px;
            color: #C1121F;
            opacity: 0.3;
        }
        .slick-dots li.slick-active button:before {
            color: #C1121F;
            opacity: 1;
        }
        .inner-dots-container .slick-dots {
            position: relative;
            bottom: 0;
            text-align: left;
            padding: 0;
            margin: 0;
            display: flex !important;
            align-items: center;
        }
        .inner-dots-container .slick-dots li {
            margin: 0 4px 0 0;
            width: 10px;
            height: 10px;
            display: block;
        }
        .inner-dots-container .slick-dots li button {
            width: 10px;
            height: 10px;
            padding: 0;
        }
        .inner-dots-container .slick-dots li button:before {
            font-size: 10px;
            color: #C1121F;
            opacity: 0.2;
        }
        .inner-dots-container .slick-dots li.slick-active button:before {
            color: #C1121F;
            opacity: 1;
        }
        .inner-banner-carousel, 
        .inner-banner-carousel .slick-list, 
        .inner-banner-carousel .slick-track, 
        .inner-banner-carousel .slick-slide > div {
            height: 100%;
        }
    </style>
</head>
<!-- SkelerSecurity -->
<body class="font-sans text-[#111111]">
    <header class="fixed top-0 left-0 right-0 bg-white z-50">
        <!-- Top Bar -->
        <div class="bg-[#111111] text-white">
            <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
                <div class="h-10 flex items-center justify-between text-sm">
                    <div class="flex items-center gap-2">
                        <i class="fas fa-phone w-4 h-4"></i>
                        <span class="hidden sm:inline">Free shipping above Rs 3000</span>
                        <span class="sm:hidden">Free shipping Rs 3000+</span>
                    </div>
                    <div class="flex items-center gap-6">
                        <button class="hover:text-[#C1121F] transition-colors" onclick="alert('Wishlist coming soon!')" type="button">
                            <i class="fas fa-heart w-5 h-5"></i>
                        </button>
                        <a class="hover:text-[#C1121F] transition-colors" href="<?= url('Admin/') ?>">
    <i class="fas fa-user w-5 h-5"></i>
</a>
</div>
</div>
</div>
</div>

<!-- Main Navigation -->
<div class="border-b border-[rgba(0,0,0,0.1)]">
<div class="max-w-[1440px] mx-auto px-4 lg:px-20">
<div class="h-20 flex items-center justify-between">
    <a href="<?= url('index.php') ?>">
        <img src="<?= url('mcs-logo.svg') ?>" alt="MCS" class="h-10 w-auto">
    </a>
    
    <nav class="hidden lg:flex items-center gap-12">
        <?php foreach ($categories as $cat): ?>
        <a class="hover:text-[#C1121F] transition-colors" href="<?= url('category.php?slug=' . $cat['slug']) ?>">
            <?= $cat['name'] ?>
        </a>
        <?php endforeach; ?>
    </nav>
    
    <div class="flex items-center gap-4">
        <button class="hover:text-[#C1121F] transition-colors">
            <i class="fas fa-search w-5 h-5"></i>
        </button>
        <a class="relative hover:text-[#C1121F] transition-colors" href="<?= url('cart.php') ?>">
            <i class="fas fa-shopping-cart w-5 h-5"></i>
            <?php if ($cartCount > 0): ?>
            <span class="absolute -top-2 -right-2 bg-[#C1121F] text-white text-xs w-5 h-5 rounded-full flex items-center justify-center">
                <?= $cartCount ?>
            </span>
            <?php endif; ?>
        </a>
        <button class="lg:hidden hover:text-[#C1121F] transition-colors" onclick="toggleMobileMenu()">
            <i class="fas fa-bars w-6 h-6"></i>
        </button>
    </div>
</div>
</div>
</div>

<!-- Mobile Menu -->
<div id="mobile-menu" class="hidden lg:hidden border-t border-[rgba(0,0,0,0.1)] bg-white">
<div class="max-w-[1440px] mx-auto px-4 py-4">
<nav class="flex flex-col gap-4">
    <?php foreach ($categories as $cat): ?>
    <a class="hover:text-[#C1121F] transition-colors" href="<?= url('category.php?slug=' . $cat['slug']) ?>">
        <?= $cat['name'] ?>
    </a>
    <?php endforeach; ?>
</nav>
</div>
</div>
</header>
    
    <script>
        function toggleMobileMenu() {
            const menu = document.getElementById('mobile-menu');
            menu.classList.toggle('hidden');
        }
    </script>
