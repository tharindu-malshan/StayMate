<?php

require_once __DIR__ . '/auth/form.php';
require_once __DIR__ . '/includes/db.php';

// Get property ID from the URL
$id = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

// Validate property ID
if (!$id || $id < 1) {

    http_response_code(404);
    exit('Property not found.');
}

// Get property details
$sql = "SELECT
            properties.*,
            room_types.type_name

        FROM properties

        INNER JOIN room_types
        ON properties.room_type_id = room_types.room_type_id

        INNER JOIN users
        ON properties.owner_id = users.user_id

        WHERE properties.property_id = ?
        AND properties.approval_status = 'approved'
        AND properties.is_deleted = 0
        AND users.role = 'owner'
        AND users.is_blocked = 0";

// Prepare query
$query = $conn->prepare($sql);

// Add property ID
$query->bind_param('i', $id);

// Execute query
$query->execute();

// Get the property
$room = $query->get_result()->fetch_assoc();

// Check whether the property exists
if (!$room) {

    http_response_code(404);
    exit('Property not found.');
}

$images = $conn->prepare(
    'SELECT image_path FROM property_images WHERE property_id = ? ORDER BY image_id'
);
$images->bind_param('i', $id);
$images->execute();
$photos = $images->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Details - StayMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/property-details.css">
    <link rel="stylesheet" href="assets/css/site.css">
</head>
<body>

    <?php require __DIR__ . '/parts/navigation.php'; ?>

    <div class="container">
        <a href="properties.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to properties</a>

        <div class="detail-card">
            <div class="detail-img">
                <?php if ($photos->num_rows): ?>
                    <?php while ($photo = $photos->fetch_assoc()): ?>
                        <a href="<?= escape($photo['image_path']) ?>" target="_blank" rel="noopener">
                            <img src="<?= escape($photo['image_path']) ?>" alt="<?= escape($room['title']) ?>">
                        </a>
                    <?php endwhile; ?>
                <?php else: ?>
                    <i class="fa-solid fa-building"></i>
                <?php endif; ?>
            </div>
            <div class="detail-body">
                <div class="detail-header">
                    <h1 id="propTitle"><?= escape($room['title']) ?></h1>
                    <div class="price-tag" id="propPrice">LKR <?= number_format($room['monthly_rent']) ?> <span>/month</span></div>
                </div>

                <div class="info-grid">
                    <div class="info-item">
                        <strong>Location</strong>
                        <i class="fa-solid fa-location-dot"></i> <span id="propLocation"><?= escape($room['city'] . ', ' . $room['district']) ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Room Type</strong>
                        <i class="fa-solid fa-bed"></i> <span id="propRoom"><?= escape($room['type_name']) ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Gender Preference</strong>
                        <i class="fa-solid fa-venus-mars"></i> <span id="propGender"><?= escape($room['gender_preference']) ?></span>
                    </div>
                    <div class="info-item">
                        <strong>Availability</strong>
                        <i class="fa-solid fa-circle-check"></i> <span id="propStatus"><?= escape($room['availability']) ?></span>
                    </div>
                </div>

                <h3 style="margin-bottom:10px;">Description</h3>
                <p class="description" id="propDesc"><?= escape($room['description']) ?></p>

            </div>
        </div>

        <!-- Reviews -->
        <div class="reviews">
            <h2><i class="fa-solid fa-star"></i> Sample reviews</h2>
            <div id="reviewsList">
                <div class="review-item">
                    <div class="review-header">
                        <strong>Student User</strong>
                        <span class="stars">4 out of 5</span>
                    </div>
                    <p class="review-comment">Clean room and friendly owner. Good location for university students.</p>
                </div>
                <div class="review-item">
                    <div class="review-header">
                        <strong>Guest</strong>
                        <span class="stars">4 out of 5</span>
                    </div>
                    <p class="review-comment">Very secure and well maintained. Highly recommended.</p>
                </div>
            </div>

        </div>
    </div>

    <footer>
        &copy; 2026 StayMate
    </footer>

</body>
</html>
