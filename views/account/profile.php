<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - WarrantyDesk</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/status.css">
    <link rel="stylesheet" href="css/technician.css">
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
        <a href="index.php?page=technician_dashboard">Dashboard</a>
        <a href="index.php?page=technician_jobs">Assigned Jobs</a>
    <?php else: ?>
        <a href="index.php?page=<?= profileEscape($user['role']) ?>_dashboard">Dashboard</a>
    <?php endif; ?>

    <a href="index.php?page=profile" class="active">Profile</a>
    <a href="index.php?page=change_password">Change Password</a>
    <a href="index.php?page=logout">Logout</a>
</nav>

<main class="main">

    <div class="page-title">
        <h1>My Profile</h1>

        <a class="btn" href="index.php?page=change_password">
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
            action="index.php?page=profile"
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
