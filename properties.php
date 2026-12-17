
<?php

require_once __DIR__ . '/auth/form.php';
require_once __DIR__ . '/includes/db.php';

// Get approved properties from the database
$sql = "SELECT
            properties.*,
            room_types.type_name,
            (SELECT image_path FROM property_images
             WHERE property_id = properties.property_id
             ORDER BY image_id LIMIT 1) AS cover_photo

        FROM properties

        INNER JOIN room_types
        ON properties.room_type_id = room_types.room_type_id

        INNER JOIN users
        ON properties.owner_id = users.user_id

        WHERE properties.approval_status = 'approved'
        AND properties.is_deleted = 0
        AND users.role = 'owner'
        AND users.is_blocked = 0

        ORDER BY properties.created_at DESC";

$properties = $conn->query($sql);

// Get room types from the database
$roomTypes = $conn->query(
    "SELECT * FROM room_types ORDER BY type_name"
);

// Get filter values
function filterValue($key)
{
    $value = $_GET[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

$search = filterValue('q');
$type = filterValue('type');
$gender = filterValue('gender');
$minPrice = filterValue('min_price');
$maxPrice = filterValue('price');

// Validate price filters
if (
    ($minPrice !== '' &&
        (!is_numeric($minPrice) || $minPrice < 0)) ||
    ($maxPrice !== '' &&
        (!is_numeric($maxPrice) || $maxPrice < 0))
) {
    http_response_code(400);
    exit('Enter a valid price.');
}

if (
    $minPrice !== '' &&
    $maxPrice !== '' &&
    (float)$minPrice > (float)$maxPrice
) {
    http_response_code(400);
    exit('Minimum price cannot exceed maximum price.');
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Browse Properties - StayMate</title>

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <link rel="stylesheet" href="assets/css/properties.css">

    <link rel="stylesheet" href="assets/css/site.css">

</head>

<body>

    <?php require __DIR__ . '/parts/navigation.php'; ?>

    <div class="container">

        <div class="page-header">

            <h1>Browse Properties</h1>

            <p>Browse rooms, boarding places and annexes.</p>

        </div>

        <form class="filters" method="get">

            <!-- Location search -->

            <div class="filter-group">

                <label for="q">
                    Town, district or property name
                </label>

                <input id="q"
                       name="q"
                       value="<?= escape($search) ?>">

            </div>

            <!-- Room type -->

            <div class="filter-group">

                <label for="type">Room type</label>

                <select name="type" id="type">

                    <option value="">Any</option>

                    <?php while ($roomType = $roomTypes->fetch_assoc()): ?>

                        <option
                            value="<?= (int)$roomType['room_type_id'] ?>"
                            <?= $type === (string)$roomType['room_type_id']
                                ? 'selected' : '' ?>>

                            <?= escape($roomType['type_name']) ?>

                        </option>

                    <?php endwhile; ?>

                </select>

            </div>

            <!-- Gender preference -->

            <div class="filter-group">

                <label for="gender">Gender preference</label>

                <select name="gender" id="gender">

                    <option value="">Any</option>

                    <option value="boys"
                        <?= $gender === 'boys' ? 'selected' : '' ?>>
                        Boys Only
                    </option>

                    <option value="girls"
                        <?= $gender === 'girls' ? 'selected' : '' ?>>
                        Girls Only
                    </option>

                    <option value="any"
                        <?= $gender === 'any' ? 'selected' : '' ?>>
                        Mixed
                    </option>

                </select>

            </div>

            <!-- Minimum price -->

            <div class="filter-group">

                <label for="min_price">Minimum price (LKR)</label>

                <input type="number"
                       min="0"
                       step="0.01"
                       id="min_price"
                       name="min_price"
                       value="<?= escape($minPrice) ?>">

            </div>

            <!-- Maximum price -->

            <div class="filter-group">

                <label for="price">Maximum price (LKR)</label>

                <input type="number"
                       min="0"
                       step="0.01"
                       id="price"
                       name="price"
                       value="<?= escape($maxPrice) ?>">

            </div>

            <button class="filter-btn" type="submit">
                Filter
            </button>

        </form>

        <!-- Display properties -->

        <div class="property-grid">

            <?php $count = 0; ?>

            <?php while ($room = $properties->fetch_assoc()): ?>

                <?php

                // Get property information
                $id = $room['property_id'];

                $location = $room['city'] . ', ' . $room['district'];

                // Create search text
                $searchText = $room['title'] . ' '
                            . $location . ' '
                            . $room['university_area'];

                // Filter by location or title
                if ($search !== '' &&
                    stripos($searchText, $search) === false) {
                    continue;
                }

                // Filter by room type
                if ($type !== '' &&
                    $type !== (string)$room['room_type_id']) {
                    continue;
                }

                // Filter by gender
                if ($gender !== '' &&
                    $gender !== $room['gender_preference']) {
                    continue;
                }

                // Filter by minimum price
                if ($minPrice !== '' &&
                    $room['monthly_rent'] < (float)$minPrice) {
                    continue;
                }

                // Filter by maximum price
                if ($maxPrice !== '' &&
                    $room['monthly_rent'] > (float)$maxPrice) {
                    continue;
                }

                $count++;

                ?>

                <article class="property-card">

                    <div class="property-img">

                        <?php if ($room['cover_photo']): ?>
                            <img src="<?= escape($room['cover_photo']) ?>" alt="<?= escape($room['title']) ?>" loading="lazy">
                        <?php else: ?>
                            <i class="fa-solid fa-building"></i>
                        <?php endif; ?>

                        <span class="badge">

                            <?= escape(ucfirst($room['availability'])) ?>

                        </span>

                    </div>

                    <div class="property-body">

                        <h3>

                            <a href="property-details.php?id=<?= (int)$id ?>">

                                <?= escape($room['title']) ?>

                            </a>

                        </h3>

                        <p class="location">

                            <?= escape($location) ?>

                        </p>

                        <p class="price">

                            LKR <?= number_format($room['monthly_rent'], 2) ?>

                            <span>/ month</span>

                        </p>

                        <p>

                            <?= escape($room['type_name']) ?>

                        </p>

                    </div>

                </article>

            <?php endwhile; ?>

            <?php if ($count === 0): ?>

                <p>No properties found.</p>

            <?php endif; ?>

        </div>

    </div>

    <footer>
        &copy; 2026 StayMate
    </footer>

</body>

</html>
