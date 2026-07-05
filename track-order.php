<?php
/**
 * Order Tracking - Customer can track their orders
 */
$pageTitle = 'Track Order';
include __DIR__ . '/includes/header.php';

// Get tracking number from URL or form
$trackingNumber = isset($_GET['order']) ? trim($_GET['order']) : '';
if (empty($trackingNumber) && isset($_POST['tracking_number'])) {
    $trackingNumber = trim($_POST['tracking_number']);
}

$order = null;
$trackingHistory = [];
$error = '';

// Look up the order
if (!empty($trackingNumber)) {
    $order = getOrderByTrackingNumber($trackingNumber);
    
    if ($order) {
        // Get tracking updates
        $trackingHistory = getOrderTracking($order['id']);
        
        // Create initial tracking if none exists
        if (empty($trackingHistory)) {
            addOrderTracking(
                $order['id'],
                $order['status'],
                'Order ' . $order['status'],
                '',
                'MCS Logistics',
                date('Y-m-d', strtotime($order['created_at'] . ' +5 days'))
            );
            $trackingHistory = getOrderTracking($order['id']);
        }
    } else {
        $error = 'Order not found. Please check your order number.';
    }
}

// Get recent orders to show on the page
try {
    $recentOrders = getOrders(5);
} catch (Exception $e) {
    $recentOrders = [];
}
?>

<main class="pt-[120px] min-h-screen bg-gray-50">
    <div class="max-w-4xl mx-auto px-4 py-12">
        <!-- Header -->
        <div class="text-center mb-8">
            <h1 class="text-3xl lg:text-4xl font-bold text-[#111111] mb-2">Track Your Order</h1>
            <p class="text-gray-600">Enter your order number to check status</p>
        </div>

        <!-- Search Form -->
        <div class="bg-white rounded-2xl shadow-lg p-6 mb-8">
            <form method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <label class="block text-sm font-medium text-gray-600 mb-2">Order Number</label>
                    <input type="text" name="order" 
                           value="<?= htmlspecialchars($trackingNumber) ?>"
                           placeholder="MCS-20250131-ABC12"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full md:w-auto px-8 py-3 bg-[#C1121F] text-white rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors">
                        <i class="fas fa-search mr-2"></i>
                        Track
                    </button>
                </div>
            </form>
            
            <?php if ($error): ?>
            <div class="mt-4 p-4 bg-red-50 border border-red-200 text-red-700 rounded-lg flex items-center gap-2">
                <i class="fas fa-exclamation-circle"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
            <?php endif; ?>
        </div>

        <?php if ($order): ?>
        <!-- Order Found -->
        <div class="space-y-6">
            <!-- Order Info -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-2xl font-bold text-[#111111]">Order #<?= htmlspecialchars($order['order_number']) ?></h2>
                        <p class="text-gray-600 text-sm">Placed on <?= date('M d, Y', strtotime($order['created_at'])) ?></p>
                    </div>
                    <?php 
                    $statusInfo = getTrackingStatusInfo($order['status']);
                    $colorClasses = [
                        'yellow' => 'bg-yellow-100 text-yellow-700',
                        'blue' => 'bg-blue-100 text-blue-700',
                        'purple' => 'bg-purple-100 text-purple-700',
                        'indigo' => 'bg-indigo-100 text-indigo-700',
                        'green' => 'bg-green-100 text-green-700',
                        'red' => 'bg-red-100 text-red-700',
                        'gray' => 'bg-gray-100 text-gray-700',
                    ];
                    ?>
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full font-medium <?= $colorClasses[$statusInfo['color']] ?>">
                        <i class="fas <?= $statusInfo['icon'] ?>"></i>
                        <?= $statusInfo['label'] ?>
                    </span>
                </div>

                <!-- Timeline -->
                <div class="relative">
                    <div class="absolute left-4 top-0 bottom-0 w-0.5 bg-gray-200"></div>
                    <div class="space-y-6">
                        <?php 
                        $trackingSteps = array_reverse($trackingHistory);
                        $isFirst = true;
                        foreach ($trackingSteps as $index => $tracking): 
                            $stepInfo = getTrackingStatusInfo($tracking['status']);
                        ?>
                        <div class="relative flex items-start gap-4">
                            <div class="relative z-10 w-8 h-8 rounded-full flex items-center justify-center
                                        <?= $isFirst ? 'bg-[#C1121F] text-white' : 'bg-gray-200 text-gray-500' ?>">
                                <i class="fas <?= $stepInfo['icon'] ?> text-sm"></i>
                            </div>
                            <div class="flex-1 bg-gray-50 rounded-lg p-4">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="font-semibold text-[#111111]"><?= $stepInfo['label'] ?></h3>
                                    <span class="text-xs text-gray-500"><?= date('M d, Y h:i A', strtotime($tracking['created_at'])) ?></span>
                                </div>
                                <p class="text-gray-600 text-sm mb-2"><?= htmlspecialchars($tracking['message']) ?></p>
                                <?php if (!empty($tracking['tracking_number'])): ?>
                                <div class="flex items-center gap-4 text-sm">
                                    <?php if (!empty($tracking['courier_name'])): ?>
                                    <span class="text-gray-600">
                                        <i class="fas fa-truck mr-1"></i>
                                        <?= htmlspecialchars($tracking['courier_name']) ?>
                                    </span>
                                    <?php endif; ?>
                                    <?php if (!empty($tracking['tracking_number'])): ?>
                                    <span class="text-gray-600">
                                        <i class="fas fa-barcode mr-1"></i>
                                        <?= htmlspecialchars($tracking['tracking_number']) ?>
                                    </span>
                                    <?php endif; ?>
                                    <?php if (!empty($tracking['estimated_delivery'])): ?>
                                    <span class="text-gray-600">
                                        <i class="fas fa-calendar mr-1"></i>
                                        Est. <?= date('M d, Y', strtotime($tracking['estimated_delivery'])) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php 
                        $isFirst = false;
                        endforeach; 
                        ?>
                    </div>
                </div>
            </div>

            <!-- Order Details -->
            <div class="bg-white rounded-2xl shadow-lg p-6">
                <h3 class="text-xl font-bold text-[#111111] mb-4">Order Details</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="font-semibold text-gray-600 mb-2">Shipping Address</h4>
                        <p class="text-[#111111]"><?= htmlspecialchars($order['customer_name']) ?></p>
                        <p class="text-gray-600"><?= htmlspecialchars($order['shipping_address']) ?></p>
                        <p class="text-gray-600"><?= htmlspecialchars($order['shipping_city']) ?> <?= htmlspecialchars($order['shipping_postal_code']) ?></p>
                        <p class="text-gray-600"><?= htmlspecialchars($order['customer_phone']) ?></p>
                    </div>
                    <div>
                        <h4 class="font-semibold text-gray-600 mb-2">Order Summary</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-600">Subtotal</span>
                                <span class="font-medium"><?= formatPrice($order['subtotal']) ?></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-600">Shipping</span>
                                <span class="font-medium"><?= $order['shipping_cost'] == 0 ? 'FREE' : formatPrice($order['shipping_cost']) ?></span>
                            </div>
                            <div class="flex justify-between pt-2 border-t">
                                <span class="font-semibold">Total Paid</span>
                                <span class="font-bold text-[#C1121F]"><?= formatPrice($order['total']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Help -->
            <div class="bg-[#F8F9FB] rounded-2xl p-6 text-center">
                <h3 class="text-lg font-bold text-[#111111] mb-2">Need Help?</h3>
                <p class="text-gray-600 mb-4">Contact our support team</p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="mailto:<?= getSetting('contact_email') ?>" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-white border-2 border-[#C1121F] text-[#C1121F] rounded-lg font-medium hover:bg-[#C1121F] hover:text-white transition-colors">
                        <i class="fas fa-envelope"></i>
                        Email Us
                    </a>
                    <a href="tel:<?= getSetting('contact_phone') ?>" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-[#C1121F] text-white rounded-lg font-medium hover:bg-[#9B0F18] transition-colors">
                        <i class="fas fa-phone"></i>
                        Call Us
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!$order && !$trackingNumber): ?>
        <!-- No Search - Show Info -->
        <div class="bg-white rounded-2xl shadow-lg p-8 text-center">
            <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-[#F8F9FB] flex items-center justify-center">
                <i class="fas fa-search text-4xl text-gray-400"></i>
            </div>
            <h3 class="text-xl font-bold text-[#111111] mb-2">Enter Your Order Number</h3>
            <p class="text-gray-600 mb-6">Find it in your confirmation email</p>
            <div class="max-w-md mx-auto bg-[#F8F9FB] rounded-lg p-4 text-left mb-8">
                <p class="text-sm text-gray-600 mb-2"><strong>Example:</strong></p>
                <p class="font-mono text-[#111111]">MCS-20250131-ABC12</p>
            </div>
            
            <!-- Recent Orders -->
            <?php if (!empty($recentOrders)): ?>
            <div class="text-left max-w-lg mx-auto">
                <h4 class="font-semibold text-[#111111] mb-3 text-sm">Recent Orders (Click to Track):</h4>
                <div class="space-y-2">
                    <?php foreach ($recentOrders as $ro): ?>
                    <a href="?order=<?= htmlspecialchars($ro['order_number']) ?>" 
                       class="block p-3 bg-gray-50 rounded-lg hover:bg-[#FDEDEE] transition-colors group">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="font-mono text-sm font-semibold text-[#111111] group-hover:text-[#C1121F]">
                                    <?= htmlspecialchars($ro['order_number']) ?>
                                </p>
                                <p class="text-xs text-gray-500"><?= htmlspecialchars($ro['customer_name']) ?> - <?= formatPrice($ro['total']) ?></p>
                            </div>
                            <span class="text-xs px-2 py-1 rounded-full bg-gray-200 text-gray-600">
                                <?= ucfirst($ro['status']) ?>
                            </span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Powered by SkelerSecurity -->
<?php include __DIR__ . '/includes/footer.php'; ?>
