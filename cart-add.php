<?php
/**
 * Add to Cart Handler
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = (int) ($_POST['product_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 1);
    $size = sanitize($_POST['size'] ?? '');
    $color = sanitize($_POST['color'] ?? '');
    
    if ($productId > 0 && $quantity > 0) {
        $pdo = getDB();
        
        // Find variant if size or color is provided
        $variantId = null;
        if (!empty($size) || !empty($color)) {
            $sql = "SELECT id FROM product_variants WHERE product_id = ?";
            $params = [$productId];
            
            if (!empty($size)) {
                $sql .= " AND size = ?";
                $params[] = $size;
            }
            if (!empty($color)) {
                $sql .= " AND color = ?";
                $params[] = $color;
            }
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $variant = $stmt->fetch();
            if ($variant) {
                $variantId = $variant['id'];
            }
        }

        // Get product to check stock
        $stmt = $pdo->prepare("SELECT stock_quantity FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();
        
        if ($product && $product['stock_quantity'] >= $quantity) {
            addToCart($productId, $variantId, $quantity);
            flash('success', 'Product added to cart!');
        } else {
            flash('error', 'Insufficient stock available.');
        }
    } else {
        flash('error', 'Invalid product or quantity.');
    }
}

// Redirect back to the referring page or home
$referer = $_SERVER['HTTP_REFERER'] ?? baseUrl() . '/index.php';
redirect($referer);
