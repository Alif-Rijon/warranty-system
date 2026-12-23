<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Officer Sign in - WarrantyDesk</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/layout.css">
  <link rel="stylesheet" href="css/login.css">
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
      <p class="login-back"><a href="index.php">&larr; Back to home</a></p>
    </section>
 
    <!-- Right: sign-in form -->
    <section class="login-right">
      <div class="login-box">
        <h1>Officer Sign in</h1>
        <p class="login-subtitle">Sales Officer: use your registered email and password.</p>
 
        <?php if ($error !== ""): ?>
          <div id="loginMsg" class="login-msg"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
 
        <form id="loginForm" method="POST" action="index.php?page=officer_login" onsubmit="return validateLoginForm();" novalidate>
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
            <a href="index.php?page=forgot_password">Forgot password?</a>
          </div>
 
          <button type="submit" class="btn login-btn">Login</button>
        </form>
      </div>
    </section>
 
  </div>
 
  <script src="js/officer.js"></script>
</body>
</html>
