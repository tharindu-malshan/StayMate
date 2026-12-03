<?php

require_once __DIR__ . '/../includes/admin-access.php';

// Check POST request and CSRF token
checkForm();

// Get property ID from the form
$property_id = filter_var(
    formValue('property_id'),
    FILTER_VALIDATE_INT
);

// Get the selected status
$status = formValue('status');

// Validate property ID
if (!$property_id || $property_id < 1) {

    goToPage(
        'admin-properties.php',
        'error',
        'Invalid property.'
    );
}

// Validate approval status
if ($status !== 'approved' && $status !== 'rejected') {

    goToPage(
        'admin-properties.php',
        'error',
        'Invalid approval status.'
    );
}

try {

    // Update the selected property
    $query = $conn->prepare(
        "UPDATE properties
         INNER JOIN users
         ON properties.owner_id = users.user_id

         SET properties.approval_status = ?

         WHERE properties.property_id = ?
         AND properties.approval_status = 'pending'
         AND properties.is_deleted = 0
         AND users.role = 'owner'
         AND users.is_blocked = 0"
    );

    $query->bind_param(
        'si',
        $status,
        $property_id
    );

    $query->execute();

    // Check whether a property was updated
    if ($query->affected_rows === 0) {

        goToPage(
            'admin-properties.php',
            'error',
            'This property cannot be updated.'
        );
    }

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    goToPage(
        'admin-properties.php',
        'error',
        'Could not update property.'
    );
}

// Show success message
goToPage(
    'admin-properties.php',
    'success',
    'Property ' . $status . ' successfully.'
);