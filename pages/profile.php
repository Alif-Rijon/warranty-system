<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$pdo = null;
require_once __DIR__ . '/../includes/db.php';

// Some database configuration files expose the connection as $conn.
if (!isset($pdo) && isset($conn)) {
    $pdo = $conn;
}

if (!($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Database connection is unavailable.');
}

$userId = (int) $_SESSION['user_id'];

function profileEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}

$error = '';
$success = isset($_GET['updated'])
    ? 'Your profile has been updated successfully.'
    : '';

// Only active accounts can use this page.
$stmt = $pdo->prepare("
    SELECT user_id, full_name, email, role,
           phone, address, profile_photo
    FROM users
    WHERE user_id = ?
      AND account_status = 'active'
    LIMIT 1
");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(404);
    exit('Account not found.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['profile_csrf'],
        (string) ($_POST['csrf_token'] ?? '')
    )) {
        http_response_code(403);
        exit('Invalid form token.');
    }

    $fullName = trim((string) ($_POST['full_name'] ?? ''));
    $phone = trim((string) ($_POST['phone'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));

    if (
        $fullName === '' ||
        $phone === '' ||
        $address === ''
    ) {
        $error = 'All required fields must be completed.';
    } elseif (
        // Limits match users.full_name VARCHAR(100) and users.address VARCHAR(255).
        mb_strlen($fullName) > 100 ||
        mb_strlen($address) > 255
    ) {
        $error = 'A profile field exceeds the allowed length.';
    } elseif (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
        $error = 'Enter a valid 11-digit Bangladesh mobile number.';
    } else {

        $photoName = $user['profile_photo'];

        $upload = $_FILES['profile_photo'] ?? null;
        $hasUpload = $upload &&
            $upload['error'] !== UPLOAD_ERR_NO_FILE;

        if ($hasUpload) {
            if ($upload['error'] !== UPLOAD_ERR_OK) {
                $error = 'Image upload failed.';
            } elseif ($upload['size'] > 2 * 1024 * 1024) {
                $error = 'Image must be 2 MB or smaller.';
            } elseif (!is_uploaded_file($upload['tmp_name'])) {
                $error = 'Invalid uploaded file.';
            } else {

                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($upload['tmp_name']);

                $allowedTypes = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/webp' => 'webp'
                ];

                if (!isset($allowedTypes[$mime])) {
                    $error = 'Only JPG, PNG and WebP images are allowed.';
                } else {
                    $imageInfo = @getimagesize($upload['tmp_name']);

                    if ($imageInfo === false) {
                        $error = 'The uploaded image is invalid.';
                    } else {
                        $extension = $allowedTypes[$mime];
                        $photoName = bin2hex(random_bytes(16)) . '.' . $extension;

                        $uploadDir = dirname(__DIR__) . '/uploads/';

                        if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                            $error = 'Profile image directory is unavailable.';
                        } elseif (!move_uploaded_file(
                            $upload['tmp_name'],
                            $uploadDir . $photoName
                        )) {
                            $error = 'Could not save the profile image.';
                        }
                    }
                }
            }
        }

        if ($error === '') {
            try {
                $stmt = $pdo->prepare("
                    UPDATE users
                    SET full_name = ?,
                        phone = ?,
                        address = ?,
                        profile_photo = ?
                    WHERE user_id = ?
                ");

                $stmt->execute([
                    $fullName,
                    $phone,
                    $address,
                    $photoName,
                    $userId
                ]);

                $_SESSION['full_name'] = $fullName;
                $_SESSION['name'] = $fullName;

                // Delete the photo that was just replaced.
                $oldPhoto = (string) $user['profile_photo'];

                if (
                    $oldPhoto !== $photoName &&
                    preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $oldPhoto) &&
                    is_file(dirname(__DIR__) . '/uploads/' . $oldPhoto)
                ) {
                    unlink(dirname(__DIR__) . '/uploads/' . $oldPhoto);
                }

                header("Location: profile.php?updated=1");
                exit;

            } catch (PDOException $e) {
                // Do not keep a new photo that the database never recorded.
                if ($photoName !== $user['profile_photo']) {
                    @unlink(dirname(__DIR__) . '/uploads/' . $photoName);
                }

                error_log($e->getMessage());
                $error = 'Unable to update your profile.';
            }
        }
    }
}

$photoUrl = '../images/profile-default.png';

if (
    !empty($user['profile_photo']) &&
    preg_match(
        '/^[a-f0-9]{32}\.(jpg|png|webp)$/',
        $user['profile_photo']
    ) &&
    is_file(dirname(__DIR__) . '/uploads/' . $user['profile_photo'])
) {
    $photoUrl = '../uploads/' . rawurlencode($user['profile_photo']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - WarrantyDesk</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/status.css">
    <link rel="stylesheet" href="../css/technician.css">
</head>

<body class="technician-page">

<header class="header">
    <div class="brand">WarrantyDesk</div>
    <div class="user">
        <?= profileEscape($user['full_name']) ?>
    </div>
</header>

<div class="wrapper">

<nav class="sidebar" aria-label="Account navigation">
    <div class="menu-title">Account</div>

    <?php if ($user['role'] === 'technician'): ?>
        <a href="technician_dashboard.php">Dashboard</a>
        <a href="technician_jobs.php">Assigned Jobs</a>
    <?php else: ?>
        <a href="<?= profileEscape($user['role']) ?>_dashboard.php">Dashboard</a>
    <?php endif; ?>

    <a href="profile.php" class="active">Profile</a>
    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>
</nav>

<main class="main">

    <div class="page-title">
        <h1>My Profile</h1>

        <a class="btn" href="change_password.php">
            Change Password
        </a>
    </div>

    <section class="box technician-form-limit">

        <?php if ($error !== ''): ?>
            <p class="technician-error" role="alert">
                <?= profileEscape($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <p class="technician-success" role="status">
                <?= profileEscape($success) ?>
            </p>
        <?php endif; ?>

        <div class="technician-row">
            <img
                src="<?= profileEscape($photoUrl) ?>"
                class="technician-profile-picture"
                alt="Profile picture"
                width="120"
                height="120"
            >
        </div>

        <form
            method="POST"
            action="profile.php"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="csrf_token"
                value="<?= profileEscape($_SESSION['profile_csrf']) ?>"
            >

            <div class="form-row">
                <label for="profile_photo">Profile Picture</label>

                <input
                    type="file"
                    id="profile_photo"
                    name="profile_photo"
                    accept="image/jpeg,image/png,image/webp"
                >

                <p class="form-note">
                    Maximum size: 2 MB. JPG, PNG or WebP.
                </p>
            </div>

            <div class="form-row">
                <label for="full_name">Full Name</label>

                <input
                    type="text"
                    id="full_name"
                    name="full_name"
                    maxlength="100"
                    value="<?= profileEscape($user['full_name']) ?>"
                    required
                >
            </div>

            <div class="form-row">
                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    value="<?= profileEscape($user['email']) ?>"
                    readonly
                >
            </div>

            <div class="form-row">
                <label for="role">User Role</label>

                <input
                    type="text"
                    id="role"
                    value="<?= profileEscape(ucfirst($user['role'])) ?>"
                    readonly
                >
            </div>

            <div class="form-row">
                <label for="phone">Phone Number</label>

                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    maxlength="11"
                    value="<?= profileEscape($user['phone']) ?>"
                    required
                >
            </div>

            <div class="form-row">
                <label for="address">Address</label>

                <textarea
                    id="address"
                    name="address"
                    maxlength="255"
                    required
                ><?= profileEscape($user['address']) ?></textarea>
            </div>

            <button class="btn" type="submit">
                Save Changes
            </button>

        </form>
    </section>

</main>
</div>

<footer class="footer">
    &copy; 2026 WarrantyDesk
</footer>

</body>
</html>