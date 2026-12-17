<?php
require_once __DIR__ . '/auth/form.php';
requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkForm();
    require_once __DIR__ . '/includes/db.php';

    $userId = $_SESSION['user_id'];
    $current = formValue('current_password');
    $new = formValue('new_password');
    $confirm = formValue('confirm_password');

    try {
        $query = $conn->prepare('SELECT password_hash FROM users WHERE user_id = ? AND is_blocked = 0');
        $query->bind_param('i', $userId);
        $query->execute();
        $oldHash = $query->get_result()->fetch_assoc()['password_hash'] ?? '';

        if (!$oldHash || !password_verify($current, $oldHash)) {
            $_SESSION['error'] = 'Current password is incorrect.';
        } elseif (mb_strlen($new, 'UTF-8') < 8 || strlen($new) > 72 || strpos($new, "\0") !== false) {
            $_SESSION['error'] = 'Use at least 8 characters and at most 72 bytes.';
        } elseif ($new !== $confirm) {
            $_SESSION['error'] = 'The new passwords do not match.';
        } elseif (password_verify($new, $oldHash)) {
            $_SESSION['error'] = 'Choose a different password from your current one.';
        } else {
            $hash = password_hash($new, PASSWORD_DEFAULT);
            $update = $conn->prepare(
                'UPDATE users SET password_hash = ?
                 WHERE user_id = ? AND is_blocked = 0 AND password_hash = ?'
            );
            $update->bind_param('sis', $hash, $userId, $oldHash);
            $update->execute();

            if ($update->affected_rows === 1) {
                session_regenerate_id(true);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['success'] = 'Password changed successfully.';
                header('Location: profile.php', true, 303);
                exit;
            }
            $_SESSION['error'] = 'Could not change your password. Please try again.';
        }
    } catch (mysqli_sql_exception $e) {
        $_SESSION['error'] = 'Could not change your password. Please try again.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Change Password - StayMate</title>
    <link rel="stylesheet" href="assets/css/profile.css">
    <link rel="stylesheet" href="assets/css/site.css">
</head>
<body>
    <?php require __DIR__ . '/parts/navigation.php'; ?>
    <main class="container">
        <div class="profile-card">
            <div class="profile-header"><h2>Change Password</h2></div>
            <?php require __DIR__ . '/parts/messages.php'; ?>
            <form method="post" class="profile-form">
                <input type="hidden" name="csrf_token" value="<?= escape($_SESSION['csrf_token']) ?>">
                <label>Current password
                    <input type="password" name="current_password" autocomplete="current-password" required>
                </label>
                <label>New password
                    <input type="password" name="new_password" autocomplete="new-password" minlength="8" required>
                </label>
                <small>Use at least 8 characters and at most 72 bytes.</small>
                <label>Confirm new password
                    <input type="password" name="confirm_password" autocomplete="new-password" required>
                </label>
                <?php require __DIR__ . '/parts/password-toggle.php'; ?>
                <button type="submit" class="profile-button">Change Password</button>
                <a class="back-link" href="profile.php">Cancel</a>
            </form>
        </div>
    </main>
</body>
</html>
