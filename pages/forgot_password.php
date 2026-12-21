
<?php
session_start();

require_once '../includes/db.php';

function forgotEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$error = '';
$message = '';

if (empty($_SESSION['forgot_csrf'])) {
    $_SESSION['forgot_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['forgot_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        http_response_code(403);
        exit('Invalid form token.');
    }

    $email = trim($_POST['email'] ?? '');

    if ($email === '') {
        $error = 'Please enter your email address.';
    } elseif (
        strlen($email) > 254 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $error = 'Please enter a valid email address.';
    } else {

        

        $message = 'Please contact your system administrator '
                 . 'to request a password reset. '
                 . 'The administrator must verify your identity '
                 . 'before resetting your account password.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Forgot Password - WarrantyDesk</title>

    <link rel="icon" href="../images/favicon.ico">

    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/status.css">
    <link rel="stylesheet" href="../css/technician.css">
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

        <p class="form-note">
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

        <form method="POST" action="forgot_password.php">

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
                    maxlength="254"
                    required
                >
            </div>

            <button type="submit" class="btn">
                View Reset Instructions
            </button>

        </form>

        <p>
            <a href="login.php">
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
