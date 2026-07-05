<?php
/**
 * Newsletter Subscription Handler
 */
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/functions.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    
    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        if (subscribeToNewsletter($email)) {
            flash('success', 'Thank you for subscribing!');
        } else {
            flash('error', 'You are already subscribed.');
        }
    } else {
        flash('error', 'Please enter a valid email address.');
    }
}

// Redirect back to referring page or home
$referer = $_SERVER['HTTP_REFERER'] ?? baseUrl() . '/index.php';
redirect($referer);
