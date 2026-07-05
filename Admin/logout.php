<?php
/**
 * Admin Logout Handler
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/functions.php';

mcs_session_destroy();
redirect(baseUrl() . '/Admin/');
