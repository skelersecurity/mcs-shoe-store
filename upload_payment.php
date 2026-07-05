<?php
/**
 * Upload Payment Screenshot Page - Debug Version
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

$orderNumber = sanitize($_GET['order'] ?? '');

if (empty($orderNumber)) {
    die('Error: Order number missing in URL. Make sure to use ?order=YOUR_ORDER_NUMBER');
}

$order = getOrderByTrackingNumber($orderNumber);

if (!$order) {
    die('Error: Order not found for number: ' . htmlspecialchars($orderNumber));
}

// Handle Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['payment_screenshot'])) {
    $file = $_FILES['payment_screenshot'];
    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    
    if ($file['error'] === 0 && in_array($file['type'], $allowedTypes)) {
        $uploadDir = __DIR__ . '/uploads/payments/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $filename = uniqid() . '_' . basename($file['name']);
        $targetPath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $targetPath)) {
            $relativePath = 'uploads/payments/' . $filename;
            if (updateOrderPaymentDetails($order['id'], $relativePath, 'payment_uploaded')) {
                flash('success', 'Screenshot uploaded successfully. Please wait for verification.');
                header('Location: ' . baseUrl() . '/upload_payment.php?order=' . $orderNumber);
                exit;
            } else {
                $error = 'Failed to update order details.';
            }
        } else {
            $error = 'Failed to save uploaded file.';
        }
    } else {
        $error = 'Please upload a valid image file (JPG, PNG, or WEBP).';
    }
}

// Redirect to confirmation if already verified
if ($order['payment_status'] === 'payment_verified') {
    header('Location: ' . baseUrl() . '/order-confirmation.php?order=' . $orderNumber);
    exit;
}

// Get payment account info based on method
$accountInfo = [];
if ($order['payment_method_type'] === 'jazzcash') {
    $accountInfo = [
        'method' => 'JazzCash',
        'name' => getSetting('jazzcash_account_name', 'MCS Store'),
        'number' => getSetting('jazzcash_account_number', '03001234567'),
        'instructions' => 'Please transfer the total amount to the JazzCash account below and upload the confirmation screenshot.'
    ];
} elseif ($order['payment_method_type'] === 'easypaisa') {
    $accountInfo = [
        'method' => 'EasyPaisa',
        'name' => getSetting('easypaisa_account_name', 'MCS Store'),
        'number' => getSetting('easypaisa_account_number', '03001234567'),
        'instructions' => 'Please transfer the total amount to the EasyPaisa account below and upload the confirmation screenshot.'
    ];
}

$pageTitle = 'Upload Payment';
include __DIR__ . '/includes/header.php';
?>

<main class="pt-[120px] min-h-screen bg-[#F8F9FB]">
    <div class="max-w-[800px] mx-auto px-4 lg:px-20 py-12">
        <h1 class="text-3xl lg:text-4xl font-bold text-[#111111] mb-8 text-center">Complete Your Payment</h1>

        <?php if ($flash = flash('success')): ?>
            <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded mb-6 text-center">
                <?= $flash ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded mb-6 text-center">
                <?= $error ?>
            </div>
        <?php endif; ?>

        <?php if ($order['payment_status'] === 'pending_upload'): ?>
            <div class="bg-white rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-bold text-[#111111] mb-4">Order #<?= $order['order_number'] ?></h2>
                <p class="text-lg text-[#6B7280] mb-6">Total Amount: <span class="font-bold text-[#C1121F]"><?= formatPrice($order['total']) ?></span></p>

                <!-- Tracking Link -->
                <div class="mb-8 p-4 bg-gray-50 rounded-lg border border-gray-200">
                    <p class="text-sm font-semibold text-[#111111] mb-1">Verification Tracking</p>
                    <p class="text-sm text-[#6B7280] mb-3">Use this URL to check when your order has been verified:</p>
                    <div class="flex items-center gap-2 bg-white p-2 rounded-md border border-gray-200">
                        <input type="text" readonly value="<?= url('upload_payment.php?order=' . $order['order_number']) ?>" 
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

                <?php if (!empty($accountInfo)): ?>
                    <div class="mb-6">
                        <h3 class="text-xl font-semibold text-[#111111] mb-3"><?= $accountInfo['method'] ?> Payment Details</h3>
                        <p class="text-[#6B7280] leading-relaxed mb-4"><?= $accountInfo['instructions'] ?></p>
                        <div class="bg-[#F8F9FB] p-4 rounded-lg border border-[rgba(0,0,0,0.1)]">
                            <p class="font-medium text-[#111111]">Account Name: <span class="font-normal"><?= $accountInfo['name'] ?></span></p>
                            <p class="font-medium text-[#111111]">Account Number: <span class="font-normal"><?= $accountInfo['number'] ?></span></p>
                        </div>
                    </div>
                <?php endif; ?>

                <h3 class="text-xl font-semibold text-[#111111] mb-3">Upload Payment Screenshot</h3>
                <p class="text-[#6B7280] mb-4">Please upload a clear screenshot of your payment confirmation.</p>

                <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="payment_screenshot" class="block text-sm font-medium text-[#6B7280] mb-2">Select Screenshot</label>
                        <input type="file" name="payment_screenshot" id="payment_screenshot" accept="image/*" required
                               class="w-full text-sm text-[#111111] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-[#C1121F] file:text-white hover:file:bg-[#9B0F18] cursor-pointer">
                    </div>
                    <button type="submit" 
                            class="w-full bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors shadow-lg hover:-translate-y-0.5">
                        Upload Screenshot
                    </button>
                </form>
            </div>
        <?php elseif ($order['payment_status'] === 'payment_uploaded'): ?>
            <div class="bg-blue-50 rounded-xl border border-blue-200 p-6 mb-8 text-center">
                <p class="text-lg font-semibold text-blue-800 mb-2">Wait for Verification</p>
                <p class="text-blue-700">Thank you for uploading your payment screenshot. We are currently reviewing it. Your order will be processed shortly after verification.</p>

                <!-- Tracking Link -->
                <div class="mt-6 p-4 bg-white/50 rounded-lg border border-blue-200 max-w-md mx-auto text-left">
                    <p class="text-sm font-semibold text-blue-900 mb-1">Verification Tracking</p>
                    <p class="text-sm text-blue-700 mb-3">Use this URL to check when your order has been verified:</p>
                    <div class="flex items-center gap-2 bg-white p-2 rounded-md border border-blue-200">
                        <input type="text" readonly value="<?= url('upload_payment.php?order=' . $order['order_number']) ?>" 
                               id="trackingUrlUploaded" class="flex-1 bg-transparent border-none text-xs text-blue-800 focus:ring-0 overflow-hidden text-ellipsis px-2">
                        <button onclick="copyTrackingUrlUploaded()" class="bg-blue-600 text-white px-4 py-2 rounded-md text-sm font-semibold hover:bg-blue-700 transition-colors flex items-center gap-2 whitespace-nowrap">
                            <i class="fas fa-copy"></i>
                            <span id="copyTextUploaded">Copy Link</span>
                        </button>
                    </div>
                </div>

                <script>
                function copyTrackingUrlUploaded() {
                    var copyText = document.getElementById("trackingUrlUploaded");
                    copyText.select();
                    copyText.setSelectionRange(0, 99999);
                    navigator.clipboard.writeText(copyText.value);
                    
                    var btnText = document.getElementById("copyTextUploaded");
                    btnText.innerText = "Copied!";
                    setTimeout(function() {
                        btnText.innerText = "Copy Link";
                    }, 2000);
                }
                </script>

                <p class="text-sm text-blue-500 mt-4 italic">This page will automatically refresh every 10 seconds to check for verification...</p>
            </div>
            <script>
                // Check for status change every 10 seconds
                setTimeout(function() {
                    location.reload();
                }, 10000);
            </script>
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
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
