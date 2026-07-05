<?php
/**
 * Category Page - MCS E-commerce
 * Simplified customer-friendly product grid
 */
require_once __DIR__ . '/includes/header.php';

$slug = $_GET['slug'] ?? 'all';
$category = $slug === 'all' ? null : getCategoryBySlug($slug);

if ($slug !== 'all' && !$category) {
    redirect(baseUrl() . '/index.php');
}

$pageTitle = $category ? $category['name'] . "'s Collection" : 'All Products';
$pageDescription = $category ? $category['description'] : 'Browse all premium footwear';

// Get products
if ($category) {
    $products = getProductsByCategory($category['id']);
} else {
    $products = getAllProducts();
}


// Get banners for category pages
$categoryBanners = getBanners('category');

function displayBanner($banner) {
    $imageId = $banner['image'] ?? 'photo-1543652711-77eeb35ae548';
    $imageUrl = 'https://images.unsplash.com/' . $imageId . '?w=1440&h=400&fit=crop&q=80';
    $bgColor = $banner['background_color'] ?? '#F8F9FB';
    $textColor = $banner['text_color'] ?? '#111111';
    $buttonColor = $banner['button_color'] ?? '#C1121F';
    ?>
    <section class="py-12 lg:py-16 my-8" style="background-color: <?= $bgColor ?>;">
        <div class="max-w-[1440px] mx-auto px-4 lg:px-20">
            <div class="bg-white rounded-2xl overflow-hidden shadow-lg">
                <div class="grid grid-cols-1 lg:grid-cols-2">
                    <div class="p-8 lg:p-12 flex flex-col justify-center">
                        <?php if ($banner['title']): ?>
                        <h2 class="text-2xl lg:text-3xl font-bold mb-2" style="color: <?= $textColor ?>;"><?= $banner['title'] ?></h2>
                        <?php endif; ?>
                        <?php if ($banner['subtitle']): ?>
                        <p class="text-gray-600 mb-6"><?= $banner['subtitle'] ?></p>
                        <?php endif; ?>
<a href="<?= url($banner['button_link']) ?>"
   class="inline-block px-6 py-3 rounded-lg font-medium text-white text-center w-fit"
   style="background-color: <?= $buttonColor ?>;">
    <?= $banner['button_text'] ?> <i class="fas fa-arrow-right ml-2"></i>
</a>
</div>
<div class="h-64 lg:h-auto">
<img src="<?= $imageUrl ?>"
     alt="<?= $banner['title'] ?>"
     loading="lazy"
     class="w-full h-full object-cover">
</div>
</div>
</div>
</div>
</section>
<?php
}
?>

<main class="pt-[120px] min-h-screen bg-white">
<!-- Category Header -->
<section class="relative bg-gradient-to-r from-[#F8F9FB] to-white py-16 lg:py-24 border-b border-gray-100">
<div class="max-w-[1440px] mx-auto px-4 lg:px-20">
    <nav class="flex items-center gap-2 text-sm mb-6 text-[#6B7280]">
        <a class="hover:text-[#C1121F] transition-colors" href="<?= url('index.php') ?>">Home</a>
        <i class="fas fa-chevron-right w-4 h-4"></i>
        <span class="font-medium text-[#111111] capitalize"><?= $category ? $category['name'] : 'All Products' ?></span>
    </nav>
    <div class="max-w-2xl">
        <h1 class="mb-4 text-4xl lg:text-5xl font-bold tracking-wide text-[#111111]">
            <?= $category ? $category['name'] . "'s Collection" : 'All Products' ?>
        </h1>
        <p class="text-[#4B5563] text-lg leading-relaxed">
            <?= $category ? $category['description'] : 'Discover our complete collection of premium footwear' ?>
        </p>
    </div>
</div>
</section>

<section class="py-12 pb-28">
<div class="max-w-[1440px] mx-auto px-4 lg:px-20">
    <!-- Free Shipping Banner -->
    <div class="bg-[#F0FDF4] border border-green-200 rounded-lg p-3.5 mb-8 flex items-center justify-center gap-2.5 shadow-sm">
        <i class="fas fa-truck text-[#15803D]"></i>
        <p class="text-[#15803D] font-medium text-sm">Free shipping on orders above Rs 3,000</p>
    </div>

    <div class="flex gap-10">
        <!-- Sidebar Filters -->
        <aside class="hidden lg:block w-[260px] flex-shrink-0">
            <div class="sticky top-[140px]">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="font-semibold text-[#111111]">Filters</h3>
                    <button onclick="clearFilters()" class="text-xs text-[#C1121F] hover:underline">Clear all</button>
                </div>
                
                <!-- Price Range -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Price Range</label>
                    <div class="flex gap-2">
                        <input type="number" id="min-price" placeholder="Min" value="2000"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-[#C1121F]">
                        <input type="number" id="max-price" placeholder="Max" value="15000"
                               class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:outline-none focus:border-[#C1121F]">
                    </div>
                </div>

                <!-- Categories -->
                <div class="mb-6">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                    <div class="space-y-2">
                        <?php foreach (getCategories() as $cat): ?>
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" class="w-4 h-4 text-[#C1121F] rounded border-gray-300 focus:ring-[#C1121F]">
                            <span class="text-sm text-gray-600"><?= $cat['name'] ?></span>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Availability -->
                <div>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" class="w-4 h-4 text-[#C1121F] rounded border-gray-300 focus:ring-[#C1121F]">
                        <span class="text-sm text-gray-600">In Stock Only</span>
                    </label>
                </div>
            </div>
        </aside>

        <!-- Products Grid -->
        <div class="flex-1">
            <!-- Toolbar -->
            <div class="flex items-center justify-between mb-6 pb-4 border-b border-gray-100">
                <p class="text-sm text-gray-500">
                    <span class="font-semibold text-[#111111]"><?= count($products) ?></span> products
                </p>
                <select id="sort-select" onchange="sortProducts(this.value)"
                        class="text-sm border border-gray-200 rounded-lg px-4 py-2 focus:outline-none focus:border-[#C1121F]">
                    <option value="newest">Newest</option>
                    <option value="price-low">Price: Low to High</option>
                    <option value="price-high">Price: High to Low</option>
                </select>
            </div>

            <!-- Products Grid - Clean Simple Layout -->
            <div id="products-grid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-4 lg:gap-6">
                <?php 
                $count = 0;
                $bannerIndex = 0;
                foreach ($products as $product): 
                    $count++;
                    $cat = getCategoryById($product['category_id']);
                ?>
                <a class="group block" href="<?= url('product.php?slug=' . $product['slug']) ?>">
                    <div class="bg-[#F8F9FB] rounded-xl overflow-hidden aspect-square mb-3 relative">
                        <img src="<?= getProductImage($product) ?>"
                             alt="<?= $product['name'] ?>"
                             loading="lazy"
                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                        
                        <!-- Badges -->
                        <?php if ($product['is_featured'] && !$product['original_price']): ?>
                        <span class="absolute top-2 left-2 bg-[#111111] text-white px-2 py-1 text-[10px] font-bold rounded">NEW</span>
                        <?php endif; ?>
                        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
                        <span class="absolute top-2 left-2 bg-[#D90429] text-white px-2 py-1 text-[10px] font-bold rounded">SALE</span>
                        <?php endif; ?>
                        
                        <!-- Quick Add Button (appears on hover) -->
                        <form action="<?= url('cart-add.php') ?>" method="POST" 
                              class="absolute bottom-2 left-2 right-2 opacity-0 group-hover:opacity-100 transition-opacity">
                            <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                            <button type="submit" 
                                    class="w-full bg-white text-[#111111] py-2 rounded-lg text-sm font-medium hover:bg-[#C1121F] hover:text-white transition-colors shadow-lg">
                                Add to Cart
                            </button>
                        </form>
                    </div>
                    
                    <!-- Product Info -->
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
                <?php
                // Show banner after every 8 products in organized sections
                if ($count % 8 === 0 && isset($categoryBanners[$bannerIndex])):
                ?>
                <div class="col-span-2 md:col-span-3 lg:col-span-3 xl:col-span-4 my-8">
                    <div class="bg-gray-50 rounded-2xl p-6">
                        <?= displayBanner($categoryBanners[$bannerIndex]) ?>
                    </div>
                </div>
                <?php
                    $bannerIndex++;
                    if ($bannerIndex >= count($categoryBanners)) $bannerIndex = 0;
                endif;
                endforeach;
                ?>
            </div>

            <!-- Empty State -->
            <?php if (empty($products)): ?>
            <div class="text-center py-20">
                <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                    <i class="fas fa-box text-3xl text-gray-400"></i>
                </div>
                <h3 class="text-lg font-semibold text-[#111111] mb-2">No products found</h3>
                <p class="text-gray-500 mb-4">Try adjusting your filters or browse all products</p>
                <a href="<?= url('category.php?slug=all') ?>" 
                   class="inline-block bg-[#C1121F] text-white px-6 py-2 rounded-lg text-sm font-medium hover:bg-[#9B0F18] transition-colors">
                    View All Products
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
</section>
</main>                </div>
            </div>
        </div>
    </section>
</main>

<script>
function sortProducts(value) {
    const grid = document.getElementById('products-grid');
    const products = Array.from(grid.querySelectorAll('a'));

    products.sort((a, b) => {
        const priceA = parseFloat(a.dataset.price);
        const priceB = parseFloat(b.dataset.price);

        switch(value) {
            case 'price-low': return priceA - priceB;
            case 'price-high': return priceB - priceA;
            default: return 0;
        }
    });

    products.forEach(p => grid.appendChild(p));
}

function clearFilters() {
    document.querySelectorAll('input[type="checkbox"]').forEach(cb => cb.checked = false);
    document.getElementById('min-price').value = '2000';
    document.getElementById('max-price').value = '15000';
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
