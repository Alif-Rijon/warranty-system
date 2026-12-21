<?php
session_start();

require_once dirname(__DIR__) . '/includes/db.php';

function loginEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

// Where each role goes after login. The first file that exists is used.
$dashboards = [
    'admin'      => ['admin_dashboard.php', 'admin_dashboard.html'],
    'officer'    => ['officer_dashboard.php', 'officer_dashboard.html'],
    'technician' => ['technician_dashboard.php'],
    'customer'   => ['customer_dashboard.php', 'customer_dashboard.html']
];

// Hash of a random password. Only used to keep login timing equal.
$dummyHash = '$2y$10$s20LsX.CE3MqBUxebsdUQOwsTkD6AgAwVaqIgWr8j5HpVIrcFr.Fm';

$email = '';
$errors = ['email' => '', 'password' => ''];
$message = '';

// index.html opens "login.php?role=admin" -> put the demo email in the box
$roleFromLink = $_GET['role'] ?? '';

if (is_string($roleFromLink) && isset($dashboards[$roleFromLink])) {
    $email = $roleFromLink . '@warrantydesk.com';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $sentToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

    if (!hash_equals($_SESSION['login_csrf'], $sentToken)) {
        http_response_code(403);
        exit('Invalid form token. Please go back and refresh the page.');
    }

    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    // Validation
    if ($email === '') {
        $errors['email'] = 'Email is required.';
    } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    }

    // Check the database
    if (!array_filter($errors)) {
        try {
            $stmt = $pdo->prepare("
                SELECT user_id, full_name, role, password_hash, account_status
                FROM users
                WHERE email = ?
                LIMIT 1
            ");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            // Always run password_verify, even for an unknown email, so the
            // response time does not show which emails are registered.
            $hashToCheck = $user ? $user['password_hash'] : $dummyHash;
            $passwordOk = password_verify($password, $hashToCheck);

            if (!$user || !$passwordOk) {
                $errors['password'] = 'Wrong email or password.';
            } elseif ($user['account_status'] !== 'active') {
                $message = 'This account is deactivated. Contact the administrator.';
            } else {
                session_regenerate_id(true);

                $_SESSION['user_id'] = (int) $user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];

                // Open the dashboard of this role (profile page if it is not built yet)
                $target = 'profile.php';

                foreach ($dashboards[$user['role']] ?? [] as $file) {
                    if (is_file(__DIR__ . '/' . $file)) {
                        $target = $file;
                        break;
                    }
                }

                header('Location: ' . $target);
                exit;
            }
        } catch (PDOException $e) {
            error_log($e->getMessage());
            $message = 'Login is not available right now. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sign in - WarrantyDesk</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/layout.css">
  <link rel="stylesheet" href="../css/login.css">
</head>
<body>

  <div class="login-wrap">

    <!-- Left: blue panel -->
    <section class="login-left">
      <div class="login-brand">Warranty<span class="login-accent">Desk</span></div>
      <div>
        <h2>Warranty and service,<br>in one place.</h2>
        <p>Register products, track warranty coverage and follow every service claim from submission to delivery.</p>
      </div>
      <p class="login-back"><a href="../index.html">&larr; Back to home</a></p>
    </section>

    <!-- Right: sign-in form -->
    <section class="login-right">
      <div class="login-box">
        <h1>Sign in</h1>
        <p class="login-subtitle">Use your registered email and password.</p>

        <?php if ($message !== ''): ?>
          <div id="loginMsg" class="login-msg" role="alert"><?= loginEscape($message) ?></div>
        <?php endif; ?>

        <form id="loginForm" method="POST" action="login.php" novalidate>
          <input type="hidden" name="csrf_token" value="<?= loginEscape($_SESSION['login_csrf']) ?>">

          <div class="form-row">
            <label for="loginEmail">Email</label>
            <input type="email" id="loginEmail" name="email" placeholder="name@example.com"
                   autocomplete="username" maxlength="150"
                   value="<?= loginEscape($email) ?>"
                   class="<?= $errors['email'] !== '' ? 'login-invalid' : '' ?>">
            <small class="login-error" id="loginEmailError"><?= loginEscape($errors['email']) ?></small>
          </div>

          <div class="form-row">
            <label for="loginPassword">Password</label>
            <input type="password" id="loginPassword" name="password" placeholder="Your password"
                   autocomplete="current-password"
                   class="<?= $errors['password'] !== '' ? 'login-invalid' : '' ?>">
            <small class="login-error" id="loginPasswordError"><?= loginEscape($errors['password']) ?></small>
          </div>

          <div class="login-options">
            <span></span>
            <a href="forgot_password.php">Forgot password?</a>
          </div>

          <button type="submit" class="btn login-btn">Login</button>
        </form>

        <div class="login-links">
          New customer? <a href="customer_register.html"><strong>Create an account</strong></a><br>
          <a href="public_check.html">Check a warranty by serial number</a>
        </div>

        <!-- Midterm demo only: remove this box in the final project -->
        <div class="login-demo">
          <p><strong>Demo accounts</strong> (password: 123456)</p>
          <p>admin@warrantydesk.com &middot; officer@warrantydesk.com</p>
          <p>technician@warrantydesk.com &middot; customer@warrantydesk.com</p>
        </div>
      </div>
    </section>

  </div>

</body>
</html>