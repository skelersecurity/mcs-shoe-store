<?php
/**
 * Admin Dashboard
 */
require_once __DIR__ . '/includes/header.php';

// Redirect to login if not authenticated
if (!$isAdminLoggedIn) {
    redirect(baseUrl() . '/Admin/login.php');
}

$stats = getDashboardStats();
$recentOrders = getOrders(5);

// Fetch Chart Data
$revenueData = getRevenueByDay(7);
$statusData = getOrderStatusStats();
$topProducts = getTopSellingProducts(5);
$categoryStats = getCategorySalesStats();
?>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6">
    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
        <!-- Total Orders -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center">
                    <i class="fas fa-shopping-bag text-blue-600 text-xl"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[#111111]"><?= $stats['total_orders'] ?></h3>
            <p class="text-gray-500 mt-1">Total Orders</p>
        </div>

        <!-- Pending Orders -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-yellow-100 flex items-center justify-center">
                    <i class="fas fa-clock text-yellow-600 text-xl"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[#111111]"><?= $stats['pending_orders'] ?></h3>
            <p class="text-gray-500 mt-1">Pending Orders</p>
        </div>

        <!-- Total Revenue -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center">
                    <i class="fas fa-dollar-sign text-green-600 text-xl"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[#111111]"><?= formatPrice($stats['total_revenue']) ?></h3>
            <p class="text-gray-500 mt-1">Total Revenue</p>
        </div>

        <!-- Total Customers -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center">
                    <i class="fas fa-users text-purple-600 text-xl"></i>
                </div>
            </div>
            <h3 class="text-3xl font-bold text-[#111111]"><?= $stats['total_customers'] ?></h3>
            <p class="text-gray-500 mt-1">Total Customers</p>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Revenue Trend -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-bold text-[#111111] mb-6">Revenue Trend (Last 7 Days)</h3>
            <div class="h-[300px]">
                <canvas id="revenueChart"></canvas>
            </div>
        </div>

        <!-- Order Status Distribution -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-bold text-[#111111] mb-6">Order Status</h3>
            <div class="h-[300px]">
                <canvas id="statusChart"></canvas>
            </div>
        </div>

        <!-- Top Selling Products -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-bold text-[#111111] mb-6">Top 5 Products</h3>
            <div class="h-[300px]">
                <canvas id="productsChart"></canvas>
            </div>
        </div>

        <!-- Category Sales -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h3 class="text-lg font-bold text-[#111111] mb-6">Sales by Category</h3>
            <div class="h-[300px]">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Orders -->
    <div class="bg-white rounded-xl shadow-lg">
        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
            <h2 class="text-xl font-bold text-[#111111]">Recent Orders</h2>
            <a href="<?= url('Admin/orders.php') ?>" class="text-[#C1121F] text-sm font-medium hover:underline">View All</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Order #</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Customer</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Total</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($recentOrders as $order): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-medium"><?= $order['order_number'] ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= $order['customer_name'] ?></td>
                        <td class="px-6 py-4 text-sm font-semibold"><?= formatPrice($order['total']) ?></td>
                        <td class="px-6 py-4 text-sm">
                            <span class="px-3 py-1 text-xs font-medium rounded-full
                                <?= $order['status'] === 'pending' ? 'bg-yellow-100 text-yellow-700' :
                                   ($order['status'] === 'completed' ? 'bg-green-100 text-green-700' :
                                   ($order['status'] === 'cancelled' ? 'bg-red-100 text-red-700' : 'bg-blue-100 text-blue-700')) ?>">
                                <?= ucfirst($order['status']) ?>
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-500"><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="<?= url('Admin/products.php?action=add') ?>" class="p-6 bg-white rounded-xl shadow-lg hover:shadow-xl transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-[#C1121F] text-white flex items-center justify-center">
                    <i class="fas fa-plus"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-[#111111]">Add Product</h3>
                    <p class="text-sm text-gray-500">Create new product</p>
                </div>
            </div>
        </a>

        <a href="<?= url('Admin/orders.php') ?>" class="p-6 bg-white rounded-xl shadow-lg hover:shadow-xl transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-blue-600 text-white flex items-center justify-center">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-[#111111]">Manage Orders</h3>
                    <p class="text-sm text-gray-500">Process orders</p>
                </div>
            </div>
        </a>

        <a href="<?= url('Admin/categories.php') ?>" class="p-6 bg-white rounded-xl shadow-lg hover:shadow-xl transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-green-600 text-white flex items-center justify-center">
                    <i class="fas fa-tags"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-[#111111]">Categories</h3>
                    <p class="text-sm text-gray-500">Manage categories</p>
                </div>
            </div>
        </a>

        <a href="<?= url('Admin/banners.php') ?>" class="p-6 bg-white rounded-xl shadow-lg hover:shadow-xl transition-shadow">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-purple-600 text-white flex items-center justify-center">
                    <i class="fas fa-image"></i>
                </div>
                <div>
                    <h3 class="font-semibold text-[#111111]">Banners</h3>
                    <p class="text-sm text-gray-500">Manage banners</p>
                </div>
            </div>
        </a>
    </div>

    <!-- System Info -->
    <div class="bg-white rounded-xl shadow-lg p-6">
        <h2 class="text-xl font-bold text-[#111111] mb-4">System Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">PHP Version</p>
                <p class="text-lg font-semibold"><?= phpversion() ?></p>
            </div>
            <div class="p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">Database</p>
                <p class="text-lg font-semibold">SQLite</p>
            </div>
            <div class="p-4 bg-gray-50 rounded-lg">
                <p class="text-sm text-gray-500">Session ID</p>
                <p class="text-xs font-mono break-all"><?= mcs_session_id() ?></p>
            </div>
        </div>
        <p class="text-center text-xs text-gray-400 mt-4">Secured by SkelerSecurity</p>
    </div>
</div>

<script>
// Chart Defaults
Chart.defaults.font.family = "'Inter', sans-serif";
Chart.defaults.color = '#6B7280';

// Revenue Chart
const revenueCtx = document.getElementById('revenueChart').getContext('2d');
new Chart(revenueCtx, {
    type: 'line',
    data: {
        labels: <?= json_encode(array_column($revenueData, 'date')) ?>,
        datasets: [{
            label: 'Revenue (PKR)',
            data: <?= json_encode(array_column($revenueData, 'revenue')) ?>,
            borderColor: '#C1121F',
            backgroundColor: 'rgba(193, 18, 31, 0.1)',
            fill: true,
            tension: 0.4,
            borderWidth: 3,
            pointBackgroundColor: '#C1121F'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
            x: { grid: { display: false } }
        }
    }
});

// Status Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: <?= json_encode(array_map('ucfirst', array_column($statusData, 'status'))) ?>,
        datasets: [{
            data: <?= json_encode(array_column($statusData, 'count')) ?>,
            backgroundColor: ['#FBBF24', '#3B82F6', '#8B5CF6', '#10B981', '#EF4444', '#6366F1'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { position: 'bottom', labels: { usePointStyle: true, padding: 20 } }
        },
        cutout: '70%'
    }
});

// Products Chart
const productsCtx = document.getElementById('productsChart').getContext('2d');
new Chart(productsCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($topProducts, 'name')) ?>,
        datasets: [{
            label: 'Total Units Sold',
            data: <?= json_encode(array_column($topProducts, 'total_sold')) ?>,
            backgroundColor: '#111111',
            borderRadius: 8
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { beginAtZero: true, grid: { display: false } },
            y: { grid: { display: false } }
        }
    }
});

// Category Chart
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
new Chart(categoryCtx, {
    type: 'bar',
    data: {
        labels: <?= json_encode(array_column($categoryStats, 'name')) ?>,
        datasets: [{
            label: 'Total Orders',
            data: <?= json_encode(array_column($categoryStats, 'total_sales')) ?>,
            backgroundColor: '#C1121F',
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
            x: { grid: { display: false } }
        }
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
