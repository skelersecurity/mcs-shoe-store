<?php
/**
 * Remove from Cart Handler
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

$cartId = (int) ($_GET['id'] ?? 0);

if ($cartId > 0) {
    removeFromCart($cartId);
    flash('success', 'Item removed from cart.');
}

redirect(baseUrl() . '/cart.php');
