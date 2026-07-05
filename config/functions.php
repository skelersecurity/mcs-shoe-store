<?php
/**
 * Helper Functions
 */

/**
 * Redirect to a URL
 */
function redirect($url) {
    header('Location: ' . $url);
    exit;
}

/**
 * Get base URL
 */
function baseUrl() {
    $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    
    // Dynamically detect base directory
    $scriptName = $_SERVER['SCRIPT_NAME'];
    $baseDir = str_replace('\\', '/', dirname($scriptName));
    
    // Handle cases where we are in a subdirectory of Admin
    if (strpos($baseDir, '/Admin') !== false) {
        $baseDir = str_replace('/Admin', '', $baseDir);
    }
    
    // Ensure baseDir is not just a single slash if in root
    $baseDir = ($baseDir === '/') ? '' : rtrim($baseDir, '/');
    
    return $protocol . '://' . $host . $baseDir;
}

/**
 * Get asset URL
 */
function asset($path) {
    return baseUrl() . '/' . ltrim($path, '/');
}

/**
 * Get page URL
 */
function url($path = '') {
    return baseUrl() . '/' . ltrim($path, '/');
}

/**
 * Get image URL from Unsplash
 */
function imageUrl($photoId, $width = 800, $height = 800) {
    return 'https://images.unsplash.com/' . $photoId . '?w=' . $width . '&h=' . $height . '&fit=crop';
}

/**
 * Format price in PKR
 */
function formatPrice($price) {
    return 'Rs ' . number_format($price, 0);
}

/**
 * Generate slug from string
 */
function generateSlug($string) {
    $string = strtolower(trim($string));
    $string = preg_replace('/[^a-z0-9-]/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

/**
 * Generate order number
 * Format: MCS-YYYYMMDD-XXXXX
 */
function generateOrderNumber() {
    $date = date('Ymd');
    $random = strtoupper(substr(uniqid(), -5));
    return 'MCS-' . $date . '-' . $random;
}

/**
 * Get cart count for current session
 */
function getCartCount() {
    $sessionId = mcs_session_id();
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) as count FROM cart WHERE session_id = ?");
    $stmt->execute([$sessionId]);
    $result = $stmt->fetch();
    return (int) $result['count'];
}

/**
 * Get cart total
 */
function getCartTotal() {
    $sessionId = mcs_session_id();
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(p.price * c.quantity), 0) as total
        FROM cart c
        JOIN products p ON c.product_id = p.id
        WHERE c.session_id = ?
    ");
    $stmt->execute([$sessionId]);
    $result = $stmt->fetch();
    return (float) $result['total'];
}

/**
 * Check if user is admin
 */
function isAdmin() {
    $userId = mcs_session_get('user_id');
    if (!$userId) return false;
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    return $user && $user['role'] === 'admin';
}

/**
 * Require admin access
 */
function requireAdmin() {
    if (!isAdmin()) {
        redirect(baseUrl() . '/Admin/login.php');
    }
}

/**
 * Sanitize input
 */
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * Flash message
 */
function flash($key, $message = null) {
    if ($message === null) {
        $value = mcs_session_get('flash_' . $key);
        mcs_session_remove('flash_' . $key);
        return $value;
    }
    mcs_session_set('flash_' . $key, $message);
}

/**
 * Get setting value
 */
function getSetting($key, $default = '') {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetch();
    return $result ? $result['value'] : $default;
}

/**
 * Update setting value
 */
function updateSetting($key, $value) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT OR REPLACE INTO settings (key, value, updated_at)
        VALUES (?, ?, CURRENT_TIMESTAMP)
    ");
    return $stmt->execute([$key, $value]);
}

/**
 * Get category by slug
 */
function getCategoryBySlug($slug) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE slug = ? AND is_active = 1");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * Get category by ID
 */
function getCategoryById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM categories WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get all active categories
 */
function getCategories() {
    $pdo = getDB();
    return $pdo->query("SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order")->fetchAll();
}

/**
 * Get products by category
 */
function getProductsByCategory($categoryId, $limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM products WHERE category_id = ? AND is_active = 1 ORDER BY created_at DESC";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$categoryId]);
    return $stmt->fetchAll();
}

/**
 * Get product by slug
 */
function getProductBySlug($slug) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ? AND is_active = 1");
    $stmt->execute([$slug]);
    return $stmt->fetch();
}

/**
 * Get featured products
 */
function getFeaturedProducts($limit = 8) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_featured = 1 AND is_active = 1 ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([(int) $limit]);
    return $stmt->fetchAll();
}

/**
 * Get all products
 */
function getAllProducts($limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    return $pdo->query($sql)->fetchAll();
}

/**
 * Get product variants
 */
function getProductVariants($productId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

/**
 * Get unique sizes for a product
 */
function getProductSizes($productId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT DISTINCT size FROM product_variants WHERE product_id = ? AND size IS NOT NULL ORDER BY size");
    $stmt->execute([$productId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/**
 * Get unique colors for a product
 */
function getProductColors($productId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT DISTINCT color, color_hex FROM product_variants WHERE product_id = ? AND color IS NOT NULL");
    $stmt->execute([$productId]);
    return $stmt->fetchAll();
}

/**
 * Add to cart
 */
function addToCart($productId, $variantId = null, $quantity = 1) {
    $sessionId = mcs_session_id();
    $pdo = getDB();
    
    // Check if item already exists
    if ($variantId) {
        $stmt = $pdo->prepare("SELECT * FROM cart WHERE session_id = ? AND product_id = ? AND variant_id = ?");
        $stmt->execute([$sessionId, $productId, $variantId]);
    } else {
        $stmt = $pdo->prepare("SELECT * FROM cart WHERE session_id = ? AND product_id = ? AND variant_id IS NULL");
        $stmt->execute([$sessionId, $productId]);
    }
    
    $existing = $stmt->fetch();
    
    if ($existing) {
        // Update quantity
        $stmt = $pdo->prepare("UPDATE cart SET quantity = quantity + ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$quantity, $existing['id']]);
    } else {
        // Insert new item
        $stmt = $pdo->prepare("INSERT INTO cart (session_id, product_id, variant_id, quantity) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$sessionId, $productId, $variantId, $quantity]);
    }
}

/**
 * Get cart items
 */
function getCartItems() {
    $sessionId = mcs_session_id();
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT c.*, p.name, p.price, p.image, p.slug, p.article_number, v.size, v.color
        FROM cart c
        JOIN products p ON c.product_id = p.id
        LEFT JOIN product_variants v ON c.variant_id = v.id
        WHERE c.session_id = ?
    ");
    $stmt->execute([$sessionId]);
    return $stmt->fetchAll();
}

/**
 * Update cart item quantity
 */
function updateCartQuantity($cartId, $quantity) {
    $pdo = getDB();
    if ($quantity <= 0) {
        $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
        return $stmt->execute([$cartId]);
    } else {
        $stmt = $pdo->prepare("UPDATE cart SET quantity = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        return $stmt->execute([$quantity, $cartId]);
    }
}

/**
 * Remove from cart
 */
function removeFromCart($cartId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("DELETE FROM cart WHERE id = ?");
    return $stmt->execute([$cartId]);
}

/**
 * Clear cart
 */
function clearCart() {
    $sessionId = mcs_session_id();
    $pdo = getDB();
    $stmt = $pdo->prepare("DELETE FROM cart WHERE session_id = ?");
    return $stmt->execute([$sessionId]);
}

/**
 * Create order
 */
function createOrder($data) {
    $pdo = getDB();
    $sessionId = mcs_session_id();
    $userId = mcs_session_get('user_id');
    
    $cartItems = getCartItems();
    if (empty($cartItems)) {
        return false;
    }
    
    $subtotal = 0;
    foreach ($cartItems as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
    
    $shippingCost = ($subtotal >= getSetting('free_shipping_threshold', 3000)) ? 0 : 200;
    $tax = $subtotal * 0.00; // No tax for now
    $total = $subtotal + $shippingCost + $tax;
    
    $orderNumber = generateOrderNumber();
    
    try {
        $pdo->beginTransaction();
        
        // Create order
        $stmt = $pdo->prepare("
            INSERT INTO orders (order_number, session_id, user_id, status, payment_method_type, payment_status, subtotal, shipping_cost, tax, total,
                customer_name, customer_email, customer_phone, shipping_address, shipping_city, shipping_postal_code, notes)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $paymentMethodType = $data['payment_method'];
        $paymentStatus = ($paymentMethodType == 'cod') ? 'paid_on_delivery' : 'pending_upload';

        $stmt->execute([
            $orderNumber,
            $sessionId,
            $userId,
            'pending', // Initial overall order status
            $paymentMethodType,
            $paymentStatus,
            $subtotal,
            $shippingCost,
            $tax,
            $total,
            $data['name'],
            $data['email'],
            $data['phone'],
            $data['address'],
            $data['city'],
            $data['postal_code'],
            $data['notes'] ?? ''
        ]);
        
        $orderId = $pdo->lastInsertId();
        
        // Create order items
        $stmt = $pdo->prepare("
            INSERT INTO order_items (order_id, product_id, variant_id, name, price, quantity, subtotal)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        
        foreach ($cartItems as $item) {
            $itemSubtotal = $item['price'] * $item['quantity'];
            $stmt->execute([
                $orderId,
                $item['product_id'],
                $item['variant_id'],
                $item['name'],
                $item['price'],
                $item['quantity'],
                $itemSubtotal
            ]);
        }
        
        // Clear cart
        clearCart();
        
        $pdo->commit();
        
        return $orderId;
    } catch (Exception $e) {
        $pdo->rollBack();
        return false;
    }
}

/**
 * Get orders
 */
function getOrders($limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM orders ORDER BY created_at DESC";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    return $pdo->query($sql)->fetchAll();
}

/**
 * Get order by ID
 */
function getOrderById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get product image URL
 */
function getProductImage($productOrId) {
    $imageId = null;
    
    if (is_array($productOrId)) {
        $imageId = $productOrId['image'] ?? null;
    } else if (is_numeric($productOrId) && (int)$productOrId > 0) {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT image FROM products WHERE id = ?");
        $stmt->execute([(int)$productOrId]);
        $result = $stmt->fetch();
        $imageId = $result ? $result['image'] : null;
    } else {
        $imageId = $productOrId; // Assume it's already an image ID or URL
    }
    
    if (!$imageId) {
        $imageId = 'photo-1543652711-77eeb35ae548'; // Default fallback
    }
    
    // Check if it's a full URL
    if (strpos($imageId, 'http') === 0) {
        return $imageId;
    }
    
    // It's an Unsplash ID
    return 'https://images.unsplash.com/' . $imageId . '?w=800&h=800&fit=crop&q=80';
}

/**
 * Get order items
 */
function getOrderItems($orderId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT oi.*, p.image as product_image, v.size, v.color
        FROM order_items oi
        LEFT JOIN products p ON oi.product_id = p.id
        LEFT JOIN product_variants v ON oi.variant_id = v.id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

/**
 * Update order status
 */
function updateOrderStatus($orderId, $status) {
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE orders SET status = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
    return $stmt->execute([$status, $orderId]);
}

/**
 * Get dashboard stats
 */
function getDashboardStats() {
    $pdo = getDB();
    
    $stats = [];
    
    // Total orders
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders");
    $stats['total_orders'] = $stmt->fetch()['count'];
    
    // Pending orders
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM orders WHERE status = 'pending'");
    $stats['pending_orders'] = $stmt->fetch()['count'];
    
    // Total revenue
    $stmt = $pdo->query("SELECT COALESCE(SUM(total), 0) as total FROM orders WHERE status != 'cancelled'");
    $stats['total_revenue'] = $stmt->fetch()['total'];
    
    // Total products
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM products WHERE is_active = 1");
    $stats['total_products'] = $stmt->fetch()['count'];
    
    // Total customers
    $stmt = $pdo->query("SELECT COUNT(DISTINCT session_id) as count FROM orders");
    $stats['total_customers'] = $stmt->fetch()['count'];
    
    return $stats;
}

/**
 * Analytics Functions
 */

/**
 * Get revenue by day for the last 7 days
 */
function getRevenueByDay($days = 7) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT date(created_at) as date, SUM(total) as revenue 
        FROM orders 
        WHERE status != 'cancelled' 
        AND created_at >= date('now', ?)
        GROUP BY date(created_at)
        ORDER BY date(created_at) ASC
    ");
    $stmt->execute(['-' . $days . ' days']);
    return $stmt->fetchAll();
}

/**
 * Get order status distribution
 */
function getOrderStatusStats() {
    $pdo = getDB();
    return $pdo->query("
        SELECT status, COUNT(*) as count 
        FROM orders 
        GROUP BY status
    ")->fetchAll();
}

/**
 * Get top selling products
 */
function getTopSellingProducts($limit = 5) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT p.name, SUM(oi.quantity) as total_sold
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status != 'cancelled'
        GROUP BY oi.product_id
        ORDER BY total_sold DESC
        LIMIT ?
    ");
    $stmt->execute([(int)$limit]);
    return $stmt->fetchAll();
}

/**
 * Get category sales distribution
 */
function getCategorySalesStats() {
    $pdo = getDB();
    return $pdo->query("
        SELECT c.name, COUNT(oi.id) as total_sales
        FROM order_items oi
        JOIN products p ON oi.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        JOIN orders o ON oi.order_id = o.id
        WHERE o.status != 'cancelled'
        GROUP BY c.id
        ORDER BY total_sales DESC
    ")->fetchAll();
}

/**
 * Get full banner image URL
 */
function getBannerImageUrl($imageValue, $width = 1200, $height = 600) {
    if (!$imageValue) {
        return 'https://images.unsplash.com/photo-1543652711-77eeb35ae548?w=' . $width . '&h=' . $height . '&fit=crop&q=80';
    }

    // Check if it's a full URL
    if (strpos($imageValue, 'http') === 0) {
        return $imageValue;
    }

    // It's an Unsplash ID
    return 'https://images.unsplash.com/' . $imageValue . '?w=' . $width . '&h=' . $height . '&fit=crop&q=80';
}

/**
 * Subscribe to newsletter
...
function subscribeToNewsletter($email) {
    $pdo = getDB();
    $stmt = $pdo->prepare("INSERT OR IGNORE INTO subscribers (email) VALUES (?)");
    return $stmt->execute([$email]);
}

/**
 * Get subscribers
 */
function getSubscribers() {
    $pdo = getDB();
    return $pdo->query("SELECT * FROM subscribers WHERE is_active = 1 ORDER BY created_at DESC")->fetchAll();
}

/**
 * Get banners by position
 */
function getBanners($position = 'home', $limit = null) {
    $pdo = getDB();
    $sql = "SELECT * FROM banners WHERE (position = ? OR position = 'all') AND is_active = 1 ORDER BY sort_order";
    if ($limit) {
        $sql .= " LIMIT " . (int) $limit;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$position]);
    return $stmt->fetchAll();
}

/**
 * Get all banners for admin
 */
function getAllBanners() {
    $pdo = getDB();
    return $pdo->query("SELECT * FROM banners ORDER BY sort_order")->fetchAll();
}

/**
 * Create banner
 */
function createBanner($data) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO banners (title, subtitle, image, background_color, text_color, button_text, button_link, button_color, position, sort_order)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([
        $data['title'],
        $data['subtitle'],
        $data['image'],
        $data['background_color'],
        $data['text_color'],
        $data['button_text'],
        $data['button_link'],
        $data['button_color'],
        $data['position'],
        $data['sort_order']
    ]);
}

/**
 * Update banner
 */
function updateBanner($id, $data) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        UPDATE banners SET 
            title=?, subtitle=?, image=?, background_color=?, text_color=?, 
            button_text=?, button_link=?, button_color=?, position=?, sort_order=?,
            updated_at=CURRENT_TIMESTAMP
        WHERE id=?
    ");
    return $stmt->execute([
        $data['title'],
        $data['subtitle'],
        $data['image'],
        $data['background_color'],
        $data['text_color'],
        $data['button_text'],
        $data['button_link'],
        $data['button_color'],
        $data['position'],
        $data['sort_order'],
        $id
    ]);
}

/**
 * Delete banner
 */
function deleteBanner($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("DELETE FROM banners WHERE id=?");
    return $stmt->execute([$id]);
}

/**
 * Toggle banner active status
 */
function toggleBannerStatus($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("UPDATE banners SET is_active = NOT is_active, updated_at=CURRENT_TIMESTAMP WHERE id=?");
    return $stmt->execute([$id]);
}

/**
 * Get banner by ID
 */
function getBannerById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM banners WHERE id=?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Order Tracking Functions
 */

/**
 * Add tracking update to order
 */
function addOrderTracking($orderId, $status, $message = '', $trackingNumber = '', $courierName = '', $estimatedDelivery = '') {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO order_tracking (order_id, status, message, tracking_number, courier_name, estimated_delivery)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    return $stmt->execute([$orderId, $status, $message, $trackingNumber, $courierName, $estimatedDelivery]);
}

/**
 * Get tracking history for order
 */
function getOrderTracking($orderId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM order_tracking WHERE order_id = ? ORDER BY created_at ASC");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

/**
 * Get order by tracking number
 */
function getOrderByTrackingNumber($trackingNumber) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_number = ?");
    $stmt->execute([$trackingNumber]);
    return $stmt->fetch();
}

/**
 * Get tracking status label and color
 */
function getTrackingStatusInfo($status) {
    $statusMap = [
        'pending' => ['label' => 'Pending', 'color' => 'yellow', 'icon' => 'fa-clock'],
        'processing' => ['label' => 'Processing', 'color' => 'blue', 'icon' => 'fa-cog'],
        'shipped' => ['label' => 'Shipped', 'color' => 'purple', 'icon' => 'fa-shipping-fast'],
        'out_for_delivery' => ['label' => 'Out for Delivery', 'color' => 'indigo', 'icon' => 'fa-truck'],
        'delivered' => ['label' => 'Delivered', 'color' => 'green', 'icon' => 'fa-check-circle'],
        'cancelled' => ['label' => 'Cancelled', 'color' => 'red', 'icon' => 'fa-times-circle'],
    ];
    return $statusMap[$status] ?? ['label' => ucfirst($status), 'color' => 'gray', 'icon' => 'fa-question'];
}

/**
 * Update order payment details
 */
function updateOrderPaymentDetails($orderId, $screenshotPath, $paymentStatus) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        UPDATE orders SET 
            payment_screenshot_path = ?, 
            payment_status = ?, 
            updated_at = CURRENT_TIMESTAMP 
        WHERE id = ?
    ");
    return $stmt->execute([$screenshotPath, $paymentStatus, $orderId]);
}

/**
 * Update order status and add tracking
 */
function updateOrderWithTracking($orderId, $status, $trackingNumber = '', $courierName = '', $estimatedDelivery = '') {
    $pdo = getDB();
    
    // Update order status
    updateOrderStatus($orderId, $status);
    
    // Add tracking entry
    $messages = [
        'pending' => 'Order placed successfully',
        'processing' => 'Order is being processed',
        'shipped' => 'Order has been shipped',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Order delivered successfully',
        'cancelled' => 'Order cancelled',
    ];
    
    return addOrderTracking(
        $orderId,
        $status,
        $messages[$status] ?? 'Status updated',
        $trackingNumber,
        $courierName,
        $estimatedDelivery
    );
}
