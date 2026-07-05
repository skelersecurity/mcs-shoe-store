<?php
/**
 * Admin Orders Management
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Require admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/login.php');
}

$pdo = getDB();

// Handle status update BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $orderId = (int) $_POST['order_id'];
    $order = getOrderById($orderId); // Fetch order to get current payment details

    if (!$order) {
        flash('error', 'Order not found.');
        redirect(baseUrl() . '/Admin/orders.php');
    }

    if ($_POST['action'] === 'update_status') {
        $status = sanitize($_POST['status']);
        updateOrderStatus($orderId, $status);
        flash('success', 'Order status updated to ' . ucfirst($status) . '!');
    } elseif ($_POST['action'] === 'verify_payment') {
        if (updateOrderPaymentDetails($orderId, $order['payment_screenshot_path'], 'payment_verified')) {
            updateOrderStatus($orderId, 'processing'); // Move order to processing after payment verification
            flash('success', 'Payment verified and order status updated to processing!');
        } else {
            flash('error', 'Failed to verify payment.');
        }
    } elseif ($_POST['action'] === 'reject_payment') {
        if (updateOrderPaymentDetails($orderId, $order['payment_screenshot_path'], 'payment_rejected')) {
            updateOrderStatus($orderId, 'cancelled'); // Cancel order if payment is rejected
            flash('success', 'Payment rejected and order status updated to cancelled!');
            // Optionally: Delete or move the screenshot file
        } else {
            flash('error', 'Failed to reject payment.');
        }
    }
    redirect(baseUrl() . '/Admin/orders.php');
}

// Now include header (after all logic)
$pageTitle = 'Orders';
require_once __DIR__ . '/includes/header.php';

// Get filter
$filter = $_GET['filter'] ?? 'all';
$statusOptions = ['all', 'pending', 'processing', 'shipped', 'completed', 'cancelled'];

// Get orders
if ($filter === 'all') {
    $orders = getOrders();
} else {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE status = ? ORDER BY created_at DESC");
    $stmt->execute([$filter]);
    $orders = $stmt->fetchAll();
}

// Status color mapping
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

<div class="space-y-6">
    <!-- Header & Filters -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <h2 class="text-2xl font-bold text-[#111111]">All Orders</h2>
            <p class="text-gray-500 mt-1"><?= count($orders) ?> orders found</p>
        </div>
        
        <!-- Filter Tabs -->
        <div class="flex items-center gap-2 overflow-x-auto pb-2">
            <span class="text-sm font-medium text-gray-600 mr-2 whitespace-nowrap">Filter:</span>
            <?php foreach ($statusOptions as $opt): ?>
            <a href="?filter=<?= $opt ?>" 
               class="px-4 py-2 rounded-lg text-sm font-medium whitespace-nowrap transition-colors
                      <?= $filter === $opt ? 'bg-[#C1121F] text-white' : 'bg-white text-gray-600 hover:bg-gray-100' ?>">
                <?= ucfirst($opt) ?>
                <?php if ($opt !== 'all'): ?>
                    <?php
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM orders WHERE status = ?");
                    $stmt->execute([$opt]);
                    $count = $stmt->fetch()['count'];
                    ?>
                    <span class="ml-1 px-2 py-0.5 text-xs rounded-full <?= $filter === $opt ? 'bg-white/20' : 'bg-gray-100' ?>"><?= $count ?></span>
                <?php endif; ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F8F9FB]">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Items</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Order Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Payment Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="8" class="px-6 py-12 text-center text-gray-500">
                            <i class="fas fa-inbox text-4xl text-gray-300 mb-3"></i>
                            <p>No orders found</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                    <?php $orderItems = getOrderItems($order['id']); ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="font-mono font-medium text-[#111111]"><?= $order['order_number'] ?></span>
                        </td>
                        <td class="px-6 py-4">
                            <div>
                                <p class="font-medium text-[#111111]"><?= $order['customer_name'] ?></p>
                                <p class="text-sm text-gray-500"><?= $order['customer_email'] ?></p>
                                <p class="text-xs text-gray-400"><?= $order['customer_phone'] ?></p>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            <div class="max-w-xs">
                                <?php foreach (array_slice($orderItems, 0, 2) as $item): ?>
                                <p class="text-sm text-gray-600 truncate"><?= $item['name'] ?> ×<?= $item['quantity'] ?></p>
                                <?php endforeach; ?>
                                <?php if (count($orderItems) > 2): ?>
                                <p class="text-xs text-gray-400">+<?= count($orderItems) - 2 ?> more items</p>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="font-bold text-[#111111]"><?= formatPrice($order['total']) ?></span>
                            <?php if ($order['shipping_cost'] == 0): ?>
                            <span class="text-xs text-green-600 block"><i class="fas fa-truck"></i> Free</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <form method="POST" class="inline">
                                <input type="hidden" name="action" value="update_status">
                                <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                                <select name="status" onchange="this.form.submit()" 
                                        class="px-3 py-1.5 text-xs font-medium rounded-full border-0 cursor-pointer focus:ring-2 focus:ring-[#C1121F] <?= getStatusColor($order['status']) ?>">
                                    <option value="pending" <?= $order['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                                    <option value="processing" <?= $order['status'] === 'processing' ? 'selected' : '' ?>>Processing</option>
                                    <option value="shipped" <?= $order['status'] === 'shipped' ? 'selected' : '' ?>>Shipped</option>
                                    <option value="completed" <?= $order['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                                    <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                </select>
                            </form>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="px-3 py-1.5 text-xs font-medium rounded-full <?= getStatusColor($order['payment_status']) ?>">
                                <?= ucfirst(str_replace('_', ' ', $order['payment_status'])) ?>
                            </span>
                            <?php if ($order['payment_status'] === 'payment_uploaded' && $order['payment_screenshot_path']): ?>
                                <button onclick="viewPaymentScreenshot('<?= baseUrl() . '/' . $order['payment_screenshot_path'] ?>')" 
                                        class="text-xs text-blue-600 hover:text-blue-800 ml-1">
                                    <i class="fas fa-image"></i> View
                                </button>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?= date('M d, Y', strtotime($order['created_at'])) ?>
                            <span class="text-xs block"><?= date('h:i A', strtotime($order['created_at'])) ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center gap-2">
                                <a href="<?= url('Admin/order-tracking.php?order=' . $order['id']) ?>" 
                                   class="text-[#C1121F] hover:text-[#9B0F18] text-sm font-medium">
                                    <i class="fas fa-truck mr-1"></i>Track
                                </a>
                                <button onclick="viewOrderDetails(<?= $order['id'] ?>, '<?= $order['order_number'] ?>')" 
                                        class="text-blue-600 hover:text-blue-800 text-sm font-medium">
                                    <i class="fas fa-eye mr-1"></i>View
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Order Details Modal -->
<div id="order-modal" class="hidden fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-gray-100 flex items-center justify-between sticky top-0 bg-white">
            <h2 class="text-xl font-bold text-[#111111]">Order Details</h2>
            <button onclick="closeOrderModal()" class="text-gray-400 hover:text-gray-600">
                <i class="fas fa-times text-xl"></i>
            </button>
        </div>
        <div id="order-modal-content" class="p-6">
            <div class="text-center py-8">
                <i class="fas fa-spinner fa-spin text-3xl text-[#C1121F]"></i>
                <p class="text-gray-500 mt-4">Loading order details...</p>
            </div>
        </div>
    </div>
</div>

<!-- Screenshot Viewer Modal -->
<div id="screenshot-modal" class="hidden fixed inset-0 bg-black/75 z-[60] flex items-center justify-center p-4">
    <div class="bg-white rounded-xl shadow-2xl max-w-3xl w-full max-h-[90vh] overflow-y-auto relative">
        <button onclick="closeScreenshotModal()" class="absolute top-3 right-3 text-white bg-black/50 rounded-full p-2 hover:bg-black/75">
            <i class="fas fa-times text-xl"></i>
        </button>
        <img id="screenshot-viewer" src="" alt="Payment Screenshot" class="w-full h-auto rounded-xl">
    </div>
</div>

<script>
function viewOrderDetails(orderId, orderNumber) {
    const modal = document.getElementById('order-modal');
    const content = document.getElementById('order-modal-content');
    
    modal.classList.remove('hidden');
    
    // Load order details
    fetch('<?= url('Admin/order-details.php') ?>?id=' + orderId)
        .then(response => response.text())
        .then(html => {
            content.innerHTML = html;
        })
        .catch(error => {
            content.innerHTML = '<p class="text-red-500 text-center">Error loading order details</p>';
        });
}

function closeOrderModal() {
    document.getElementById('order-modal').classList.add('hidden');
}

function viewPaymentScreenshot(imageUrl) {
    const modal = document.getElementById('screenshot-modal');
    const viewer = document.getElementById('screenshot-viewer');
    viewer.src = imageUrl;
    modal.classList.remove('hidden');
}

function closeScreenshotModal() {
    document.getElementById('screenshot-modal').classList.add('hidden');
    document.getElementById('screenshot-viewer').src = ''; // Clear image src
}

// Close modal on outside click
document.getElementById('order-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeOrderModal();
    }
});

document.getElementById('screenshot-modal').addEventListener('click', function(e) {
    if (e.target === this) {
        closeScreenshotModal();
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
