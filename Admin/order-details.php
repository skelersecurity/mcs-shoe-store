<?php
/**
 * Order Details Modal Content
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    echo '<p class="text-red-500 text-center">Access denied</p>';
    exit;
}

$orderId = (int) ($_GET['id'] ?? 0);
$order = getOrderById($orderId);

if (!$order) {
    echo '<p class="text-red-500 text-center">Order not found</p>';
    exit;
}

$orderItems = getOrderItems($order['id']);
?>

<div class="space-y-6">
    <!-- Order Info -->
    <div class="grid grid-cols-2 gap-4">
        <div>
            <p class="text-sm text-gray-500">Order Number</p>
            <p class="font-mono font-semibold text-[#111111]"><?= $order['order_number'] ?></p>
        </div>
        <div>
            <p class="text-sm text-gray-500">Order Date</p>
            <p class="font-semibold text-[#111111]"><?= date('M d, Y h:i A', strtotime($order['created_at'])) ?></p>
        </div>
        <div>
            <p class="text-sm text-gray-500">Order Status</p>
            <span class="px-3 py-1 text-sm font-medium rounded-full <?= getStatusColor($order['status']) ?>"><?= ucfirst($order['status']) ?></span>
        </div>
        <div>
            <p class="text-sm text-gray-500">Payment Method</p>
            <p class="font-semibold text-[#111111]"><?= ucfirst($order['payment_method_type']) ?></p>
        </div>
        <div>
            <p class="text-sm text-gray-500">Payment Status</p>
            <span class="px-3 py-1 text-sm font-medium rounded-full <?= getStatusColor($order['payment_status']) ?>"><?= ucfirst(str_replace('_', ' ', $order['payment_status'])) ?></span>
        </div>
    </div>

    <?php if ($order['payment_screenshot_path']): ?>
    <div class="border-t border-gray-200 pt-6">
        <h3 class="font-semibold text-[#111111] mb-3">Payment Screenshot</h3>
        <div class="relative w-full max-w-sm mx-auto">
            <img src="<?= baseUrl() . '/' . $order['payment_screenshot_path'] ?>" alt="Payment Screenshot" class="w-full h-auto rounded-lg shadow-md cursor-pointer mb-4" onclick="viewPaymentScreenshotFull('<?= baseUrl() . '/' . $order['payment_screenshot_path'] ?>')">
            <?php if ($order['payment_status'] === 'payment_uploaded'): ?>
            <div class="flex items-center justify-center gap-4">
                <form action="orders.php" method="POST" class="flex-1" onsubmit="return confirm('Verify this payment?')">
                    <input type="hidden" name="action" value="verify_payment">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <button type="submit" class="w-full bg-green-500 text-white px-4 py-2 rounded-lg font-semibold hover:bg-green-600 transition-colors">Verify</button>
                </form>
                <form action="orders.php" method="POST" class="flex-1" onsubmit="return confirm('Reject this payment?')">
                    <input type="hidden" name="action" value="reject_payment">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <button type="submit" class="w-full bg-red-500 text-white px-4 py-2 rounded-lg font-semibold hover:bg-red-600 transition-colors">Reject</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
        <p class="text-xs text-gray-500 text-center mt-2">Click image to view full size</p>
    </div>
    <?php endif; ?>

    <!-- Customer Info -->
    <div class="bg-[#F8F9FB] rounded-lg p-4">
        <h3 class="font-semibold text-[#111111] mb-3">Customer Information</h3>
        <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
                <span class="text-gray-500">Name:</span>
                <span class="ml-2 font-medium text-[#111111]"><?= $order['customer_name'] ?></span>
            </div>
            <div>
                <span class="text-gray-500">Email:</span>
                <span class="ml-2 font-medium text-[#111111]"><?= $order['customer_email'] ?></span>
            </div>
            <div>
                <span class="text-gray-500">Phone:</span>
                <span class="ml-2 font-medium text-[#111111]"><?= $order['customer_phone'] ?></span>
            </div>
            <div>
                <span class="text-gray-500">City:</span>
                <span class="ml-2 font-medium text-[#111111]"><?= $order['shipping_city'] ?> <?= $order['shipping_postal_code'] ?></span>
            </div>
        </div>
        <div class="mt-3 text-sm">
            <span class="text-gray-500">Address:</span>
            <span class="ml-2 font-medium text-[#111111]"><?= $order['shipping_address'] ?></span>
        </div>
    </div>

    <!-- Order Items -->
    <div>
        <h3 class="font-semibold text-[#111111] mb-3">Order Items</h3>
        <div class="border border-gray-200 rounded-lg overflow-hidden">
            <table class="w-full">
                <thead class="bg-[#F8F9FB]">
                    <tr>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Item</th>
                        <th class="px-4 py-2 text-left text-xs font-medium text-gray-500">Size/Color</th>
                        <th class="px-4 py-2 text-center text-xs font-medium text-gray-500">Qty</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Price</th>
                        <th class="px-4 py-2 text-right text-xs font-medium text-gray-500">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($orderItems as $item): ?>
                    <tr>
                        <td class="px-4 py-3 text-sm font-medium text-[#111111]"><?= $item['name'] ?></td>
                        <td class="px-4 py-3 text-sm text-gray-600">
                            <?php if ($item['size'] || $item['color']): ?>
                                <span class="bg-gray-100 px-2 py-1 rounded text-[10px] uppercase font-bold">
                                    <?= $item['size'] ? 'Size: ' . $item['size'] : '' ?>
                                    <?= ($item['size'] && $item['color']) ? ' | ' : '' ?>
                                    <?= $item['color'] ? 'Color: ' . $item['color'] : '' ?>
                                </span>
                            <?php else: ?>
                                <span class="text-gray-400">N/A</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-center text-gray-600"><?= $item['quantity'] ?></td>
                        <td class="px-4 py-3 text-sm text-right text-gray-600"><?= formatPrice($item['price']) ?></td>
                        <td class="px-4 py-3 text-sm text-right font-semibold text-[#111111]"><?= formatPrice($item['subtotal']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Order Totals -->
    <div class="bg-[#F8F9FB] rounded-lg p-4">
        <div class="space-y-2">
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">Subtotal</span>
                <span class="font-medium text-[#111111]"><?= formatPrice($order['subtotal']) ?></span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">Shipping</span>
                <span class="font-medium text-[#111111]"><?= $order['shipping_cost'] == 0 ? 'FREE' : formatPrice($order['shipping_cost']) ?></span>
            </div>
            <div class="flex justify-between text-sm">
                <span class="text-gray-500">Tax</span>
                <span class="font-medium text-[#111111]"><?= formatPrice($order['tax']) ?></span>
            </div>
            <div class="border-t border-gray-200 pt-2 flex justify-between text-base font-bold">
                <span class="text-[#111111]">Total Paid</span>
                <span class="text-[#C1121F]"><?= formatPrice($order['total']) ?></span>
            </div>
        </div>
    </div>

    <?php if ($order['notes']): ?>
    <div>
        <h3 class="font-semibold text-[#111111] mb-2">Order Notes</h3>
        <p class="text-sm text-gray-600 bg-yellow-50 p-3 rounded-lg"><?= nl2br($order['notes']) ?></p>
    </div>
    <?php endif; ?>
</div>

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

<script>
    function viewPaymentScreenshotFull(imageUrl) {
        // This function will be called by Admin/orders.php which contains the modal
        // for viewing the screenshot. We need to find the parent modal or re-implement here.
        // For now, let's assume `Admin/orders.php`'s modal is globally accessible or passed.
        // Or, more simply, open in new tab for full view.
        window.open(imageUrl, '_blank');
    }

    function verifyPayment(orderId) {
        if (confirm('Are you sure you want to verify this payment? This will mark the order as processing.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'orders.php'; // Relative to current directory
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'verify_payment';
            form.appendChild(actionInput);

            const orderIdInput = document.createElement('input');
            orderIdInput.type = 'hidden';
            orderIdInput.name = 'order_id';
            orderIdInput.value = orderId;
            form.appendChild(orderIdInput);

            document.body.appendChild(form);
            form.submit();
        }
    }

    function rejectPayment(orderId) {
        if (confirm('Are you sure you want to reject this payment? This will mark the order as cancelled.')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'orders.php'; // Relative to current directory
            
            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = 'reject_payment';
            form.appendChild(actionInput);

            const orderIdInput = document.createElement('input');
            orderIdInput.type = 'hidden';
            orderIdInput.name = 'order_id';
            orderIdInput.value = orderId;
            form.appendChild(orderIdInput);

            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
