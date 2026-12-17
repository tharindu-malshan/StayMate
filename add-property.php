<?php

require_once __DIR__ . '/auth/form.php';

requireLogin();

// Only owners can access this page
if ($_SESSION['role'] !== 'owner') {
    http_response_code(403);
    exit('Only property owners can open this page.');
}

// Connect to database
require_once __DIR__ . '/includes/db.php';

$property = [];
$editing = isset($_GET['id']);
if ($editing) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $query = $conn->prepare(
        "SELECT p.* FROM properties p JOIN users u ON u.user_id = p.owner_id
         WHERE p.property_id = ? AND p.owner_id = ? AND p.is_deleted = 0
         AND u.role = 'owner' AND u.is_blocked = 0"
    );
    $query->bind_param('ii', $id, $_SESSION['user_id']);
    $query->execute();
    $property = $query->get_result()->fetch_assoc();
    if (!$property) {
        http_response_code(404);
        exit('Property not found.');
    }

    $images = $conn->prepare('SELECT image_id, image_path FROM property_images WHERE property_id = ? ORDER BY image_id');
    $images->bind_param('i', $id);
    $images->execute();
    $savedPhotos = $images->get_result();
}

// Get room types
$roomTypes = $conn->query(
    "SELECT room_type_id, type_name FROM room_types"
);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $editing ? 'Edit' : 'Add' ?> Property - StayMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/add-property.css">
    <link rel="stylesheet" href="assets/css/site.css">
</head>
<body>

    <div class="form-container">
        <div class="form-header">
            <i class="fa-solid fa-building-circle-arrow-right"></i>
            <h2><?= $editing ? 'Edit Property' : 'Add New Property' ?></h2>
            <p><?= $editing ? 'Saving changes hides this listing until an admin approves it again.' : 'Add your property details and submit for approval.' ?></p>
        </div>
<?php require __DIR__ . '/parts/messages.php'; ?>

    <form id="listing-form"
                action="owner/add_property_process.php"
                method="post" enctype="multipart/form-data">

                <input type="hidden"
                        name="csrf_token"
                        value="<?= escape($_SESSION['csrf_token']) ?>">
        
            <?php if ($editing): ?>
                <input type="hidden" name="property_id" value="<?= $id ?>">
            <?php endif; ?>

            <div class="input-group">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" value="<?= escape($property['title'] ?? '') ?>" placeholder="e.g. Sunny Single Room near University" required>
            </div>

            <div class="input-group">
                <label for="description">Description</label>
                <textarea id="description" name="description" placeholder="Describe the room, facilities, rules..." required><?= escape($property['description'] ?? '') ?></textarea>
            </div>

            <div class="row">
                <div class="input-group">
                    <label for="price">Price (LKR / month)</label>
                    <input type="number" id="price" name="price" value="<?= escape($property['monthly_rent'] ?? '') ?>" placeholder="15000" required min="0" step="0.01">
                </div>
                <div class="input-group">
                    <label for="roomtype">Room Type</label>
                        <select id="roomtype" name="roomtype" required>

                            <option value="">Select type</option>

                            <?php while ($room = $roomTypes->fetch_assoc()): ?>

                                <option value="<?= escape($room['room_type_id']) ?>" <?= ($property['room_type_id'] ?? null) == $room['room_type_id'] ? 'selected' : '' ?>>
                                    <?= escape($room['type_name']) ?>
                                </option>

                            <?php endwhile; ?>

                        </select>
                </div>
            </div>

            <div class="row">
                <div class="input-group">
                    <label for="genderPreference">Gender Preference</label>
                    <select id="genderPreference" name="genderPreference" required>
                        <option value="" disabled>Select</option>
                        <option value="boys" <?= ($property['gender_preference'] ?? '') === 'boys' ? 'selected' : '' ?>>Male Only</option>
                        <option value="girls" <?= ($property['gender_preference'] ?? '') === 'girls' ? 'selected' : '' ?>>Female Only</option>
                        <option value="any" <?= ($property['gender_preference'] ?? '') === 'any' ? 'selected' : '' ?>>Mixed</option>
                    </select>
                </div>
                <div class="input-group">
                    <label for="availabilityStatus">Availability Status</label>
                    <select id="availabilityStatus" name="availabilityStatus" required>
                        <option value="available">Available</option>
                        <option value="occupied" <?= ($property['availability'] ?? '') === 'occupied' ? 'selected' : '' ?>>Booked</option>
                    </select>
                </div>
            </div>

            <div class="row">

                <div class="input-group">
                    <label for="city">City</label>
                    <input type="text" id="city" name="city" value="<?= escape($property['city'] ?? '') ?>" placeholder="Nugegoda" required>
                </div>

                <div class="input-group">
                    <label for="district">District</label>
                    <input type="text" id="district" name="district" value="<?= escape($property['district'] ?? '') ?>" placeholder="Colombo" required>
                </div>

                <div class="input-group">
                    <label for="address">Property Address</label>
                    <input type="text"
                            id="address"
                            name="address" value="<?= escape($property['address'] ?? '') ?>"
                            placeholder="Enter the full property address"
                            maxlength="255"
                            required>

                </div>
            </div>

            <div class="row">
                <div class="input-group">
                    <label for="latitude">Latitude (optional)</label>
                    <input type="number" step="any" id="latitude" name="latitude" value="<?= escape($property['latitude'] ?? '') ?>" placeholder="6.8649">
                </div>
                <div class="input-group">
                    <label for="longitude">Longitude (optional)</label>
                    <input type="number" step="any" id="longitude" name="longitude" value="<?= escape($property['longitude'] ?? '') ?>" placeholder="79.8997">
                </div>
            </div>

            <div class="input-group">
                <?php if ($editing && $savedPhotos->num_rows): ?>
                    <p>Current photos</p>
                    <div class="saved-photos">
                        <?php while ($photo = $savedPhotos->fetch_assoc()): ?>
                            <label>
                                <img src="<?= escape($photo['image_path']) ?>" alt="Property photo">
                                <input type="checkbox" name="remove_photos[]" value="<?= (int) $photo['image_id'] ?>"> Remove
                            </label>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
                <label for="photos">Property photos (optional)</label>
                <input type="file" id="photos" name="photos[]" multiple
                       accept="image/jpeg,image/png,image/webp">
                <small>Up to 5 photos total. Choose JPG, PNG or WebP images, 2 MB each. The first image is the cover.</small>
                <div id="photo-preview"></div>
            </div>

                <button type="submit" class="submit-btn">

                    <i class="fa-solid <?= $editing ? 'fa-check' : 'fa-plus' ?>"></i>
                    <?= $editing ? 'Save Changes' : 'Add Property' ?>

                </button>
        </form>

        <a href="<?= $editing ? 'my-properties.php' : 'dashboard.php' ?>" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to <?= $editing ? 'My Properties' : 'Dashboard' ?>
        </a>
    </div>

    <script>
        const photos = document.getElementById('photos');
        const preview = document.getElementById('photo-preview');

        document.querySelectorAll('.saved-photos input').forEach(box => {
            box.onchange = () => photos.dispatchEvent(new Event('change'));
        });

        photos.addEventListener('change', function () {
            for (const image of preview.querySelectorAll('img')) {
                URL.revokeObjectURL(image.src);
            }
            preview.replaceChildren();

            const files = Array.from(photos.files);
            let error = '';
            if (files.length + document.querySelectorAll('.saved-photos input:not(:checked)').length > 5) {
                error = 'Choose up to 5 photos.';
            } else if (files.some(file => file.size > 2 * 1024 * 1024)) {
                error = 'Each photo must be at most 2 MB.';
            }
            photos.setCustomValidity(error);
            if (error) {
                photos.reportValidity();
                return;
            }

            for (const [index, file] of files.entries()) {
                const thumbnail = document.createElement('div');
                thumbnail.className = 'photo-thumbnail';
                const image = new Image();
                image.src = URL.createObjectURL(file);
                image.alt = file.name;

                const remove = document.createElement('button');
                remove.type = 'button';
                remove.textContent = '×';
                remove.setAttribute('aria-label', 'Remove ' + file.name);
                remove.onclick = function () {
                    const remaining = new DataTransfer();
                    files.forEach((photo, i) => {
                        if (i !== index) remaining.items.add(photo);
                    });
                    photos.files = remaining.files;
                    photos.dispatchEvent(new Event('change'));
                    const buttons = preview.querySelectorAll('button');
                    (buttons[index] || buttons[index - 1] || photos).focus();
                };

                thumbnail.append(image, remove);
                preview.appendChild(thumbnail);
            }
        });

    </script>
</body>
</html>
