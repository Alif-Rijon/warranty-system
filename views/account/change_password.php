<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport"
        content="width=device-width, initial-scale=1.0">

  <title>Change Password | WarrantyDesk</title>

  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/layout.css">
  <link rel="stylesheet" href="css/status.css">
  <link rel="stylesheet" href="css/index.css">
  <link rel="stylesheet" href="css/login.css">
  <link rel="stylesheet" href="css/technician.css">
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
        <a href="index.php?page=technician_dashboard">
          Dashboard
        </a>

        <a href="index.php?page=technician_jobs">
          Assigned Jobs
        </a>
      <?php else: ?>
        <a href="index.php?page=<?= escape($role) ?>_dashboard">
          Dashboard
        </a>
      <?php endif; ?>

      <a href="index.php?page=profile">
        Profile
      </a>

      <a href="index.php?page=change_password"
         class="active"
         aria-current="page">
        Change Password
      </a>

      <a href="index.php?page=logout">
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
          action="index.php?page=change_password"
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
              href="index.php?page=profile"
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
