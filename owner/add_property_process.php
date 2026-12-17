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

$propertyId = null;
if (isset($_POST['property_id'])) {
    $propertyId = filter_var(formValue('property_id'), FILTER_VALIDATE_INT);
    if (!$propertyId || $propertyId < 1) {
        goToPage('my-properties.php', 'error', 'Invalid property.');
    }
}
$editing = $propertyId !== null;
$remove = $_POST['remove_photos'] ?? [];

// Show an error message
function propertyError($message)
{
    global $editing, $propertyId;
    $page = $editing ? 'add-property.php?id=' . $propertyId : 'add-property.php';
    goToPage($page, 'error', $message);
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

// Check all photos before saving the property.
$photos = $_FILES['photos'] ?? [];
$errors = $photos['error'] ?? [];
if (!is_array($errors) || count($errors) > 5) {
    propertyError('Choose up to 5 photos.');
}

$types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$uploads = [];
foreach ($errors as $i => $error) {
    if ($error === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    $tmp = $photos['tmp_name'][$i] ?? '';
    if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp) || filesize($tmp) > 2 * 1024 * 1024) {
        propertyError('Upload failed. Each photo must be at most 2 MB.');
    }
    $type = mime_content_type($tmp);
    if (!isset($types[$type]) || !@getimagesize($tmp)) {
        propertyError('Please choose valid JPG, PNG or WebP photos.');
    }
    $uploads[$tmp] = $types[$type];
}

// Connect to database
require_once __DIR__ . '/../includes/db.php';

$savedFiles = [];
$inTransaction = false;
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

    $conn->begin_transaction();
    $inTransaction = true;

    if ($editing) {
        // Lock the owner's listing while updating its details and photos.
        $check = $conn->prepare(
            'SELECT property_id FROM properties
             WHERE property_id = ? AND owner_id = ? AND is_deleted = 0 FOR UPDATE'
        );
        $check->bind_param('ii', $propertyId, $owner_id);
        $check->execute();
        if (!$check->get_result()->fetch_assoc()) {
            $conn->rollback();
            goToPage('my-properties.php', 'error', 'Property unavailable.');
        }

        $query = $conn->prepare(
            "UPDATE properties SET room_type_id = ?, title = ?, description = ?,
             monthly_rent = ?, district = ?, city = ?, address = ?, latitude = ?,
             longitude = ?, gender_preference = ?, availability = ?, approval_status = 'pending'
             WHERE property_id = ? AND owner_id = ? AND is_deleted = 0"
        );
        $query->bind_param('issdsssddssii', $room_type_id, $title, $description,
            $price, $district, $city, $address, $latitude, $longitude, $gender,
            $availability, $propertyId, $owner_id);
        $query->execute();

        if (is_array($remove)) {
            $delete = $conn->prepare('DELETE FROM property_images WHERE image_id = ? AND property_id = ?');
            foreach ($remove as $imageId) {
                if (filter_var($imageId, FILTER_VALIDATE_INT)) {
                    $delete->bind_param('ii', $imageId, $propertyId);
                    $delete->execute();
                }
            }
        }

        $count = $conn->prepare('SELECT COUNT(*) FROM property_images WHERE property_id = ?');
        $count->bind_param('i', $propertyId);
        $count->execute();
        if ($count->get_result()->fetch_row()[0] + count($uploads) > 5) {
            $conn->rollback();
            propertyError('Keep up to 5 photos in total.');
        }
    } else {
        $query = $conn->prepare(
            'INSERT INTO properties (owner_id, room_type_id, title, description, monthly_rent,
             district, city, address, latitude, longitude, gender_preference, availability)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $query->bind_param('iissdsssddss', $owner_id, $room_type_id, $title, $description,
            $price, $district, $city, $address, $latitude, $longitude, $gender, $availability);
        $query->execute();
        $propertyId = $conn->insert_id;
    }

    if ($uploads) {
        $folder = __DIR__ . '/../uploads/properties/';
        if (!is_dir($folder) && !mkdir($folder, 0755, true) && !is_dir($folder)) {
            throw new RuntimeException('Cannot create photo folder.');
        }

        $image = $conn->prepare(
            'INSERT INTO property_images (property_id, image_path) VALUES (?, ?)'
        );
        foreach ($uploads as $tmp => $extension) {
            $name = bin2hex(random_bytes(16)) . '.' . $extension;
            if (!move_uploaded_file($tmp, $folder . $name)) {
                throw new RuntimeException('Cannot save photo.');
            }
            $savedFiles[] = $folder . $name;
            $path = 'uploads/properties/' . $name;
            $image->bind_param('is', $propertyId, $path);
            $image->execute();
        }
    }
    $conn->commit();

} catch (Throwable $e) {
    foreach ($savedFiles as $file) {
        unlink($file);
    }
    if ($inTransaction) {
        $conn->rollback();
    }

    error_log($e->getMessage());

    propertyError('Could not save property. Please try again.');
}

if ($editing) {
    goToPage('my-properties.php', 'success', 'Property updated. Waiting for admin approval.');
}

goToPage(
    'add-property.php',
    'success',
    'Property added successfully. Waiting for admin approval.'
);
