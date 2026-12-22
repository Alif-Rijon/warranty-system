<?php
session_start();

// 1. Check login session
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. Database connection (includes/db.php creates $pdo)
$pdo = null;
require_once dirname(__DIR__) . '/includes/db.php';

if (!$pdo instanceof PDO) {
    http_response_code(500);
    exit('Database connection is unavailable.');
}

$userId = (int) $_SESSION['user_id'];

// Check the account in the database, not only in the session.
$stmt = $pdo->prepare("
    SELECT role
    FROM users
    WHERE user_id = ?
      AND account_status = 'active'
    LIMIT 1
");
$stmt->execute([$userId]);
$role = $stmt->fetchColumn();

if ($role === false) {
    header("Location: login.php");
    exit;
}

// Prevent HTML injection
function escape($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// Read a form field as text (an array or missing field becomes '')
function postText($name) {
    return is_string($_POST[$name] ?? null) ? $_POST[$name] : '';
}

// 3. Generate CSRF token
if (empty($_SESSION['password_csrf'])) {
    $_SESSION['password_csrf'] = bin2hex(random_bytes(32));
}

// Form messages
$errors = [
    'current' => '',
    'new' => '',
    'confirm' => ''
];

$generalError = '';
$success = '';

// 4. Process password change
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['password_csrf'],
        postText('csrf_token')
    )) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page.');
    }

    $currentPassword = postText('currentPassword');
    $newPassword = postText('newPassword');
    $confirmPassword = postText('confirmPassword');

    // 5. Server-side validation

    if ($currentPassword === '') {
        $errors['current'] = 'Current password is required.';
    }

    if ($newPassword === '') {
        $errors['new'] = 'New password is required.';
    } elseif (mb_strlen($newPassword) < 8) {
        $errors['new'] =
            'Password must contain at least 8 characters.';
    } elseif (strlen($newPassword) > 72) {
        // bcrypt only uses the first 72 bytes
        $errors['new'] =
            'Password is too long (maximum 72 bytes; '
            . 'non-English characters use more than one).';
    }

    if ($confirmPassword === '') {
        $errors['confirm'] =
            'Please confirm your new password.';
    } elseif ($newPassword !== $confirmPassword) {
        $errors['confirm'] =
            'New password and confirmation do not match.';
    }

    // 6. Check database if input validation passes
    if (!array_filter($errors)) {
        try {

            // Read existing password hash
            $stmt = $pdo->prepare("
                SELECT password_hash
                FROM users
                WHERE user_id = ?
                LIMIT 1
            ");

            $stmt->execute([$userId]);

            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $generalError = 'Account not found.';
            } elseif (
                !password_verify(
                    $currentPassword,
                    $user['password_hash']
                )
            ) {
                $errors['current'] =
                    'Current password is incorrect.';

            } elseif (
                password_verify(
                    $newPassword,
                    $user['password_hash']
                )
            ) {
                $errors['new'] =
                    'New password must differ from the current password.';

            } else {

                // 7. Securely hash the new password
                $newHash = password_hash(
                    $newPassword,
                    PASSWORD_DEFAULT
                );

                // 8. Update password in MySQL
                // The old-hash condition prevents overwriting
                // another password update made at the same time.
                $update = $pdo->prepare("
                    UPDATE users
                    SET password_hash = ?
                    WHERE user_id = ?
                    AND password_hash = ?
                ");

                $update->execute([
                    $newHash,
                    $userId,
                    $user['password_hash']
                ]);

                if ($update->rowCount() === 1) {

                    // 9. Regenerate session ID
                    session_regenerate_id(true);

                    // Rotate CSRF token after success
                    $_SESSION['password_csrf'] =
                        bin2hex(random_bytes(32));

                    $success =
                        'Your password has been changed successfully.';

                } else {
                    $generalError =
                        'Password could not be updated. Please try again.';
                }
            }

        } catch (PDOException $e) {
            // Do not expose database errors to users
            error_log($e->getMessage());

            $generalError =
                'A database error occurred. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

  <title>Change Password | WarrantyDesk</title>

  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/layout.css">
  <link rel="stylesheet" href="../css/status.css">
  <link rel="stylesheet" href="../css/index.css">
  <link rel="stylesheet" href="../css/login.css">
  <link rel="stylesheet" href="../css/technician.css">
</head>

<body class="technician-page">

  <header class="header">

    <div class="brand">
      WarrantyDesk
    </div>

    <div class="user">
      <?= escape($_SESSION['full_name'] ?? 'My Account') ?>
    </div>

  </header>

  <div class="wrapper">

    <nav class="sidebar"
         aria-label="Account navigation">

      <div class="menu-title">
        <?= $role === 'technician' ? 'Technician' : 'Account' ?>
      </div>

      <?php if ($role === 'technician'): ?>
        <a href="technician_dashboard.php">
          Dashboard
        </a>

        <a href="technician_jobs.php">
          Assigned Jobs
        </a>
      <?php else: ?>
        <a href="<?= escape($role) ?>_dashboard.php">
          Dashboard
        </a>
      <?php endif; ?>

      <a href="profile.php">
        Profile
      </a>

      <a href="change_password.php"
         class="active"
         aria-current="page">
        Change Password
      </a>

      <a href="logout.php">
        Logout
      </a>

    </nav>

    <main class="main">

      <div class="page-title">
        <h1>Change Password</h1>
      </div>

      <section
        class="box technician-form-limit"
        aria-label="Change password form">

        <?php if ($generalError !== ''): ?>

          <p class="technician-message technician-error"
             role="alert">
            <?= escape($generalError) ?>
          </p>

        <?php endif; ?>

        <form
          id="password-form"
          method="POST"
          action="change_password.php"
          novalidate>

          <!-- CSRF protection -->
          <input
            type="hidden"
            name="csrf_token"
            value="<?= escape($_SESSION['password_csrf']) ?>"
          >

          <!-- Current Password -->
          <div class="form-row">

            <label for="current-password">
              Current Password
              <span
                class="technician-required"
                aria-hidden="true">*</span>
            </label>

            <input
              type="password"
              id="current-password"
              name="currentPassword"
              autocomplete="current-password"
              aria-describedby="current-password-error"
              aria-invalid="<?= $errors['current'] !== '' ? 'true' : 'false' ?>"
              required
            >

            <span
              id="current-password-error"
              class="technician-error"
              aria-live="polite">
              <?= escape($errors['current']) ?>
            </span>

          </div>

          <!-- New Password -->
          <div class="form-row">

            <label for="new-password">
              New Password
              <span
                class="technician-required"
                aria-hidden="true">*</span>
            </label>

            <input
              type="password"
              id="new-password"
              name="newPassword"
              minlength="8"
              maxlength="72"
              autocomplete="new-password"
              aria-describedby="new-password-note new-password-error"
              aria-invalid="<?= $errors['new'] !== '' ? 'true' : 'false' ?>"
              required
            >

            <p
              id="new-password-note"
              class="form-note">
              Password must contain at least 8 characters.
            </p>

            <span
              id="new-password-error"
              class="technician-error"
              aria-live="polite">
              <?= escape($errors['new']) ?>
            </span>

          </div>

          <!-- Confirm Password -->
          <div class="form-row">

            <label for="confirm-password">
              Confirm New Password
              <span
                class="technician-required"
                aria-hidden="true">*</span>
            </label>

            <input
              type="password"
              id="confirm-password"
              name="confirmPassword"
              autocomplete="new-password"
              aria-describedby="confirm-password-error"
              aria-invalid="<?= $errors['confirm'] !== '' ? 'true' : 'false' ?>"
              required
            >

            <span
              id="confirm-password-error"
              class="technician-error"
              aria-live="polite">
              <?= escape($errors['confirm']) ?>
            </span>

          </div>

          <!-- Action Buttons -->
          <div class="technician-actions">

            <button
              type="submit"
              class="btn">
              Change Password
            </button>

            <a
              href="profile.php"
              class="btn btn-gray">
              Cancel
            </a>

          </div>

          <!-- Success Message -->
          <p
            id="password-success"
            class="technician-message technician-success"
            role="status"
            aria-live="polite">
            <?= escape($success) ?>
          </p>

        </form>

      </section>

    </main>

  </div>

  <footer class="footer">
    &copy; 2026 WarrantyDesk
  </footer>

</body>
</html>