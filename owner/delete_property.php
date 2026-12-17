<?php

require_once __DIR__ . '/../auth/form.php';
checkForm();

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'owner') {
    http_response_code(403);
    exit('Only owners can delete properties.');
}

$property_id = filter_var(formValue('property_id'), FILTER_VALIDATE_INT);
if (!$property_id || $property_id < 1) {
    goToPage('my-properties.php', 'error', 'Invalid property.');
}

require_once __DIR__ . '/../includes/db.php';

try {
    // Hide the listing only if it belongs to this active owner.
    $query = $conn->prepare(
        "UPDATE properties SET is_deleted = 1
         WHERE property_id = ? AND owner_id = ? AND is_deleted = 0
         AND EXISTS (
             SELECT 1 FROM users
             WHERE user_id = properties.owner_id AND role = 'owner' AND is_blocked = 0
         )"
    );
    $query->bind_param('ii', $property_id, $_SESSION['user_id']);
    $query->execute();

    if ($query->affected_rows === 0) {
        goToPage('my-properties.php', 'error', 'Property unavailable or already deleted.');
    }
} catch (mysqli_sql_exception $e) {
    error_log($e->getMessage());
    goToPage('my-properties.php', 'error', 'Could not delete property. Please try again.');
}

goToPage('my-properties.php', 'success', 'Property deleted successfully.');
