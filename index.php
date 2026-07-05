<?php
/**
 * Homepage - MCS E-commerce
 * Simplified customer-friendly design
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$pageTitle = 'Home';
$pageDescription = 'Premium Footwear in Pakistan';
include __DIR__ . '/includes/header.php';

// Helper functions (must be defined before use)

function getCategoryImage($category) {
    if (is_array($category) && isset($category['image']) && !empty($category['image'])) {
        $imageId = $category['image'];
    } else {
        $categoryId = is_array($category) ? $category['id'] : $category;
        $categoryImages = [
            1 => 'photo-1543652711-77eeb35ae548',
            2 => 'photo-1553808373-b2c5b7ddb117',
            3 => 'photo-1669762162480-fb67378e307b',
            4 => 'photo-1612942910539-9ff28b2e00d3',
        ];
        $imageId = $categoryImages[$categoryId] ?? 'photo-1543652711-77eeb35ae548';
    }
    return 'https://images.unsplash.com/' . $imageId . '?w=800&h=1000&fit=crop&q=80';
}

function displayBanner($banner) {
    if (!is_array($banner)) return '';
    
    $mainImage = $banner['image'] ?? 'photo-1543652711-77eeb35ae548';
    $additionalImages = !empty($banner['images']) ? explode(',', $banner['images']) : [];
    $allImages = array_filter(array_unique(array_merge([$mainImage], array_map('trim', $additionalImages))));
    
    $bgColor = $banner['background_color'] ?? '#F8F9FB';
    $textColor = $banner['text_color'] ?? '#111111';
    $buttonColor = $banner['button_color'] ?? '#C1121F';
    ?>
    <div class="group relative mt-16 bg-white rounded-[32px] overflow-hidden shadow-[0_15px_40px_rgba(0,0,0,0.05)] border border-gray-100 transition-all duration-700 hover:shadow-[0_20px_60px_rgba(193,18,31,0.08)]">
        <!-- Subtle Theme Background Elements -->
        <div class="absolute -top-12 -left-12 w-64 h-64 bg-[#C1121F]/5 rounded-full blur-3xl z-0"></div>
        <div class="absolute -bottom-12 right-1/2 w-64 h-64 bg-gray-100 rounded-full blur-3xl z-0"></div>
        
        <!-- Large Outline Text (Subtle) -->
        <div class="absolute -top-6 left-1/4 text-[140px] font-black leading-none select-none pointer-events-none text-outline z-0 uppercase tracking-tighter opacity-100 italic">
            <?= substr($banner['title'], 0, 4) ?>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 relative z-10">
            <!-- Content Side -->
            <div class="lg:col-span-5 p-10 lg:p-20 flex flex-col justify-center border-r border-gray-50 bg-white/50 backdrop-blur-sm">
                <div class="relative">
                    <div class="flex items-center gap-3 mb-6">
                        <span class="w-10 h-[2px] bg-[#C1121F]"></span>
                        <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#C1121F]">Limited Edition</span>
                    </div>
                    
                    <h2 class="text-4xl lg:text-5xl font-black mb-6 leading-[1] tracking-tight uppercase italic text-[#111111]">
                        <?= htmlspecialchars($banner['title']) ?>
                    </h2>
                    
                    <p class="text-gray-500 mb-10 text-lg font-medium leading-relaxed max-w-md">
                        <?= htmlspecialchars($banner['subtitle']) ?>
                    </p>
                    
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-10">
                        <a href="<?= url($banner['button_link']) ?>"
                           class="group/btn relative px-10 py-5 bg-[#111111] rounded-full font-bold text-white text-sm uppercase tracking-wider transition-all duration-300 hover:bg-[#C1121F] hover:scale-105 active:scale-95 shadow-xl hover:shadow-[#C1121F]/30">
                            <span class="relative z-10 flex items-center gap-3">
                                <?= htmlspecialchars($banner['button_text']) ?>
                                <i class="fas fa-chevron-right text-[10px] transition-transform duration-300 group-hover/btn:translate-x-1"></i>
                            </span>
                        </a>
                        
                        <!-- Dots linked via JS -->
                        <div class="inner-dots-container"></div>
                    </div>
                </div>
            </div>
            
            <!-- Image Side -->
            <div class="lg:col-span-7 relative h-[400px] lg:h-auto min-h-[500px] overflow-hidden bg-gray-50">
                <?php if (count($allImages) > 1): ?>
                <div class="inner-banner-carousel h-full w-full">
                    <?php foreach ($allImages as $img): ?>
                    <div class="h-full w-full">
                        <img src="<?= getBannerImageUrl($img, 1500, 800) ?>"
                             alt="Banner Image"
                             class="w-full h-full object-cover block transition-transform duration-1000 group-hover:scale-110">
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                    <img src="<?= getBannerImageUrl($allImages[0], 1500, 800) ?>"
                         alt="<?= htmlspecialchars($banner['title']) ?>"
                         class="w-full h-full object-cover block transition-transform duration-1000 group-hover:scale-110">
                <?php endif; ?>
                
                <!-- Premium Overlay -->
                <div class="absolute inset-0 bg-gradient-to-r from-white/10 to-transparent pointer-events-none"></div>
            </div>
        </div>
    </div>
    <?php
    return '';
}

// Helper function to adjust color brightness
function adjustColor($hex, $percent) {
    $hex = preg_replace('/[^0-9a-f]/i', '', $hex);
    if (strlen($hex) < 6) return $hex;
    
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    
    $r = max(0, min(255, $r + (255 * $percent / 100)));
    $g = max(0, min(255, $g + (255 * $percent / 100)));
    $b = max(0, min(255, $b + (255 * $percent / 100)));
    
    return sprintf('#%02x%02x%02x', $r, $g, $b);
}

// Get all active banners to sort them by position in PHP
try {
    $pdo = getDB();
    $allBanners = $pdo->query("SELECT * FROM banners WHERE is_active = 1 ORDER BY sort_order")->fetchAll();
    
    $heroBanners = [];
    $featuredBanners = [];
    $categoryBanners = [];
    $newArrivalsBanners = [];

    foreach ($allBanners as $banner) {
        if ($banner['position'] === 'hero') {
            $heroBanners[] = $banner;
        } elseif ($banner['position'] === 'home' || $banner['position'] === 'all') {
            $featuredBanners[] = $banner;
        } elseif ($banner['position'] === 'newarrivals') {
            $newArrivalsBanners[] = $banner;
        } elseif ($banner['position'] === 'category') {
            $categoryBanners[] = $banner;
        }
    }
} catch (Exception $e) {
    $heroBanners = [];
    $featuredBanners = [];
    $categoryBanners = [];
    $newArrivalsBanners = [];
}

// Data for sections
$featuredProducts = getFeaturedProducts(8);
$allProducts = getAllProducts(12);
$categories = getCategories();
?>

<main class="pt-[120px]">
    <!-- Hero Section -->
    <?php if (!empty($heroBanners)): ?>
    <section class="hero-carousel overflow-hidden">
        <?php foreach ($heroBanners as $banner): ?>
        <div class="relative h-[500px] lg:h-[650px]">
            <div class="absolute inset-0 bg-gradient-to-r from-black/80 via-black/30 to-transparent z-10"></div>
            <img src="<?= getBannerImageUrl($banner['image'], 1920, 1080) ?>"
                 alt="<?= htmlspecialchars($banner['title']) ?>" 
                 class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0 flex items-center z-20">
                <div class="max-w-[1440px] mx-auto px-4 lg:px-20 w-full">
                    <div class="max-w-[600px]">
                        <h1 class="text-white mb-4 text-4xl sm:text-5xl lg:text-7xl font-bold leading-tight drop-shadow-lg">
                            <?= htmlspecialchars($banner['title']) ?>
                        </h1>
                        <p class="text-white/90 mb-8 text-lg lg:text-xl drop-shadow-md">
                            <?= htmlspecialchars($banner['subtitle']) ?>
                        </p>
                        <?php if (!empty($banner['button_text'])): ?>
                        <div class="flex gap-4">
                            <a href="<?= url($banner['button_link']) ?>"
                               class="px-10 py-4 rounded-full font-bold text-white text-center transition-all duration-300 hover:scale-105 shadow-xl"
                               style="background-color: <?= $banner['button_color'] ?: '#C1121F' ?>;">
                                <?= htmlspecialchars($banner['button_text']) ?>
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </section>
    <?php else: ?>
    <section class="relative h-[500px] lg:h-[600px] bg-gradient-to-r from-[#111111] to-[#333333] overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-r from-black/70 via-black/20 to-transparent"></div>
        <img src="https://images.unsplash.com/photo-1635104782894-09ddfc0360cb?w=1920&h=1080&fit=crop"
             alt="Hero" class="w-full h-full object-cover">
        <div class="absolute inset-0 flex items-center">
            <div class="max-w-[1440px] mx-auto px-4 lg:px-20 w-full">
                <div class="max-w-[500px]">
                    <h1 class="text-white mb-4 text-3xl sm:text-4xl lg:text-5xl font-bold leading-tight">
                        Redefining Everyday Luxury
                    </h1>
                    <p class="text-white/90 mb-6 text-base lg:text-lg">
                        Premium comfort meets modern style.
                    </p>
                    <div class="flex gap-3">
                        <a href="<?= url('category.php?slug=men') ?>"
                           class="bg-[#C1121F] text-white px-6 h-11 rounded-lg flex items-center justify-center hover:bg-[#9B0F18] transition-colors font-medium">
                            Shop Men
                        </a>
                        <a href="<?= url('category.php?slug=women') ?>"
                           class="bg-white text-[#111111] px-6 h-11 rounded-lg flex items-center justify-center hover:bg-gray-100 transition-colors font-medium">
                            Shop Women
                        </a>                    </div>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Featured Products -->
    <section class="py-16 bg-white">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <div class="flex items-end justify-between mb-8">
                <div>
                    <h2 class="text-2xl lg:text-3xl font-bold text-[#111111] mb-1">Featured Products</h2>
                    <p class="text-gray-500 text-sm">Handpicked favorites for you</p>
                </div>
                <a href="<?= url('category.php?slug=all') ?>"
   class="text-[#C1121F] text-sm font-medium hover:underline flex items-center gap-1">
    View All <i class="fas fa-arrow-right"></i>
</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 lg:gap-6">
<?php foreach ($featuredProducts as $product): ?>
<?php $cat = getCategoryById($product['category_id']); ?>
<a class="group block" href="<?= url('product.php?slug=' . $product['slug']) ?>">
    <div class="bg-[#F8F9FB] rounded-xl overflow-hidden aspect-square mb-3 relative">
        <img src="<?= getProductImage($product) ?>"
             alt="<?= $product['name'] ?>"
             loading="lazy"
             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
        
        <?php if ($product['is_featured'] && !$product['original_price']): ?>
        <span class="absolute top-2 left-2 bg-[#111111] text-white px-2 py-1 text-[10px] font-bold rounded">NEW</span>
        <?php endif; ?>
        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
        <span class="absolute top-2 left-2 bg-[#D90429] text-white px-2 py-1 text-[10px] font-bold rounded">SALE</span>
        <?php endif; ?>
        
        <form action="<?= url('cart-add.php') ?>" method="POST" 
              class="absolute bottom-2 left-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <button type="submit" 
                    class="w-full bg-white text-[#111111] py-2 rounded-lg text-sm font-medium hover:bg-[#C1121F] hover:text-white transition-colors shadow-lg">
                Add to Cart
            </button>
        </form>
    </div>
                    <div>
                        <h3 class="font-medium text-[#111111] text-sm mb-1 line-clamp-1 group-hover:text-[#C1121F] transition-colors">
                            <?= $product['name'] ?>
                        </h3>
                        <p class="text-xs text-gray-500 mb-2"><?= $cat ? $cat['name'] : 'Footwear' ?></p>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-[#111111]"><?= formatPrice($product['price']) ?></span>
                            <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                            <span class="text-xs text-gray-400 line-through"><?= formatPrice($product['original_price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Banner Carousel Section -->
    <?php if (!empty($featuredBanners)): ?>
    <section class="py-12 bg-gray-50 overflow-hidden">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <?php foreach ($featuredBanners as $banner): ?>
                <?= displayBanner($banner) ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Categories -->
    <section class="py-16 bg-[#F8F9FB]">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <h2 class="text-2xl lg:text-3xl font-bold text-[#111111] mb-8">Shop by Category</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($categories as $cat): ?>
                <a href="<?= url('category.php?slug=' . $cat['slug']) ?>"
   class="group relative h-[280px] rounded-xl overflow-hidden">
    <img src="<?= getCategoryImage($cat) ?>"
         alt="<?= $cat['name'] ?>"
         loading="lazy"
         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
    <div class="absolute inset-0 bg-gradient-to-t from-black/70 to-transparent"></div>
    <div class="absolute bottom-0 left-0 right-0 p-4">
        <h3 class="text-white text-lg font-bold mb-1"><?= $cat['name'] ?></h3>
        <span class="text-white/80 text-sm flex items-center gap-1">
            Shop Now <i class="fas fa-arrow-right text-xs"></i>
        </span>
    </div>
</a>
<?php endforeach; ?>
</div>
</div>
</section>

    <!-- Banner After Category -->
    <?php if (!empty($categoryBanners)): ?>
    <section class="py-12 bg-gray-50 overflow-hidden">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <?php foreach ($categoryBanners as $banner): ?>
                <?= displayBanner($banner) ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

<!-- All Products -->
<section class="py-16 bg-white">
<div class="max-w-[1440px] mx-auto px-4 lg:px-20">
<div class="flex items-end justify-between mb-8">
<div>
    <h2 class="text-2xl lg:text-3xl font-bold text-[#111111] mb-1">New Arrivals</h2>
    <p class="text-gray-500 text-sm">Latest additions to our collection</p>
</div>
<a href="<?= url('category.php?slug=all') ?>"
   class="text-[#C1121F] text-sm font-medium hover:underline flex items-center gap-1">
    View All <i class="fas fa-arrow-right"></i>
</a>
</div>

<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 lg:gap-6">
<?php foreach ($allProducts as $product): ?>
<?php $cat = getCategoryById($product['category_id']); ?>
<a class="group block" href="<?= url('product.php?slug=' . $product['slug']) ?>">
    <div class="bg-[#F8F9FB] rounded-xl overflow-hidden aspect-square mb-3 relative">
        <img src="<?= getProductImage($product) ?>"
             alt="<?= $product['name'] ?>"
             loading="lazy"
             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
        
        <?php if ($product['is_featured'] && !$product['original_price']): ?>
        <span class="absolute top-2 left-2 bg-[#111111] text-white px-2 py-1 text-[10px] font-bold rounded">NEW</span>
        <?php endif; ?>
        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
        <span class="absolute top-2 left-2 bg-[#D90429] text-white px-2 py-1 text-[10px] font-bold rounded">SALE</span>
        <?php endif; ?>
        
        <form action="<?= url('cart-add.php') ?>" method="POST" 
              class="absolute bottom-2 left-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
            <button type="submit" 
                    class="w-full bg-white text-[#111111] py-2 rounded-lg text-sm font-medium hover:bg-[#C1121F] hover:text-white transition-colors shadow-lg">
                Add to Cart
            </button>
        </form>
    </div>
                    <div>
                        <h3 class="font-medium text-[#111111] text-sm mb-1 line-clamp-1 group-hover:text-[#C1121F] transition-colors">
                            <?= $product['name'] ?>
                        </h3>
                        <p class="text-xs text-gray-500 mb-2"><?= $cat ? $cat['name'] : 'Footwear' ?></p>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-[#111111]"><?= formatPrice($product['price']) ?></span>
                            <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                            <span class="text-xs text-gray-400 line-through"><?= formatPrice($product['original_price']) ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Banner After New Arrivals Carousel -->
    <?php if (!empty($newArrivalsBanners)): ?>
    <section class="py-12 bg-gray-50 overflow-hidden">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <?php foreach ($newArrivalsBanners as $banner): ?>
                <?= displayBanner($banner) ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- Features -->
    <section class="py-20 bg-[#F8F9FB]">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-[#C1121F]/10 flex items-center justify-center">
                        <i class="fas fa-truck text-[#C1121F] text-xl"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Free Shipping</h4>
                    <p class="text-gray-500 text-xs">Orders above Rs 3000</p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-[#C1121F]/10 flex items-center justify-center">
                        <i class="fas fa-undo text-[#C1121F] text-xl"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Easy Returns</h4>
                    <p class="text-gray-500 text-xs">30-day return policy</p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-[#C1121F]/10 flex items-center justify-center">
                        <i class="fas fa-shield-alt text-[#C1121F] text-xl"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">Secure Payment</h4>
                    <p class="text-gray-500 text-xs">100% secure</p>
                </div>
                <div class="text-center">
                    <div class="w-12 h-12 mx-auto mb-3 rounded-full bg-[#C1121F]/10 flex items-center justify-center">
                        <i class="fas fa-headset text-[#C1121F] text-xl"></i>
                    </div>
                    <h4 class="font-semibold text-sm mb-1">24/7 Support</h4>
                    <p class="text-gray-500 text-xs">Dedicated support</p>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
$(document).ready(function(){
    // Hero Carousel
    $('.hero-carousel').each(function() {
        const $this = $(this);
        $this.slick({
            dots: true,
            infinite: true,
            speed: 1000,
            fade: true,
            cssEase: 'linear',
            autoplay: true,
            autoplaySpeed: 5000,
            arrows: false,
            pauseOnHover: false,
            appendDots: $this
        });
    });

    // Inner Banner Carousels (Just the images)
    $('.inner-banner-carousel').each(function() {
        const $this = $(this);
        const $dotsContainer = $this.closest('.grid').find('.inner-dots-container');
        
        $this.slick({
            dots: true,
            infinite: true,
            speed: 800,
            fade: true,
            cssEase: 'linear',
            autoplay: true,
            autoplaySpeed: 3000,
            arrows: false,
            pauseOnHover: false,
            appendDots: $dotsContainer
        });
    });
});
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>