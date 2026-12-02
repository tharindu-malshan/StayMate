<?php

require_once __DIR__ . '/../auth/form.php';

// Check form submission and CSRF token
checkForm();

// Check whether the user is logged in
if (empty($_SESSION['user_id'])) {
    goToPage('login.php', 'error', 'Please sign in first.');
}

// Only owners can add properties
if ($_SESSION['role'] !== 'owner') {
    http_response_code(403);
    exit('Only owners can add properties.');
}

// Show an error message
function propertyError($message)
{
    goToPage('add-property.php', 'error', $message);
}

// Get owner ID from session
$owner_id = $_SESSION['user_id'];

// Get values from the form
$title = trim(formValue('title'));
$description = trim(formValue('description'));
$price = trim(formValue('price'));
$room_type_id = filter_var(
    formValue('roomtype'),
    FILTER_VALIDATE_INT
);
$gender = formValue('genderPreference');
$availability = formValue('availabilityStatus');
$city = trim(formValue('city'));
$district = trim(formValue('district'));
$address = trim(formValue('address'));

$latitude = trim(formValue('latitude'));
$longitude = trim(formValue('longitude'));

// Check required fields
if (
    $title === '' ||
    $description === '' ||
    $city === '' ||
    $district === '' ||
    $address === ''
) {
    propertyError('Please fill all required fields.');
}

// Check field lengths
if (
    mb_strlen($title) > 150 ||
    mb_strlen($city) > 80 ||
    mb_strlen($district) > 50 ||
    mb_strlen($address) > 255 ||
    strlen($description) > 65535
) {
    propertyError('One or more fields are too long.');
}

// Check price
if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $price)) {
    propertyError('Enter a valid monthly price.');
}

// Check room type
if (!$room_type_id || $room_type_id < 1) {
    propertyError('Select a valid room type.');
}

// Check gender preference
if (!in_array($gender, ['boys', 'girls', 'any'], true)) {
    propertyError('Select a valid gender preference.');
}

// Check availability
if (!in_array($availability, ['available', 'occupied'], true)) {
    propertyError('Select a valid availability status.');
}

// Both coordinates must be entered together
if (($latitude === '') !== ($longitude === '')) {
    propertyError('Enter both latitude and longitude.');
}

// Check latitude
if ($latitude !== '') {
    if (!is_numeric($latitude) ||
        $latitude < -90 ||
        $latitude > 90) {
        propertyError('Enter a valid latitude.');
    }

    $latitude = (float) $latitude;
} else {
    $latitude = null;
}

// Check longitude
if ($longitude !== '') {
    if (!is_numeric($longitude) ||
        $longitude < -180 ||
        $longitude > 180) {
        propertyError('Enter a valid longitude.');
    }

    $longitude = (float) $longitude;
} else {
    $longitude = null;
}

// Connect to database
require_once __DIR__ . '/../includes/db.php';

try {

    // Check owner account
    $checkOwner = $conn->prepare(
        "SELECT user_id FROM users
         WHERE user_id = ?
         AND role = 'owner'
         AND is_blocked = 0"
    );

    $checkOwner->bind_param('i', $owner_id);
    $checkOwner->execute();

    if (!$checkOwner->get_result()->fetch_assoc()) {
        http_response_code(403);
        exit('Owner account is not allowed.');
    }

    // Check whether room type exists
    $checkRoom = $conn->prepare(
        "SELECT room_type_id FROM room_types
         WHERE room_type_id = ?"
    );

    $checkRoom->bind_param('i', $room_type_id);
    $checkRoom->execute();

    if (!$checkRoom->get_result()->fetch_assoc()) {
        propertyError('Room type does not exist.');
    }

    // Insert property into database
    $query = $conn->prepare(
        "INSERT INTO properties (
            owner_id,
            room_type_id,
            title,
            description,
            monthly_rent,
            district,
            city,
            address,
            latitude,
            longitude,
            gender_preference,
            availability
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );

    // Add values to the query
    $query->bind_param(
        'iissdsssddss',
        $owner_id,
        $room_type_id,
        $title,
        $description,
        $price,
        $district,
        $city,
        $address,
        $latitude,
        $longitude,
        $gender,
        $availability
    );

    // Save property
    $query->execute();

} catch (mysqli_sql_exception $e) {

    error_log($e->getMessage());

    propertyError('Could not add property. Please try again.');
}

// Redirect after successful submission
goToPage(
    'add-property.php',
    'success',
    'Property added successfully. Waiting for admin approval.'
);