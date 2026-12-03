<?php

require_once __DIR__ . '/includes/admin-access.php';


$sql = "SELECT
            properties.*,
            users.full_name AS owner_name,
            room_types.type_name

        FROM properties

        INNER JOIN users
        ON properties.owner_id = users.user_id

        INNER JOIN room_types
        ON properties.room_type_id = room_types.room_type_id

        WHERE properties.approval_status = 'pending'
        AND properties.is_deleted = 0
        AND users.role = 'owner'
        AND users.is_blocked = 0

        ORDER BY properties.created_at DESC";

$properties = $conn->query($sql);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Property Approval - StayMate</title>

    <link rel="stylesheet" href="assets/css/dashboard.css">

    <link rel="stylesheet" href="assets/css/site.css">

    <style>

        .approval-card p {
            margin: 8px 0;
            overflow-wrap: anywhere;
        }

        .approval-buttons {
            display: flex;
            gap: 10px;
            margin-top: 15px;
        }

        .approval-buttons button {
            padding: 10px 18px;
            border: none;
            border-radius: 6px;
            color: white;
            cursor: pointer;
        }

        .approve-btn {
            background: #218838;
        }

        .reject-btn {
            background: #dc3545;
        }

    </style>

</head>

<body>

    <?php require __DIR__ . '/parts/navigation.php'; ?>

    <main class="container">

        <div class="welcome">

            <div>
                <h1>Property Approval</h1>

                <p>Review properties submitted by owners.</p>
            </div>

            <span class="role-badge">Admin</span>

        </div>

        <?php require __DIR__ . '/parts/messages.php'; ?>

        <p>
            Pending properties:
            <?= $properties->num_rows ?>
        </p>

        <br>

        <?php if ($properties->num_rows === 0): ?>

            <p>No pending properties.</p>

        <?php endif; ?>

        <div class="action-grid">

            <?php while ($property = $properties->fetch_assoc()): ?>

                <article class="action-card approval-card">

                    <h3>
                        <?= escape($property['title']) ?>
                    </h3>

                    <p>
                        Owner:
                        <?= escape($property['owner_name']) ?>
                    </p>

                    <p>
                        Description:
                        <?= escape($property['description']) ?>
                    </p>

                    <p>
                        Room Type:
                        <?= escape($property['type_name']) ?>
                    </p>

                    <p>
                        Monthly Rent: LKR
                        <?= number_format($property['monthly_rent'], 2) ?>
                    </p>

                    <p>
                        Location:
                        <?= escape($property['city']) ?>,
                        <?= escape($property['district']) ?>
                    </p>

                    <p>
                        Address:
                        <?= escape($property['address']) ?>
                    </p>

                    <p>
                        Gender:
                        <?= escape($property['gender_preference']) ?>
                    </p>

                    <p>
                        Availability:
                        <?= escape($property['availability']) ?>
                    </p>

                    <p>
                        Status:
                        <?= escape($property['approval_status']) ?>
                    </p>

                    <form action="admin/property_status.php"
                          method="post"
                          class="approval-buttons">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= escape($_SESSION['csrf_token']) ?>">

                        <input type="hidden"
                               name="property_id"
                               value="<?= (int)$property['property_id'] ?>">

                        <button type="submit"
                                name="status"
                                value="approved"
                                class="approve-btn">

                            Approve

                        </button>

                        <button type="submit"
                                name="status"
                                value="rejected"
                                class="reject-btn">

                            Reject

                        </button>

                    </form>

                </article>

            <?php endwhile; ?>

        </div>

        <br>

        <a href="dashboard.php">Back to Dashboard</a>

    </main>

</body>

</html>