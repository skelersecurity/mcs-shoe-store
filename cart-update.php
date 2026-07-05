<?php
/**
 * Update Cart Handler
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cartId = (int) ($_POST['cart_id'] ?? 0);
    $quantity = (int) ($_POST['quantity'] ?? 1);
    
    if ($cartId > 0) {
        updateCartQuantity($cartId, $quantity);
    }
}

// Redirect back to cart
redirect(baseUrl() . '/cart.php');
