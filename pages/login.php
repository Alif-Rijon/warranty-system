<?php
require_once "../includes/auth.php";  

$errors = $errors ?? [];
$old = $old ?? [];

$remembered_email = $_COOKIE["remember_email"] ?? "";
if (!is_string($remembered_email)) {
    $remembered_email = "";
}

if (!isset($old["email"])) {
    $roles = ["admin", "officer", "technician", "customer"];
    if (in_array($_GET["role"] ?? "", $roles, true)) {
        $old["email"] = $_GET["role"] . "@warrantydesk.com";
    } else {
        
        $old["email"] = $remembered_email;
    }
}

if (isset($_POST["email"])) {
    $remember_checked = isset($_POST["remember"]);
} else {
    $remember_checked = ($remembered_email !== "");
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
  <script src="../js/login.js" defer></script>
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

        <form id="loginForm" action="login_process.php" method="POST" novalidate>
          <div class="form-row">
            <label for="loginEmail">Email</label>
            <input type="email" id="loginEmail" name="email" placeholder="name@example.com"
                   value="<?php echo htmlspecialchars($old["email"] ?? ""); ?>">
            <span class="login-error" id="loginEmailError"><?php echo $errors["email"] ?? ""; ?></span>
          </div>

          <div class="form-row">
            <label for="loginPassword">Password</label>
            <input type="password" id="loginPassword" name="password" placeholder="Your password">
            <span class="login-error" id="loginPasswordError"><?php echo $errors["password"] ?? ""; ?></span>
          </div>

          <div class="login-options">
            <label><input type="checkbox" name="remember" <?php if ($remember_checked) echo "checked"; ?>> Remember me</label>
            <a href="forgot_password.php">Forgot password?</a>
          </div>

          <!-- wrong email/password or a deactivated account -->
          <span class="login-error" id="loginError"><?php echo $errors["login"] ?? ""; ?></span>

          <button type="submit" class="btn login-btn">Login</button>
        </form>

        <div class="login-links">
          New customer? <a href="customer_register.php"><strong>Create an account</strong></a><br>
          <a href="public_check.php">Check a warranty by serial number</a>
        </div>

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