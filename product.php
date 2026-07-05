<?php
/**
 * Product Detail Page - Simplified
 */
require_once __DIR__ . '/includes/header.php';

$slug = $_GET['slug'] ?? '';
$product = getProductBySlug($slug);

if (!$product) {
    redirect(baseUrl() . '/index.php');
}

$category = getCategoryById($product['category_id']);
$variants = getProductVariants($product['id']);
$sizes = getProductSizes($product['id']);
$colors = getProductColors($product['id']);
$relatedProducts = getProductsByCategory($product['category_id'], 4);

// Get unique sizes and colors from variants
$availSizes = $sizes;
$availColors = $colors;

$pageTitle = $product['name'];

$imageUrl = getProductImage($product);
?>

<main class="pt-[120px] min-h-screen">
    <div class="max-w-[1200px] mx-auto px-4 lg:px-8 py-8">
        <!-- Breadcrumb -->
<nav class="flex items-center gap-2 text-sm text-gray-500 mb-8">
<a class="hover:text-[#C1121F]" href="<?= url('index.php') ?>">Home</a>
<i class="fas fa-chevron-right w-3 h-3"></i>
<?php if ($category): ?>
<a class="hover:text-[#C1121F]" href="<?= url('category.php?slug=' . $category['slug']) ?>"><?= $category['name'] ?></a>
<i class="fas fa-chevron-right w-3 h-3"></i>
<?php endif; ?>
<span class="text-[#111111]"><?= $product['name'] ?></span>
</nav>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8 lg:gap-12">
<!-- Product Image -->
<div>
    <div class="bg-[#F8F9FB] rounded-2xl overflow-hidden aspect-square">
        <img id="main-image" src="<?= $imageUrl ?>"
             alt="<?= $product['name'] ?>"
             class="w-full h-full object-cover">
    </div>
</div>

<!-- Product Info -->
<div class="lg:py-8">
    <!-- Badges -->
    <div class="flex gap-2 mb-4">
        <?php if ($product['is_featured'] && !$product['original_price']): ?>
        <span class="bg-[#111111] text-white px-3 py-1 text-xs font-bold rounded">NEW</span>
        <?php endif; ?>
        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
        <span class="bg-[#D90429] text-white px-3 py-1 text-xs font-bold rounded">
            SAVE <?= formatPrice($product['original_price'] - $product['price']) ?>
        </span>
        <?php endif; ?>
        <span id="stock-badge" class="hidden bg-orange-100 text-orange-700 px-3 py-1 text-xs font-bold rounded"></span>
    </div>

    <h1 class="text-2xl lg:text-3xl font-bold text-[#111111] mb-2"><?= $product['name'] ?></h1>
    <p class="text-gray-500 text-sm mb-4"><?= $category ? $category['name'] : 'Premium' ?> Collection</p>

    <!-- Price -->
    <div class="flex items-center gap-3 mb-6 pb-6 border-b border-gray-100">
        <span class="text-3xl font-bold text-[#C1121F]"><?= formatPrice($product['price']) ?></span>
        <?php if ($product['original_price'] && $product['original_price'] > $product['price']): ?>
        <span class="text-xl text-gray-400 line-through"><?= formatPrice($product['original_price']) ?></span>
        <?php endif; ?>
    </div>

    <!-- Description -->
    <p class="text-gray-600 mb-6 leading-relaxed"><?= $product['description'] ?></p>

    <!-- Add to Cart Form -->
    <form action="<?= url('cart-add.php') ?>" method="POST" id="add-to-cart-form" class="space-y-4">
        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">

                    <!-- Size -->
                    <?php if (!empty($availSizes)): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Size (UK)</label>
                        <div class="grid grid-cols-7 gap-2">
                            <?php foreach ($availSizes as $index => $size): ?>
                            <label class="cursor-pointer">
                                <input type="radio" name="size" value="<?= $size ?>" class="peer sr-only variant-selector" <?= $index === 0 ? 'checked' : '' ?>>
                                <div class="py-3 text-center rounded-lg border border-gray-200 text-sm font-medium transition-all peer-checked:bg-[#111111] peer-checked:text-white peer-checked:border-[#111111] hover:border-[#C1121F]">
                                    <?= $size ?>
                                </div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Color -->
                    <?php if (!empty($availColors)): ?>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Select Color</label>
                        <div class="flex gap-3 flex-wrap">
                            <?php foreach ($availColors as $index => $color): ?>
                            <label class="cursor-pointer group">
                                <input type="radio" name="color" value="<?= $color['color'] ?>" class="peer sr-only variant-selector" <?= $index === 0 ? 'checked' : '' ?>>
                                <div class="w-10 h-10 rounded-full border-2 border-gray-200 transition-all peer-checked:border-[#C1121F] peer-checked:scale-110 group-hover:scale-105 shadow-sm"
                                     style="background-color: <?= $color['color_hex'] ?>;"
                                     title="<?= $color['color'] ?>"></div>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Quantity -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Quantity</label>
                        <div class="flex items-center gap-4">
                            <div class="flex items-center border border-gray-200 rounded-lg">
                                <button type="button" onclick="updateQty(-1)" class="px-4 py-3 hover:bg-gray-50">
                                    <i class="fas fa-minus w-3 h-3"></i>
                                </button>
                                <input type="number" name="quantity" id="quantity" value="1" min="1" max="10"
                                       class="w-16 text-center py-3 focus:outline-none">
                                <button type="button" onclick="updateQty(1)" class="px-4 py-3 hover:bg-gray-50">
                                    <i class="fas fa-plus w-3 h-3"></i>
                                </button>
                            </div>
                            <div id="stock-status-container">
                                <span id="stock-status-in" class="hidden text-sm text-green-600"><i class="fas fa-check-circle"></i> In Stock (<span id="stock-count">0</span> available)</span>
                                <span id="stock-status-out" class="hidden text-sm text-red-600"><i class="fas fa-times-circle"></i> Out of Stock</span>
                            </div>
                        </div>
                    </div>

                    <!-- Add to Cart Button -->
                    <button type="submit" id="add-to-cart-btn"
                            class="w-full bg-[#C1121F] text-white py-4 rounded-xl font-semibold hover:bg-[#9B0F18] transition-colors shadow-lg">
                        <i class="fas fa-shopping-cart mr-2"></i>
                        Add to Cart
                    </button>
                </form>

                <!-- Features -->
                <div class="mt-8 pt-8 border-t border-gray-100 space-y-3">
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fas fa-truck text-[#C1121F] w-5"></i>
                        <span>Free shipping above Rs 3,000</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fas fa-undo text-[#C1121F] w-5"></i>
                        <span>30-day easy returns</span>
                    </div>
                    <div class="flex items-center gap-3 text-sm text-gray-600">
                        <i class="fas fa-shield-alt text-[#C1121F] w-5"></i>
                        <span>1 year warranty</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Related Products -->
        <?php if (!empty($relatedProducts)): ?>
        <section class="mt-16 py-8 border-t border-gray-100 ">
            <h2 class="text-2xl font-bold text-[#111111] mb-6">You May Also Like</h2>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 lg:gap-6">
                <?php foreach ($relatedProducts as $related): ?>
                <?php if ($related['id'] != $product['id']): ?>
                <a class="group block" href="<?= url('product.php?slug=' . $related['slug']) ?>">
                    <div class="bg-[#F8F9FB] rounded-xl overflow-hidden aspect-square mb-3 relative">
                        <img src="<?= getProductImage($related) ?>"
                             alt="<?= $related['name'] ?>"
                             loading="lazy"
                             class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105">
                        <?php if ($related['original_price'] && $related['original_price'] > $related['price']): ?>
                        <span class="absolute top-2 left-2 bg-[#D90429] text-white px-2 py-1 text-[10px] font-bold rounded">SALE</span>
                        <?php endif; ?>
                    </div>
                    <h3 class="font-medium text-[#111111] text-sm mb-1 line-clamp-1 group-hover:text-[#C1121F]"><?= $related['name'] ?></h3>
                    <p class="font-bold text-[#111111]"><?= formatPrice($related['price']) ?></p>
                </a>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
</main>

<script>
const variants = <?= json_encode($variants) ?>;

function updateQty(change) {
    const input = document.getElementById('quantity');
    let value = parseInt(input.value) + change;
    if (value < 1) value = 1;
    if (value > 10) value = 10;
    input.value = value;
}

function updateVariantInfo() {
    const selectedSize = document.querySelector('input[name="size"]:checked')?.value;
    const selectedColor = document.querySelector('input[name="color"]:checked')?.value;
    
    // Find matching variant
    const variant = variants.find(v => 
        (v.size === null || v.size === selectedSize) && 
        (v.color === null || v.color === selectedColor)
    );
    
    const stockBadge = document.getElementById('stock-badge');
    const stockStatusIn = document.getElementById('stock-status-in');
    const stockStatusOut = document.getElementById('stock-status-out');
    const stockCount = document.getElementById('stock-count');
    const addToCartBtn = document.getElementById('add-to-cart-btn');
    
    if (variant) {
        const stock = parseInt(variant.stock_quantity);
        stockCount.textContent = stock;
        
        if (stock > 0) {
            stockStatusIn.classList.remove('hidden');
            stockStatusOut.classList.add('hidden');
            addToCartBtn.disabled = false;
            addToCartBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            addToCartBtn.innerHTML = '<i class="fas fa-shopping-cart mr-2"></i> Add to Cart';
            
            if (stock < 10) {
                stockBadge.textContent = `Only ${stock} left`;
                stockBadge.classList.remove('hidden');
            } else {
                stockBadge.classList.add('hidden');
            }
        } else {
            stockStatusIn.classList.add('hidden');
            stockStatusOut.classList.remove('hidden');
            addToCartBtn.disabled = true;
            addToCartBtn.classList.add('opacity-50', 'cursor-not-allowed');
            addToCartBtn.innerHTML = 'Out of Stock';
            stockBadge.classList.add('hidden');
        }
    } else {
        // No matching variant found
        stockStatusIn.classList.add('hidden');
        stockStatusOut.classList.remove('hidden');
        addToCartBtn.disabled = true;
        addToCartBtn.classList.add('opacity-50', 'cursor-not-allowed');
        addToCartBtn.innerHTML = 'Variant Unavailable';
        stockBadge.classList.add('hidden');
    }
}

// Add event listeners to selectors
document.querySelectorAll('.variant-selector').forEach(el => {
    el.addEventListener('change', updateVariantInfo);
});

// Initial update
updateVariantInfo();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
