<?php

require_once __DIR__ . '/../auth/form.php';

// Check whether the logged-in user is an admin
if (
    empty($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'admin'
) {
    http_response_code(403);
    exit('Only admins can access this page.');
}

// Prevent browser caching
header('Cache-Control: no-store');

// Connect to the database
require_once __DIR__ . '/db.php';

// Get the admin ID
$admin_id = $_SESSION['user_id'];

// Check the admin account in the database
$query = $conn->prepare(
    "SELECT user_id FROM users
     WHERE user_id = ?
     AND role = 'admin'
     AND is_blocked = 0"
);

$query->bind_param('i', $admin_id);

$query->execute();

$admin = $query->get_result()->fetch_assoc();

// Deny access if the account is not allowed
if (!$admin) {
    http_response_code(403);
    exit('Access denied.');
}