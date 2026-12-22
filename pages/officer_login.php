<?php
// officer_login.php - login page of the Sales Officer (SESSION + "Remember me" COOKIE)
session_start();
require_once "../includes/db.php";

$error = "";
$email = "";
$remember = false;

// the email saved by the "Remember me" cookie
if (isset($_COOKIE["remember_email"])) {
    $email = $_COOKIE["remember_email"];
    $remember = true;
}

// ---------- The form was submitted ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $remember = isset($_POST["remember"]);

    if ($email === "" || $password === "") {
        $error = "Email and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, full_name, password_hash FROM users
                                WHERE email = ? AND role = 'officer' AND account_status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();   // null if no such officer
        $stmt->close();

        if ($user !== null && password_verify($password, $user["password_hash"])) {
            session_regenerate_id(true);               // new session id at login
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["full_name"] = $user["full_name"];
            $_SESSION["name"] = $user["full_name"];
            $_SESSION["role"] = "officer";

            // Remember me: keep the email in a cookie for 30 days
            if ($remember) {
                setcookie("remember_email", $email, time() + 30 * 24 * 60 * 60, "/");
            } else {
                setcookie("remember_email", "", time() - 3600, "/");   // delete the cookie
            }

            header("Location: officer_dashboard.php");
            exit;
        }
        $error = "Wrong email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Officer Sign in - WarrantyDesk</title>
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
        <h1>Officer Sign in</h1>
        <p class="login-subtitle">Sales Officer: use your registered email and password.</p>
 
        <?php if ($error !== ""): ?>
          <div id="loginMsg" class="login-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
 
        <form id="loginForm" method="POST" action="officer_login.php" onsubmit="return validateLoginForm();" novalidate>
          <div class="form-row">
            <label for="loginEmail">Email</label>
            <input type="email" id="loginEmail" name="email" value="<?php echo htmlspecialchars($email); ?>" placeholder="name@example.com">
            <small class="login-error" id="loginEmailError"></small>
          </div>
 
          <div class="form-row">
            <label for="loginPassword">Password</label>
            <input type="password" id="loginPassword" name="password" placeholder="Your password">
            <small class="login-error" id="loginPasswordError"></small>
          </div>
 
          <div class="login-options">
            <label><input type="checkbox" id="rememberMe" name="remember"<?php if ($remember) { echo " checked"; } ?>> Remember me</label>
            <a href="forgot_password.php">Forgot password?</a>
          </div>
 
          <button type="submit" class="btn login-btn">Login</button>
        </form>
      </div>
    </section>
 
  </div>
 
  <script src="../js/officer.js"></script>
</body>
</html>