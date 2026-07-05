<?php
/**
 * Order Confirmation Page
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

$orderNumber = !empty($_GET['order']) ? sanitize($_GET['order']) : mcs_session_get('last_order_number');
$order = null;

if ($orderNumber) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$orderNumber]);
    $order = $stmt->fetch();
}

if (!$order) {
    redirect(baseUrl() . '/index.php');
}

$orderItems = getOrderItems($order['id']);
$pageTitle = 'Order Confirmation';
include __DIR__ . '/includes/header.php';
?>

<main class="pt-[120px] min-h-screen bg-[#F8F9FB]">
    <div class="max-w-3xl mx-auto px-4 py-12">
        <!-- Success Message -->
        <div class="bg-white rounded-xl shadow-lg p-8 text-center mb-8">
            <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-green-100 flex items-center justify-center">
                <i class="fas fa-check text-4xl text-green-500"></i>
            </div>
            <h1 class="text-3xl font-bold text-[#111111] mb-2">Order Confirmed!</h1>
            <p class="text-[#6B7280] mb-4">Thank you for your purchase</p>
            <div class="inline-block bg-[#F8F9FB] px-6 py-3 rounded-lg">
                <p class="text-sm text-[#6B7280] mb-1">Order Number</p>
                <p class="text-xl font-bold text-[#111111]"><?= $order['order_number'] ?></p>
            </div>

            <!-- Tracking Link -->
            <div class="mt-8 pt-6 border-t border-gray-100 max-w-md mx-auto">
                <p class="text-sm font-semibold text-[#111111] mb-2">Save this link to track your order</p>
                <p class="text-sm text-[#6B7280] mb-4">Copy this URL to visit and trace your order anytime. The order tracing is shown below on this page.</p>
                
                <div class="flex items-center gap-2 bg-[#F8F9FB] p-2 rounded-lg border border-gray-200 text-left">
                    <input type="text" readonly value="<?= url('order-confirmation.php?order=' . $order['order_number']) ?>" 
                           id="trackingUrl" class="flex-1 bg-transparent border-none text-xs text-[#6B7280] focus:ring-0 overflow-hidden text-ellipsis px-2">
                    <button onclick="copyTrackingUrl()" class="bg-[#111111] text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-gray-800 transition-colors flex items-center gap-2 whitespace-nowrap">
                        <i class="fas fa-copy"></i>
                        <span id="copyText">Copy Link</span>
                    </button>
                </div>
            </div>

            <script>
            function copyTrackingUrl() {
                var copyText = document.getElementById("trackingUrl");
                copyText.select();
                copyText.setSelectionRange(0, 99999);
                navigator.clipboard.writeText(copyText.value);
                
                var btnText = document.getElementById("copyText");
                btnText.innerText = "Copied!";
                setTimeout(function() {
                    btnText.innerText = "Copy Link";
                }, 2000);
            }
            </script>
        </div>

        <?php if ($order['payment_status'] === 'pending_upload'): ?>
            <div class="bg-yellow-50 rounded-xl border border-yellow-200 p-6 mb-8 text-center">
                <p class="text-lg font-semibold text-yellow-800 mb-2">Payment Awaiting Screenshot Upload</p>
                <p class="text-yellow-700">Your order has been placed successfully, but we are awaiting your payment screenshot for verification.</p>
                <a href="<?= url('upload_payment.php?order=' . $order['order_number']) ?>" class="mt-4 inline-block bg-yellow-600 text-white px-6 py-3 rounded-lg hover:bg-yellow-700 transition-colors">
                    Upload Payment Screenshot
                </a>
            </div>
        <?php elseif ($order['payment_status'] === 'payment_uploaded'): ?>
            <div class="bg-blue-50 rounded-xl border border-blue-200 p-6 mb-8 text-center">
                <p class="text-lg font-semibold text-blue-800 mb-2">Payment Screenshot Uploaded</p>
                <p class="text-blue-700">Thank you for uploading your payment screenshot. We are currently reviewing it. Your order will be processed shortly after verification.</p>
            </div>
        <?php elseif ($order['payment_status'] === 'payment_verified'): ?>
            <div class="bg-green-50 rounded-xl border border-green-200 p-6 mb-8 text-center">
                <p class="text-lg font-semibold text-green-800 mb-2">Payment Verified!</p>
                <p class="text-green-700">Your payment has been successfully verified. Your order is now being processed.</p>
            </div>
        <?php elseif ($order['payment_status'] === 'payment_rejected'): ?>
            <div class="bg-red-50 rounded-xl border border-red-200 p-6 mb-8 text-center">
                <p class="text-lg font-semibold text-red-800 mb-2">Payment Rejected</p>
                <p class="text-red-700">Unfortunately, your payment could not be verified. Please contact customer support for assistance.</p>
            </div>
        <?php endif; ?>

        <!-- Order Details -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6">Order Details</h2>
            
            <!-- Items -->
            <div class="space-y-4 mb-6">
                <?php foreach ($orderItems as $item): ?>
                <?php if (!is_array($item) || empty($item)) continue; // Skip if item is not a valid array ?>
                <div class="flex gap-4 pb-4 border-b border-[rgba(0,0,0,0.1)] last:border-0">
                    <div class="w-20 h-20 bg-[#F8F9FB] rounded-lg overflow-hidden flex-shrink-0">
                        <img src="<?= getProductImage($item['product_image'] ?? null) ?>" 
                             alt="<?= $item['name'] ?? 'Product Image' ?>" 
                             class="w-full h-full object-cover">
                    </div>
                    <div class="flex-1">
                        <h3 class="font-semibold text-[#111111]"><?= $item['name'] ?? 'N/A' ?></h3>
                        <?php if (($item['size'] ?? '') || ($item['color'] ?? '')): ?>
                        <p class="text-xs text-[#C1121F] font-medium">
                            <?= ($item['size'] ?? '') ? 'Size: ' . $item['size'] : '' ?>
                            <?= (($item['size'] ?? '') && ($item['color'] ?? '')) ? ' | ' : '' ?>
                            <?= ($item['color'] ?? '') ? 'Color: ' . $item['color'] : '' ?>
                        </p>
                        <?php endif; ?>
                        <p class="text-sm text-[#6B7280]">Quantity: <?= $item['quantity'] ?? '1' ?></p>
                    </div>
                    <p class="font-semibold text-[#111111]"><?= formatPrice($item['subtotal'] ?? 0) ?></p>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Totals -->
            <div class="bg-[#F8F9FB] rounded-lg p-4 space-y-2">
                <div class="flex justify-between text-[#6B7280]">
                    <span>Subtotal</span>
                    <span><?= formatPrice($order['subtotal']) ?></span>
                </div>
                <div class="flex justify-between text-[#6B7280]">
                    <span>Shipping</span>
                    <span><?= $order['shipping_cost'] == 0 ? 'FREE' : formatPrice($order['shipping_cost']) ?></span>
                </div>
                <div class="flex justify-between text-[#6B7280]">
                    <span>Tax</span>
                    <span><?= formatPrice($order['tax']) ?></span>
                </div>
                <div class="border-t border-[rgba(0,0,0,0.1)] pt-2 flex justify-between text-lg font-bold text-[#111111]">
                    <span>Total Paid</span>
                    <span class="text-[#C1121F]"><?= formatPrice($order['total']) ?></span>
                </div>
            </div>
        </div>

        <!-- Shipping Info -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6">Shipping Information</h2>
            <div class="space-y-2 text-[#6B7280]">
                <p><span class="font-medium text-[#111111]">Name:</span> <?= $order['customer_name'] ?></p>
                <p><span class="font-medium text-[#111111]">Email:</span> <?= $order['customer_email'] ?></p>
                <p><span class="font-medium text-[#111111]">Phone:</span> <?= $order['customer_phone'] ?></p>
                <p><span class="font-medium text-[#111111]">Address:</span> <?= $order['shipping_address'] ?></p>
                <p><span class="font-medium text-[#111111]">City:</span> <?= $order['shipping_city'] ?> <?= $order['shipping_postal_code'] ?></p>
            </div>
        </div>

        <!-- Payment Info -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
            <h2 class="text-xl font-bold text-[#111111] mb-4">Payment Information</h2>
            <div class="space-y-2 text-[#6B7280]">
                <p><span class="font-medium text-[#111111]">Method:</span> <?= ucfirst($order['payment_method_type']) ?></p>
                <p><span class="font-medium text-[#111111]">Status:</span> <span class="font-semibold <?= getStatusColor($order['payment_status']) ?>"><?= ucfirst(str_replace('_', ' ', $order['payment_status'])) ?></span></p>
            </div>
        </div>

        <!-- Order Status Timeline -->
        <div class="bg-white rounded-xl shadow-lg p-8 mb-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6">Order Tracking</h2>
            <div class="relative">
                <!-- Timeline Connector Line -->
                <div class="absolute left-5 top-0 bottom-0 w-1 bg-gray-200"></div>

                <?php
                $trackingHistory = getOrderTracking($order['id']);
                $initialStatusAdded = false;

                // Check if tracking history is empty or doesn't start with an 'order_placed' type status
                if (empty($trackingHistory) || ($trackingHistory[0]['status'] !== 'pending' && $trackingHistory[0]['status'] !== 'paid_on_delivery')) {
                    // Add a placeholder for "Order Placed" if not already in history
                    ?>
                    <div class="flex items-start gap-4 mb-6 relative z-10">
                        <div class="w-10 h-10 rounded-full bg-gray-500 border-gray-600 text-white flex items-center justify-center z-10 border-2 border-white">
                            <i class="fas fa-receipt text-lg"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-[#111111]">Order Placed</p>
                            <p class="text-sm text-gray-500"><?= date('M d, Y - h:i A', strtotime($order['created_at'])) ?></p>
                        </div>
                    </div>
                    <?php
                    $initialStatusAdded = true;
                }

                if (empty($trackingHistory)): ?>
                    <?php if (!$initialStatusAdded): // Only show this if no 'Order Placed' was added manually ?>
                    <div class="flex items-center gap-4 mb-6">
                        <div class="w-10 h-10 rounded-full bg-gray-300 text-white flex items-center justify-center z-10 border-2 border-white">
                            <i class="fas fa-info-circle text-lg"></i>
                        </div>
                        <div>
                            <p class="font-semibold text-[#111111]">No tracking information available.</p>
                            <p class="text-sm text-gray-500">Order is being processed.</p>
                        </div>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <?php foreach ($trackingHistory as $track): ?>
                        <?php 
                            // Simple mapping for status names and icons
                            $statusInfo = getTrackingStatusInfo($track['status']); // Assumes getTrackingStatusInfo exists and maps status to label/icon/color
                            $iconClass = $statusInfo['icon'] ?? 'fa-circle'; // Default icon
                            $dotColorClass = match ($statusInfo['color'] ?? 'gray') {
                                'yellow' => 'bg-yellow-500 border-yellow-600',
                                'blue' => 'bg-blue-500 border-blue-600',
                                'purple' => 'bg-purple-500 border-purple-600',
                                'indigo' => 'bg-indigo-500 border-indigo-600',
                                'green' => 'bg-green-500 border-green-600',
                                'red' => 'bg-red-500 border-red-600',
                                default => 'bg-gray-500 border-gray-600',
                            };
                        ?>
                        <div class="flex items-start gap-4 mb-6 relative z-10">
                            <div class="w-10 h-10 rounded-full <?= $dotColorClass ?> text-white flex items-center justify-center z-10 border-2 border-white">
                                <i class="fas <?= $iconClass ?> text-lg"></i>
                            </div>
                            <div>
                                <p class="font-semibold text-[#111111]"><?= $statusInfo['label'] ?></p>
                                <p class="text-sm text-gray-500"><?= date('M d, Y - h:i A', strtotime($track['created_at'])) ?></p>
                                <?php if (!empty($track['message'])): ?>
                                <p class="text-sm text-gray-700 mt-1"><?= nl2br($track['message']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($track['tracking_number'])): ?>
                                <p class="text-xs text-blue-600 mt-1">Tracking #: <?= $track['tracking_number'] ?> (<?= $track['courier_name'] ?>)</p>
                                <?php endif; ?>
                                <?php if (!empty($track['estimated_delivery'])): ?>
                                <p class="text-xs text-gray-500 mt-1">Estimated Delivery: <?= date('M d, Y', strtotime($track['estimated_delivery'])) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Actions -->
        <div class="flex gap-4">
            <a href="<?= url('index.php') ?>" 
               class="flex-1 bg-[#C1121F] text-white text-center py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors">
                Continue Shopping
            </a>
            <a href="mailto:<?= getSetting('contact_email') ?>" 
               class="px-6 py-3 border-2 border-[#111111] rounded-lg font-semibold hover:bg-[#111111] hover:text-white transition-colors text-center">
                Need Help?
            </a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>

<?php
function getStatusColor($status) {
    $colors = [
        'pending' => 'bg-yellow-100 text-yellow-700',
        'processing' => 'bg-blue-100 text-blue-700',
        'shipped' => 'bg-purple-100 text-purple-700',
        'completed' => 'bg-green-100 text-green-700',
        'cancelled' => 'bg-red-100 text-red-700',
        'paid_on_delivery' => 'bg-gray-100 text-gray-700',
        'pending_upload' => 'bg-orange-100 text-orange-700',
        'payment_uploaded' => 'bg-indigo-100 text-indigo-700',
        'payment_verified' => 'bg-green-100 text-green-700',
        'payment_rejected' => 'bg-red-100 text-red-700',
    ];
    return $colors[$status] ?? 'bg-gray-100 text-gray-700';
}
?>
