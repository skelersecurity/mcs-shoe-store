<?php
/**
 * Admin Login Page
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

// Redirect if already logged in
if (mcs_session_has('admin_logged_in') && mcs_session_get('admin_logged_in') === true) {
    redirect(baseUrl() . '/Admin/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter both email and password.';
    } else {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'admin' AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            mcs_session_set('admin_logged_in', true);
            mcs_session_set('admin_user_id', $user['id']);
            mcs_session_set('admin_email', $user['email']);
            mcs_session_regenerate();
            redirect(baseUrl() . '/Admin/index.php');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - MCS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-[#111111] min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md">
        <!-- Logo -->
        <div class="text-center mb-8">
            <h1 class="text-4xl font-bold text-white">MCS<span class="text-[#C1121F]">.</span></h1>
            <p class="text-gray-400 mt-2">Admin Panel</p>
        </div>

        <!-- Login Form -->
        <div class="bg-white rounded-xl shadow-2xl p-8">
            <h2 class="text-2xl font-bold text-[#111111] mb-6 text-center">Sign In</h2>
            
            <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-600 rounded-lg text-sm">
                <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" class="space-y-6">
                <div>
                    <label class="block text-sm font-medium text-[#6B7280] mb-2">Email Address</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="email" name="email" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>"
                               class="w-full pl-12 pr-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                    </div>
                </div>
                
                <div>
                    <label class="block text-sm font-medium text-[#6B7280] mb-2">Password</label>
                    <div class="relative">
                        <i class="fas fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                        <input type="password" name="password" required
                               class="w-full pl-12 pr-4 py-3 rounded-lg border border-[rgba(0,0,0,0.1)] focus:outline-none focus:border-[#C1121F] focus:ring-1 focus:ring-[#C1121F] transition-all">
                    </div>
                </div>
                
                <button type="submit" 
                        class="w-full bg-[#C1121F] text-white py-3 rounded-lg font-semibold hover:bg-[#9B0F18] transition-colors shadow-lg">
                    Sign In
                </button>
            </form>
            
            <div class="mt-6 pt-6 border-t border-[rgba(0,0,0,0.1)] text-center text-sm text-gray-500">
                <p>Contact SkelerSecurity incase of loosing access</p>
            </div>
        </div>
        
        <div class="text-center mt-6">
            <a href="<?= url('index.php') ?>" class="text-gray-400 hover:text-white transition-colors text-sm">
                <i class="fas fa-arrow-left mr-2"></i>Back to Website
            </a>
        </div>
        <p class="text-center text-gray-600 text-xs mt-8">Secured by SkelerSecurity</p>
    </div>
</body>
</html>
