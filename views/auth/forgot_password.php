<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password - WarrantyDesk</title>

    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/status.css">
    <link rel="stylesheet" href="css/technician.css">
</head>

<body class="technician-page">

<header class="header">
    <div class="brand">WarrantyDesk</div>
    <div class="user">Account Recovery</div>
</header>

<main class="main technician-auth-card">

    <h1>Forgot Password</h1>

    <section class="box">

        <h2>Password Recovery</h2>

        <p class="form-note technician-intro">
            Enter your registered email address.
            Password resets are currently handled
            by the system administrator.
        </p>

        <?php if ($error !== ''): ?>
            <p class="technician-error" role="alert">
                <?= forgotEscape($error) ?>
            </p>
        <?php endif; ?>

        <?php if ($message !== ''): ?>
            <p class="technician-success" role="status">
                <?= forgotEscape($message) ?>
            </p>
        <?php endif; ?>

        <form method="POST" action="index.php?page=forgot_password" novalidate>

            <input
                type="hidden"
                name="csrf_token"
                value="<?= forgotEscape($_SESSION['forgot_csrf']) ?>"
            >

            <div class="form-row">
                <label for="email">
                    Registered Email Address
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your registered email"
                    autocomplete="email"
                    maxlength="150"
                    value="<?= forgotEscape($email) ?>"
                    required
                >
            </div>

            <button type="submit" class="btn">
                View Reset Instructions
            </button>

        </form>

        <p>
            <a href="index.php?page=login">
                Back to Login
            </a>
        </p>

    </section>

</main>

<footer class="footer">
    &copy; 2026 WarrantyDesk
</footer>

</body>
</html>
