<?php
require_once __DIR__ . '/auth/form.php';
requireLogin();
require_once __DIR__ . '/includes/db.php';

$userId = $_SESSION['user_id'];
$editing = isset($_GET['edit']);
$query = $conn->prepare(
    'SELECT full_name, email, phone, password_hash FROM users WHERE user_id = ? AND is_blocked = 0'
);
$query->bind_param('i', $userId);
$query->execute();
$user = $query->get_result()->fetch_assoc();
if (!$user) {
    http_response_code(403);
    exit('Account unavailable.');
}

$name = $user['full_name'];
$email = $user['email'];
$phone = $user['phone'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkForm();
    $editing = true;
    $name = trim(formValue('full_name'));
    $email = strtolower(trim(formValue('email')));
    $phone = trim(formValue('phone'));

    if ($name === '' || mb_strlen($name) > 100) {
        $_SESSION['error'] = 'Enter a name of up to 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
        $_SESSION['error'] = 'Enter a valid email address.';
    } elseif ($phone === '' || mb_strlen($phone) > 20) {
        $_SESSION['error'] = 'Enter a phone number of up to 20 characters.';
    } elseif ($email !== $user['email'] &&
              !password_verify(formValue('password'), $user['password_hash'] ?? '')) {
        $_SESSION['error'] = 'Enter your current password to change your email.';
    } else {
        try {
            $update = $conn->prepare(
                'UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ? AND is_blocked = 0'
            );
            $update->bind_param('sssi', $name, $email, $phone, $userId);
            $update->execute();

            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['phone'] = $phone;
            $_SESSION['success'] = 'Profile updated successfully.';
            header('Location: profile.php', true, 303);
            exit;
        } catch (mysqli_sql_exception $e) {
            $_SESSION['error'] = $e->getCode() === 1062
                ? 'This email is already registered.'
                : 'Could not update your profile. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - StayMate</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="stylesheet" href="assets/css/profile.css">
    <link rel="stylesheet" href="assets/css/site.css">
</head>
<body>

    <?php require __DIR__ . '/parts/navigation.php'; ?>

    <div class="container">
        <div class="profile-card">
            <div class="profile-header">
                <div class="avatar"><i class="fa-solid fa-user"></i></div>
                <h2><?= $editing ? 'Edit Profile' : escape($name) ?></h2>
                <p>Account type: <?= escape(ucfirst($_SESSION['role'])) ?></p>
            </div>
            <?php require __DIR__ . '/parts/messages.php'; ?>
            <?php if ($editing): ?>
                <form method="post" action="profile.php?edit=1" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                    <label>Full Name
                        <input name="full_name" autocomplete="name" maxlength="100" value="<?= escape($name) ?>" required>
                    </label>
                    <label>Email
                        <input type="email" name="email" autocomplete="email" maxlength="150" value="<?= escape($email) ?>" required>
                    </label>
                    <label>Phone
                        <input type="tel" name="phone" autocomplete="tel" maxlength="20" value="<?= escape($phone) ?>" required>
                    </label>
                    <label>Current password (only to change email)
                        <input type="password" name="password" autocomplete="current-password">
                    </label>
                    <button class="profile-button" type="submit">Save Changes</button>
                    <a class="back-link" href="profile.php">Cancel</a>
                </form>
            <?php else: ?>
                <p><strong>Email</strong><br><?= escape($email) ?></p>
                <p><strong>Phone</strong><br><?= escape($phone) ?></p>
                <a class="profile-button" href="profile.php?edit=1">Edit Profile</a>
                <a class="back-link" href="change-password.php">Change Password</a>
            <?php endif; ?>
        </div>
        <a href="dashboard.php" class="back-link">
            <i class="fa-solid fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

</body>
</html>
