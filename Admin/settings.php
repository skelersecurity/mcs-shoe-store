<?php
/**
 * Admin Settings
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Require admin login
if (!mcs_session_has('admin_logged_in') || mcs_session_get('admin_logged_in') !== true) {
    redirect(baseUrl() . '/Admin/login.php');
}

$pdo = getDB();

// Handle form submission BEFORE any output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['change_password'])) {
    $settings = [
        'site_name' => sanitize($_POST['site_name']),
        'site_tagline' => sanitize($_POST['site_tagline']),
        'free_shipping_threshold' => (float) $_POST['free_shipping_threshold'],
        'currency' => sanitize($_POST['currency']),
        'contact_email' => sanitize($_POST['contact_email']),
        'contact_phone' => sanitize($_POST['contact_phone']),
        'contact_address' => sanitize($_POST['contact_address'])
    ];

    foreach ($settings as $key => $value) {
        updateSetting($key, $value);
    }

    flash('success', 'Settings saved successfully!');
    redirect(baseUrl() . '/Admin/settings.php');
}

// Handle password change
if (isset($_POST['change_password'])) {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    $errors = [];

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $errors[] = 'All password fields are required.';
    } elseif (strlen($newPassword) < 6) {
        $errors[] = 'New password must be at least 6 characters.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors[] = 'New passwords do not match.';
    } else {
        $adminId = mcs_session_get('admin_user_id');
        $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->execute([$adminId]);
        $admin = $stmt->fetch();

        if (!$admin || !password_verify($currentPassword, $admin['password'])) {
            $errors[] = 'Current password is incorrect.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($newPassword, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        $stmt->execute([$hash, $adminId]);
        flash('success', 'Password changed successfully!');
    } else {
        flash('error', implode(' ', $errors));
    }

    redirect(baseUrl() . '/Admin/settings.php');
}

// Now include header (after any redirects)
$pageTitle = 'Settings';
require_once __DIR__ . '/includes/header.php';

// Get current settings
$currentSettings = [];
$stmt = $pdo->query("SELECT * FROM settings");
foreach ($stmt->fetchAll() as $row) {
    $currentSettings[$row['key']] = $row['value'];
}
?>

<div class="max-w-4xl">
    <form method="POST" class="space-y-6">
        <!-- General Settings -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6 flex items-center gap-2">
                <i class="fas fa-store text-[#C1121F]"></i>
                General Settings
            </h2>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Site Name</label>
                    <input type="text" name="site_name" value="<?= $currentSettings['site_name'] ?? 'MCS' ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Site Tagline</label>
                    <input type="text" name="site_tagline" value="<?= $currentSettings['site_tagline'] ?? 'Premium Footwear' ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Currency</label>
                    <input type="text" name="currency" value="<?= $currentSettings['currency'] ?? 'PKR' ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>
            </div>
        </div>

        <!-- Shipping Settings -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6 flex items-center gap-2">
                <i class="fas fa-truck text-[#C1121F]"></i>
                Shipping Settings
            </h2>
            
            <div>
                <label class="block text-sm font-medium text-gray-600 mb-2">Free Shipping Threshold (PKR)</label>
                <input type="number" name="free_shipping_threshold" value="<?= $currentSettings['free_shipping_threshold'] ?? '3000' ?>"
                       class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                <p class="text-sm text-gray-500 mt-1">Orders above this amount get free shipping</p>
            </div>
        </div>

        <!-- Contact Settings -->
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6 flex items-center gap-2">
                <i class="fas fa-envelope text-[#C1121F]"></i>
                Contact Information
            </h2>
            
            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Contact Email</label>
                    <input type="email" name="contact_email" value="<?= $currentSettings['contact_email'] ?? '' ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Contact Phone</label>
                    <input type="text" name="contact_phone" value="<?= $currentSettings['contact_phone'] ?? '' ?>"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Business Address</label>
                    <textarea name="contact_address" rows="3" class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]"><?= $currentSettings['contact_address'] ?? '' ?></textarea>
                </div>
            </div>
        </div>

        <!-- Save Button -->
        <div class="flex gap-4">
            <button type="submit" class="flex-1 bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors">
                <i class="fas fa-save mr-2"></i>Save Settings
            </button>
        </div>
    </form>

    <!-- Password Change (separate form) -->
    <form method="POST" class="mt-6">
        <div class="bg-white rounded-xl shadow-lg p-6">
            <h2 class="text-xl font-bold text-[#111111] mb-6 flex items-center gap-2">
                <i class="fas fa-lock text-[#C1121F]"></i>
                Change Password
            </h2>

            <div class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Current Password</label>
                    <input type="password" name="current_password" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">New Password</label>
                    <input type="password" name="new_password" required minlength="6"
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                    <p class="text-sm text-gray-500 mt-1">At least 6 characters</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-600 mb-2">Confirm New Password</label>
                    <input type="password" name="confirm_password" required
                           class="w-full px-4 py-3 rounded-lg border border-gray-200 focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F]">
                </div>
            </div>

            <div class="mt-6">
                <button type="submit" name="change_password"
                        class="bg-[#111111] text-white px-6 py-3 rounded-lg font-semibold hover:bg-gray-800 transition-colors">
                    <i class="fas fa-key mr-2"></i>Change Password
                </button>
            </div>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
