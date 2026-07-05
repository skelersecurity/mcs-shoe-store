<?php
/**
 * Order Tracking Management - Admin
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Check admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/');
}

$pdo = getDB();

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    try {
        if ($_POST['action'] === 'update_tracking') {
            $orderId = (int) $_POST['order_id'];
            $status = sanitize($_POST['status']);
            $trackingNumber = sanitize($_POST['tracking_number']);
            $courierName = sanitize($_POST['courier_name']);
            $estimatedDelivery = sanitize($_POST['estimated_delivery']);
            $message = sanitize($_POST['message']);
            
            updateOrderWithTracking($orderId, $status, $trackingNumber, $courierName, $estimatedDelivery);
            flash('success', 'Tracking updated!');
            redirect(baseUrl() . '/Admin/order-tracking.php?order=' . $orderId);
            
        } elseif ($_POST['action'] === 'add_update') {
            $orderId = (int) $_POST['order_id'];
            $status = sanitize($_POST['status']);
            $message = sanitize($_POST['message']);
            
            addOrderTracking($orderId, $status, $message);
            updateOrderStatus($orderId, $status);
            flash('success', 'Tracking update added!');
            redirect(baseUrl() . '/Admin/order-tracking.php?order=' . $orderId);
        }
    } catch (Exception $e) {
        flash('error', 'Error: ' . $e->getMessage());
        redirect(baseUrl() . '/Admin/order-tracking.php');
    }
}

// Get order if specified
$orderId = $_GET['order'] ?? null;
$order = null;
$orderItems = [];
$trackingHistory = [];

if ($orderId) {
    $order = getOrderById((int) $orderId);
    if ($order) {
        $orderItems = getOrderItems($order['id']);
        $trackingHistory = getOrderTracking($order['id']);
    }
}

// Get all orders
$orders = getOrders(50);

$pageTitle = 'Order Tracking';
require_once __DIR__ . '/includes/header.php';
?>

<?php if ($order): ?>
<!-- Tracking Detail View -->
<div class="max-w-6xl mx-auto">
    <div class="flex items-center gap-4 mb-6">
        <a href="<?= url('Admin/orders.php') ?>" class="text-gray-400 hover:text-[#111111]">
            <i class="fas fa-arrow-left"></i>
        </a>
        <h2 class="text-2xl font-bold text-[#111111]">
            Track Order #<?= htmlspecialchars($order['order_number']) ?>
        </h2>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Timeline -->
        <div class="lg:col-span-2 space-y-6">
            <!-- Current Status -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <?php 
                $statusInfo = getTrackingStatusInfo($order['status']);
                $colorClasses = [
                    'yellow' => 'bg-yellow-500',
                    'blue' => 'bg-blue-500',
                    'purple' => 'bg-purple-500',
                    'indigo' => 'bg-indigo-500',
                    'green' => 'bg-green-500',
                    'red' => 'bg-red-500',
                    'gray' => 'bg-gray-500',
                ];
                ?>
                <div class="flex items-center justify-between mb-6">
                    <div>
                        <h3 class="text-lg font-bold text-[#111111]">Current Status</h3>
                        <p class="text-gray-600 text-sm">Updated: <?= date('M d, Y h:i A', strtotime($order['updated_at'])) ?></p>
                    </div>
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-white font-medium <?= $colorClasses[$statusInfo['color']] ?>">
                        <i class="fas <?= $statusInfo['icon'] ?>"></i>
                        <?= $statusInfo['label'] ?>
                    </span>
                </div>

                <!-- Progress -->
                <div class="relative">
                    <div class="absolute left-0 right-0 top-4 h-1 bg-gray-200 rounded-full"></div>
                    <?php 
                    $statuses = ['pending', 'processing', 'shipped', 'out_for_delivery', 'delivered'];
                    $currentStep = array_search($order['status'], $statuses);
                    if ($currentStep === false) $currentStep = 0;
                    ?>
                    <div class="absolute left-0 top-4 h-1 bg-[#C1121F] rounded-full transition-all" 
                         style="width: <?= (($currentStep + 1) / count($statuses)) * 100 ?>%"></div>
                    <div class="relative flex justify-between">
                        <?php foreach ($statuses as $index => $status): 
                        $stepInfo = getTrackingStatusInfo($status);
                        $isComplete = $index <= $currentStep;
                        ?>
                        <div class="text-center">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center mx-auto mb-2 transition-all
                                        <?= $isComplete ? 'bg-[#C1121F] text-white' : 'bg-gray-200 text-gray-400' ?>">
                                <i class="fas <?= $stepInfo['icon'] ?> text-xs"></i>
                            </div>
                            <span class="text-xs text-gray-600 hidden lg:block"><?= $stepInfo['label'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- History -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-bold text-[#111111] mb-4">Tracking History</h3>
                <div class="space-y-4">
                    <?php foreach (array_reverse($trackingHistory) as $tracking): 
                    $stepInfo = getTrackingStatusInfo($tracking['status']);
                    ?>
                    <div class="flex gap-4 pb-4 border-b border-gray-100 last:border-0">
                        <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0
                                    <?= $colorClasses[$stepInfo['color']] ?> text-white">
                            <i class="fas <?= $stepInfo['icon'] ?> text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center justify-between mb-1">
                                <h4 class="font-semibold text-[#111111]"><?= $stepInfo['label'] ?></h4>
                                <span class="text-xs text-gray-500"><?= date('M d, Y h:i A', strtotime($tracking['created_at'])) ?></span>
                            </div>
                            <p class="text-gray-600 text-sm mb-2"><?= htmlspecialchars($tracking['message']) ?></p>
                            <?php if (!empty($tracking['tracking_number']) || !empty($tracking['courier_name']) || !empty($tracking['estimated_delivery'])): ?>
                            <div class="flex flex-wrap gap-4 text-xs text-gray-500">
                                <?php if (!empty($tracking['tracking_number'])): ?>
                                <span><i class="fas fa-barcode mr-1"></i><?= htmlspecialchars($tracking['tracking_number']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($tracking['courier_name'])): ?>
                                <span><i class="fas fa-truck mr-1"></i><?= htmlspecialchars($tracking['courier_name']) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($tracking['estimated_delivery'])): ?>
                                <span><i class="fas fa-calendar mr-1"></i>Est. <?= date('M d, Y', strtotime($tracking['estimated_delivery'])) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Update Form -->
        <div class="space-y-6">
            <!-- Quick Update -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-bold text-[#111111] mb-4">Update Status</h3>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="update_tracking">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Status</label>
                        <select name="status" required class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                            <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                            <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                            <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                            <option value="out_for_delivery" <?= $order['status'] === 'out_for_delivery' ? 'selected' : '' ?>>Out for Delivery</option>
                            <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Delivered</option>
                            <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Tracking Number</label>
                        <input type="text" name="tracking_number" 
                               value="<?= $trackingHistory ? $trackingHistory[0]['tracking_number'] : '' ?>"
                               placeholder="MCS1234567"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Courier</label>
                        <input type="text" name="courier_name" 
                               value="<?= $trackingHistory ? $trackingHistory[0]['courier_name'] : '' ?>"
                               placeholder="MCS Logistics"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Est. Delivery</label>
                        <input type="date" name="estimated_delivery" 
                               value="<?= $trackingHistory ? $trackingHistory[0]['estimated_delivery'] : '' ?>"
                               class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-600 mb-2">Message</label>
                        <textarea name="message" rows="2" 
                                  placeholder="Status update message..."
                                  class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F]"><?= $trackingHistory ? htmlspecialchars($trackingHistory[0]['message']) : '' ?></textarea>
                    </div>
                    
                    <button type="submit" class="w-full bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors">
                        <i class="fas fa-save mr-2"></i>
                        Update Tracking
                    </button>
                </form>
            </div>

            <!-- Order Info -->
            <div class="bg-white rounded-xl shadow-lg p-6">
                <h3 class="text-lg font-bold text-[#111111] mb-4">Order Info</h3>
                <div class="space-y-3 text-sm">
                    <div>
                        <span class="text-gray-600">Customer:</span>
                        <p class="font-medium"><?= htmlspecialchars($order['customer_name']) ?></p>
                    </div>
                    <div>
                        <span class="text-gray-600">Email:</span>
                        <p class="font-medium"><?= htmlspecialchars($order['customer_email']) ?></p>
                    </div>
                    <div>
                        <span class="text-gray-600">Phone:</span>
                        <p class="font-medium"><?= htmlspecialchars($order['customer_phone']) ?></p>
                    </div>
                    <div>
                        <span class="text-gray-600">Total:</span>
                        <p class="font-bold text-[#C1121F]"><?= formatPrice($order['total']) ?></p>
                    </div>
                    <div>
                        <a href="<?= url('Admin/orders.php') ?>" class="text-[#C1121F] hover:underline text-sm">
                            View Full Order <i class="fas fa-arrow-right ml-1"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- Orders List -->
<div class="space-y-6">
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-[#111111]">Order Tracking</h2>
            <p class="text-gray-500 mt-1">Manage shipment tracking</p>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tracking #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Last Update</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($orders as $o): 
                    $tracking = getOrderTracking($o['id']);
                    $latestTracking = $tracking ? $tracking[0] : null;
                    $statusInfo = getTrackingStatusInfo($o['status']);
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
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-medium"><?= htmlspecialchars($o['order_number']) ?></td>
                        <td class="px-6 py-4 text-sm">
                            <div>
                                <p class="font-medium"><?= htmlspecialchars($o['customer_name']) ?></p>
                                <p class="text-gray-500 text-xs"><?= htmlspecialchars($o['customer_email']) ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="px-3 py-1 text-xs font-medium rounded-full <?= $colorClasses[$statusInfo['color']] ?>">
                                <?= $statusInfo['label'] ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <?php if ($latestTracking && !empty($latestTracking['tracking_number'])): ?>
                            <span class="font-mono"><?= htmlspecialchars($latestTracking['tracking_number']) ?></span>
                            <?php else: ?>
                            <span class="text-gray-400">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500">
                            <?php if ($latestTracking): ?>
                            <?= date('M d, Y', strtotime($latestTracking['created_at'])) ?>
                            <?php else: ?>
                            <?= date('M d, Y', strtotime($o['created_at'])) ?>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4">
                            <a href="?order=<?= $o['id'] ?>" 
                               class="text-[#C1121F] hover:text-[#9B0F18] text-sm font-medium">
                                Manage Tracking
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
