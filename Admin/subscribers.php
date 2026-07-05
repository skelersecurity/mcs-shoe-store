<?php
/**
 * Admin Subscribers Management
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Require admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/login.php');
}

$pdo = getDB();

// Handle delete BEFORE any output
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $stmt = $pdo->prepare("UPDATE subscribers SET is_active=0 WHERE id=?");
    $stmt->execute([$id]);
    flash('success', 'Subscriber removed successfully!');
    redirect(baseUrl() . '/Admin/subscribers.php');
}

// Handle export BEFORE any output
if (isset($_GET['export'])) {
    $subscribers = getSubscribers();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="subscribers_' . date('Y-m-d') . '.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Email', 'Subscribed At']);
    foreach ($subscribers as $sub) {
        fputcsv($output, [$sub['id'], $sub['email'], $sub['created_at']]);
    }
    fclose($output);
    exit;
}

// Now include header (after any redirects)
$pageTitle = 'Subscribers';
require_once __DIR__ . '/includes/header.php';

$subscribers = getSubscribers();
?>

<div class="space-y-6">
    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-bold text-[#111111]">Newsletter Subscribers</h2>
            <p class="text-gray-500 mt-1"><?= count($subscribers) ?> people subscribed to your newsletter</p>
        </div>
        <a href="?export=1" class="bg-green-600 text-white px-6 py-3 rounded-lg font-semibold hover:bg-green-700 transition-colors flex items-center gap-2">
            <i class="fas fa-download"></i>
            Export CSV
        </a>
    </div>

    <!-- Subscribers List -->
    <div class="bg-white rounded-xl shadow-lg overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full">
                <thead class="bg-[#F8F9FB]">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">#</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Email Address</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Subscribed At</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($subscribers as $sub): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500"><?= $sub['id'] ?></td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <span class="font-medium text-[#111111]"><?= $sub['email'] ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?= date('M d, Y', strtotime($sub['created_at'])) ?>
                            <span class="text-xs block"><?= date('h:i A', strtotime($sub['created_at'])) ?></span>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <a href="?delete=<?= $sub['id'] ?>" 
                               onclick="return confirm('Remove this subscriber?')"
                               class="text-red-600 hover:text-red-800 text-sm font-medium">
                                Remove
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        
        <?php if (empty($subscribers)): ?>
        <div class="text-center py-12">
            <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gray-100 flex items-center justify-center">
                <i class="fas fa-envelope text-gray-400 text-2xl"></i>
            </div>
            <p class="text-gray-500">No subscribers yet</p>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
