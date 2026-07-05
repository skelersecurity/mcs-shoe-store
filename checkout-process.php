<?php
/**
 * Checkout Process Handler
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(baseUrl() . '/checkout.php');
}

// Get form data
$data = [
    'name' => sanitize($_POST['name'] ?? ''),
    'email' => sanitize($_POST['email'] ?? ''),
    'phone' => sanitize($_POST['phone'] ?? ''),
    'address' => sanitize($_POST['address'] ?? ''),
    'city' => sanitize($_POST['city'] ?? ''),
    'postal_code' => sanitize($_POST['postal_code'] ?? ''),
    'notes' => sanitize($_POST['notes'] ?? ''),
    'payment_method' => sanitize($_POST['payment_method'] ?? 'cod')
];

// Validate
$errors = [];
if (empty($data['name'])) $errors[] = 'Name is required';
if (empty($data['email'])) $errors[] = 'Email is required';
if (empty($data['phone'])) $errors[] = 'Phone is required';
if (empty($data['address'])) $errors[] = 'Address is required';
if (empty($data['city'])) $errors[] = 'City is required';
if (empty($data['postal_code'])) $errors[] = 'Postal code is required';

if (!empty($errors)) {
    flash('error', implode(', ', $errors));
    redirect(baseUrl() . '/checkout.php');
}

// Create order
$orderId = createOrder($data);

if ($orderId) {
    $order = getOrderById($orderId);
    
    mcs_session_set('last_order_id', $orderId);
    mcs_session_set('last_order_number', $order['order_number']);

    // Redirect based on payment method
    if (in_array($data['payment_method'], ['jazzcash', 'easypaisa'])) {
        flash('success', 'Order placed successfully! Please upload your payment screenshot.');
        redirect(baseUrl() . '/upload_payment.php?order=' . $order['order_number']);
    } else {
        flash('success', 'Order placed successfully! Your order number is ' . $order['order_number']);
        redirect(baseUrl() . '/order-confirmation.php?order=' . $order['order_number']);
    }
} else {
    flash('error', 'Failed to place order. Please try again.');
    redirect(baseUrl() . '/checkout.php');
}
