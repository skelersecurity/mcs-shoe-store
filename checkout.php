<?php
/**
 * Checkout Page
 */
$pageTitle = 'Checkout';
include __DIR__ . '/includes/header.php';

$cartItems = getCartItems();
if (empty($cartItems)) {
    redirect(baseUrl() . '/cart.php');
}

$subtotal = getCartTotal();
$shippingThreshold = (float) getSetting('free_shipping_threshold', 3000);
$shippingCost = ($subtotal >= $shippingThreshold) ? 0 : 200;
$tax = 0;
$total = $subtotal + $shippingCost + $tax;
?>

<main class="pt-[120px] min-h-screen bg-[#F8F9FB]">
    <div class="max-w-[1440px] mx-auto px-4 lg:px-20 py-12 pb-28">
        <h1 class="text-3xl lg:text-4xl font-bold text-[#111111] mb-8">Checkout</h1>

        <form action="<?= url('checkout-process.php') ?>" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Checkout Form -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Contact Information -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-[#111111] mb-6">Contact Information</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-[#6B7280] mb-2">Email Address *</label>
                            <input type="email" name="email" required 
                                   class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-[#6B7280] mb-2">Phone Number *</label>
                            <input type="tel" name="phone" required placeholder="+92 300 1234567"
                                   class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                        </div>
                    </div>
                </div>

                <!-- Shipping Address -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-[#111111] mb-6">Shipping Address</h2>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-sm font-medium text-[#6B7280] mb-2">Full Name *</label>
                            <input type="text" name="name" required 
                                   class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-[#6B7280] mb-2">Address *</label>
                            <input type="text" name="address" required placeholder="House no., Street, Area"
                                   class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                        </div>
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <label class="block text-sm font-medium text-[#6B7280] mb-2">City *</label>
                                <input type="text" name="city" required placeholder="Lahore"
                                       class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-[#6B7280] mb-2">Postal Code *</label>
                                <input type="text" name="postal_code" required placeholder="54000"
                                       class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Notes -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-[#111111] mb-6">Order Notes (Optional)</h2>
                    <textarea name="notes" rows="3" placeholder="Any special instructions for your order..."
                              class="w-full px-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all"></textarea>
                </div>

                <!-- Payment Method -->
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-xl font-bold text-[#111111] mb-6">Payment Method</h2>
                    <div class="space-y-3">
                        <label class="flex items-center gap-4 p-4 border-2 border-[#C1121F] rounded-lg cursor-pointer bg-[#FDF5F5]">
                            <input type="radio" name="payment_method" value="cod" checked class="w-5 h-5 text-[#C1121F]">
                            <div class="flex-1">
                                <p class="font-semibold text-[#111111]">Cash on Delivery</p>
                                <p class="text-sm text-[#6B7280]">Pay when you receive your order</p>
                            </div>
                            <i class="fas fa-money-bill text-[#C1121F] text-2xl"></i>
                        </label>
                        <label class="flex items-center gap-4 p-4 border border-[rgba(0,0,0,0.1)] rounded-lg cursor-pointer hover:border-[#C1121F] transition-colors">
                            <input type="radio" name="payment_method" value="jazzcash" class="w-5 h-5 text-[#C1121F]">
                            <div class="flex-1">
                                <p class="font-semibold text-[#111111]">JazzCash</p>
                                <p class="text-sm text-[#6B7280]">Pay securely with JazzCash mobile wallet</p>
                            </div>
                            <i class="fas fa-mobile-alt text-[#C1121F] text-2xl"></i>
                        </label>
                        <label class="flex items-center gap-4 p-4 border border-[rgba(0,0,0,0.1)] rounded-lg cursor-pointer hover:border-[#C1121F] transition-colors">
                            <input type="radio" name="payment_method" value="easypaisa" class="w-5 h-5 text-[#C1121F]">
                            <div class="flex-1">
                                <p class="font-semibold text-[#111111]">EasyPaisa</p>
                                <p class="text-sm text-[#6B7280]">Pay securely with EasyPaisa mobile wallet</p>
                            </div>
                            <i class="fas fa-wallet text-[#C1121F] text-2xl"></i>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Order Summary -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-lg p-6 sticky top-[140px]">
                    <h2 class="text-xl font-bold text-[#111111] mb-6">Order Summary</h2>

                    <!-- Products -->
                    <div class="space-y-4 mb-6 max-h-64 overflow-y-auto">
                        <?php foreach ($cartItems as $item): ?>
                        <div class="flex gap-4">
                            <div class="w-16 h-16 bg-[#F8F9FB] rounded-lg overflow-hidden flex-shrink-0">
                                <img src="<?= getProductImage($item) ?>" 
                                     alt="<?= $item['name'] ?>" 
                                     class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1 min-w-0">
                                <p class="font-medium text-[#111111] truncate"><?= $item['name'] ?></p>
                                <?php if ($item['size'] || $item['color']): ?>
                                <p class="text-xs text-[#C1121F]">
                                    <?= $item['size'] ? 'Size: ' . $item['size'] : '' ?>
                                    <?= ($item['size'] && $item['color']) ? ' | ' : '' ?>
                                    <?= $item['color'] ? 'Color: ' . $item['color'] : '' ?>
                                </p>
                                <?php endif; ?>
                                <p class="text-sm text-[#6B7280]">Qty: <?= $item['quantity'] ?></p>
                            </div>
                            <p class="font-semibold text-[#111111]"><?= formatPrice($item['price'] * $item['quantity']) ?></p>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Totals -->
                    <div class="border-t border-[rgba(0,0,0,0.1)] pt-4 space-y-3">
                        <div class="flex justify-between text-[#6B7280]">
                            <span>Subtotal</span>
                            <span><?= formatPrice($subtotal) ?></span>
                        </div>
                        <div class="flex justify-between text-[#6B7280]">
                            <span>Shipping</span>
                            <span><?= $shippingCost == 0 ? 'FREE' : formatPrice($shippingCost) ?></span>
                        </div>
                        <div class="flex justify-between text-[#6B7280]">
                            <span>Tax</span>
                            <span><?= formatPrice($tax) ?></span>
                        </div>
                        <div class="border-t border-[rgba(0,0,0,0.1)] pt-3 flex justify-between text-lg font-bold text-[#111111]">
                            <span>Total</span>
                            <span class="text-[#C1121F]"><?= formatPrice($total) ?></span>
                        </div>
                    </div>

                    <!-- Place Order Button -->
                    <button type="submit" 
                            class="w-full mt-6 bg-[#C1121F] text-white py-4 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors shadow-lg hover:-translate-y-0.5">
                        Place Order
                    </button>

                    <!-- Trust Badges -->
                    <div class="mt-6 pt-6 border-t border-[rgba(0,0,0,0.1)] text-center">
                        <div class="flex items-center justify-center gap-2 text-sm text-[#6B7280]">
                            <i class="fas fa-lock text-[#C1121F]"></i>
                            <span>Secure Checkout</span>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
