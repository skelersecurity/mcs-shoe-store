<?php
/**
 * Cart Page
 */
$pageTitle = 'Shopping Cart';
include __DIR__ . '/includes/header.php';

$cartItems = getCartItems();
$subtotal = getCartTotal();
$shippingThreshold = (float) getSetting('free_shipping_threshold', 3000);
$shippingCost = ($subtotal >= $shippingThreshold || $subtotal == 0) ? 0 : 200;
$total = $subtotal + $shippingCost;
?>

<main class="pt-[120px] min-h-screen bg-[#F8F9FB]">
    <div class="max-w-[1440px] mx-auto px-4 lg:px-20 py-12 pb-28">
        <h1 class="text-3xl lg:text-4xl font-bold text-[#111111] mb-8">Shopping Cart</h1>

        <?php if (empty($cartItems)): ?>
        <!-- Empty Cart -->
        <div class="bg-white rounded-xl shadow-lg p-12 text-center">
            <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-[#F8F9FB] flex items-center justify-center">
                <i class="fas fa-shopping-cart text-4xl text-gray-400"></i>
            </div>
            <h2 class="text-2xl font-bold text-[#111111] mb-2">Your cart is empty</h2>
            <p class="text-[#6B7280] mb-8">Looks like you haven't added anything to your cart yet.</p>
            <a href="<?= url('index.php') ?>" 
               class="inline-block bg-[#C1121F] text-white px-8 py-3 rounded-lg font-medium hover:bg-[#9B0F18] transition-colors">
                Start Shopping
            </a>
        </div>
        <?php else: ?>
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Cart Items -->
            <div class="lg:col-span-2 space-y-4">
                <?php foreach ($cartItems as $item): ?>
                <div class="bg-white rounded-xl shadow-lg p-6 flex gap-6">
                    <!-- Product Image -->
                    <div class="w-24 h-24 flex-shrink-0 bg-[#F8F9FB] rounded-lg overflow-hidden">
                        <img src="<?= getProductImage($item) ?>" 
                             alt="<?= $item['name'] ?>" 
                             class="w-full h-full object-cover">
                    </div>

                    <!-- Product Details -->
                    <div class="flex-1">
                        <div class="flex justify-between mb-2">
                            <div>
                                <h3 class="font-semibold text-[#111111]"><?= $item['name'] ?></h3>
                                <?php if ($item['size'] || $item['color']): ?>
                                <p class="text-sm text-[#C1121F] font-medium">
                                    <?= $item['size'] ? 'Size: ' . $item['size'] : '' ?>
                                    <?= ($item['size'] && $item['color']) ? ' | ' : '' ?>
                                    <?= $item['color'] ? 'Color: ' . $item['color'] : '' ?>
                                </p>
                                <?php endif; ?>
                                <p class="text-sm text-[#6B7280]">Article Number: <?= strtoupper($item['article_number']) ?></p>
                            </div>
                            <button onclick="removeFromCart(<?= $item['id'] ?>)" 
                                    class="text-gray-400 hover:text-[#C1121F] transition-colors">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>

                        <div class="flex items-end justify-between">
                            <!-- Quantity -->
                            <form action="<?= url('cart-update.php') ?>" method="POST" class="flex items-center border border-[rgba(0,0,0,0.1)] rounded-lg">
                                <input type="hidden" name="cart_id" value="<?= $item['id'] ?>">
                                <button type="button" onclick="this.form.querySelector('input[name=quantity]').value = Math.max(1, parseInt(this.form.querySelector('input[name=quantity]').value) - 1); this.form.submit();" 
                                        class="px-3 py-2 hover:bg-gray-50 transition-colors">
                                    <i class="fas fa-minus w-3 h-3"></i>
                                </button>
                                <input type="number" name="quantity" value="<?= $item['quantity'] ?>" min="1" max="10" 
                                       onchange="this.form.submit()"
                                       class="w-12 text-center py-2 focus:outline-none text-sm">
                                <button type="button" onclick="this.form.querySelector('input[name=quantity]').value = Math.min(10, parseInt(this.form.querySelector('input[name=quantity]').value) + 1); this.form.submit();" 
                                        class="px-3 py-2 hover:bg-gray-50 transition-colors">
                                    <i class="fas fa-plus w-3 h-3"></i>
                                </button>
                            </form>

                            <!-- Price -->
                            <div class="text-right">
                                <p class="text-lg font-bold text-[#C1121F]"><?= formatPrice($item['price'] * $item['quantity']) ?></p>
                                <p class="text-sm text-[#6B7280]"><?= formatPrice($item['price']) ?> each</p>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>

                <!-- Continue Shopping -->
                <a href="<?= url('category.php?slug=all') ?>" 
                   class="inline-flex items-center gap-2 text-[#C1121F] font-medium hover:underline">
                    <i class="fas fa-arrow-left"></i>
                    Continue Shopping
                </a>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-lg p-6 sticky top-[140px]">
                    <h2 class="text-xl font-bold text-[#111111] mb-6">Order Summary</h2>

                    <!-- Free Shipping Progress -->
                    <?php if ($subtotal > 0 && $subtotal < $shippingThreshold): ?>
                    <div class="mb-6 p-4 bg-[#F0FDF4] border border-green-200 rounded-lg">
                        <p class="text-sm text-[#15803D] mb-2">
                            Add <span class="font-bold"><?= formatPrice($shippingThreshold - $subtotal) ?></span> more for free shipping!
                        </p>
                        <div class="w-full bg-green-200 rounded-full h-2">
                            <div class="bg-green-500 h-2 rounded-full transition-all" 
                                 style="width: <?= ($subtotal / $shippingThreshold) * 100 ?>%"></div>
                        </div>
                    </div>
                    <?php elseif ($subtotal >= $shippingThreshold): ?>
                    <div class="mb-6 p-4 bg-[#F0FDF4] border border-green-200 rounded-lg">
                        <p class="text-sm text-[#15803D] flex items-center gap-2">
                            <i class="fas fa-check-circle"></i>
                            You've unlocked free shipping!
                        </p>
                    </div>
                    <?php endif; ?>

                    <!-- Totals -->
                    <div class="space-y-3 mb-6">
                        <div class="flex justify-between text-[#6B7280]">
                            <span>Subtotal</span>
                            <span><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="flex justify-between text-[#6B7280]">
                            <span>Shipping</span>
                            <span><?= $shippingCost == 0 ? 'FREE' : formatPrice($shippingCost) ?></span>
                        </div>
                        <div class="border-t border-[rgba(0,0,0,0.1)] pt-3 flex justify-between text-lg font-bold text-[#111111]">
                            <span>Total</span>
                            <span><?= formatPrice($total) ?></span>
                        </div>
                    </div>

                    <!-- Checkout Button -->
                    <a href="<?= url('checkout.php') ?>" 
                       class="block w-full bg-[#C1121F] text-white text-center py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors shadow-lg hover:-translate-y-0.5">
                        Proceed to Checkout
                    </a>

                    <!-- Trust Badges -->
                    <div class="mt-6 pt-6 border-t border-[rgba(0,0,0,0.1)] grid grid-cols-3 gap-4 text-center">
                        <div>
                            <i class="fas fa-lock text-[#C1121F] mb-1"></i>
                            <p class="text-xs text-[#6B7280]">Secure</p>
                        </div>
                        <div>
                            <i class="fas fa-shipping-fast text-[#C1121F] mb-1"></i>
                            <p class="text-xs text-[#6B7280]">Fast Delivery</p>
                        </div>
                        <div>
                            <i class="fas fa-undo text-[#C1121F] mb-1"></i>
                            <p class="text-xs text-[#6B7280]">Easy Returns</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</main>

<script>
function removeFromCart(cartId) {
    if (confirm('Remove this item from cart?')) {
        window.location.href = '<?= url('cart-remove.php') ?>?id=' + cartId;
    }
}
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
