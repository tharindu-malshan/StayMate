<?php

require_once __DIR__ . '/auth/form.php';

requireLogin();

// Only owners can access this page
if ($_SESSION['role'] !== 'owner') {
    http_response_code(403);
    exit('Access denied.');
}

// Connect to database
require_once __DIR__ . '/includes/db.php';

// Get logged-in owner ID
$owner_id = $_SESSION['user_id'];

// Get properties belonging to this owner
$query = $conn->prepare(
    "SELECT
        properties.property_id,
        properties.title,
        properties.monthly_rent,
        properties.city,
        properties.availability,
        properties.approval_status,
        room_types.type_name

     FROM properties

     INNER JOIN room_types
     ON properties.room_type_id = room_types.room_type_id

     INNER JOIN users
     ON properties.owner_id = users.user_id

     WHERE properties.owner_id = ?
     AND properties.is_deleted = 0
     AND users.role = 'owner'
     AND users.is_blocked = 0

     ORDER BY properties.created_at DESC"
);

$query->bind_param('i', $owner_id);

$query->execute();

$properties = $query->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Properties - StayMate</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="assets/css/site.css">

</head>

<body>

    <?php require __DIR__ . '/parts/navigation.php'; ?>

    <main class="container">

        <h1>My Properties</h1>

        <?php require __DIR__ . '/parts/messages.php'; ?>

        <p>View your property listings.</p>

        <a href="add-property.php">
            + Add New Property
        </a>

        <hr>

        <?php if ($properties->num_rows === 0): ?>

            <p>You have not added any properties yet.</p>

        <?php else: ?>

            <div class="action-grid">

                <?php while ($property = $properties->fetch_assoc()): ?>

                    <article class="action-card">

                        <h3>
                            <?= escape($property['title']) ?>
                        </h3>

                        <p>
                            Room Type:
                            <?= escape($property['type_name']) ?>
                        </p>

                        <p>
                            City:
                            <?= escape($property['city']) ?>
                        </p>

                        <p>
                            Monthly Rent: LKR
                            <?= number_format($property['monthly_rent'], 2) ?>
                        </p>

                        <p>
                            Availability:
                            <?= escape($property['availability']) ?>
                        </p>

                        <p>
                            Approval:
                            <?= escape($property['approval_status']) ?>
                        </p>

                        <a class="edit-property" href="add-property.php?id=<?= (int) $property['property_id'] ?>">Edit Property</a>
                        <form method="post" action="owner/delete_property.php"
                              onsubmit="return confirm('Delete this property from your listings?')">
                            <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="property_id" value="<?= (int) $property['property_id'] ?>">
                            <button type="submit" class="delete-property">Delete Property</button>
                        </form>
                    </article>

                <?php endwhile; ?>

            </div>

        <?php endif; ?>

        <br>

        <a href="dashboard.php">
            Back to Dashboard
        </a>

    </main>

</body>
</html>
