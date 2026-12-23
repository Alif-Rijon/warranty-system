<?php 
$first_letter = strtoupper(mb_substr($_SESSION["name"], 0, 1));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($page_title); ?> - WarrantyDesk</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/layout.css">
  <link rel="stylesheet" href="css/status.css">
  <link rel="stylesheet" href="css/admin.css">
  <script src="js/admin.js" defer></script>
</head>
<body>

  <header class="header">
    <div class="brand">Warranty<span class="admin-brand-accent">Desk</span></div>
    <div class="user admin-user">
      <?php echo htmlspecialchars($_SESSION["name"]); ?>
      <span class="admin-avatar"><?php echo htmlspecialchars($first_letter); ?></span>
    </div>
  </header>

  <div class="wrapper">

    <aside class="sidebar">
      <div class="menu-title">Administrator</div>
      <a href="index.php?page=admin_dashboard" <?php if ($active_menu == "dashboard") echo 'class="active"'; ?>>Dashboard</a>
      <a href="index.php?page=admin_users" <?php if ($active_menu == "users") echo 'class="active"'; ?>>User &amp; Role Management</a>
      <a href="index.php?page=admin_products" <?php if ($active_menu == "products") echo 'class="active"'; ?>>Product Catalogue</a>
      <a href="index.php?page=admin_claims_queue" <?php if ($active_menu == "claims") echo 'class="active"'; ?>>Claims Queue</a>
      <a href="index.php?page=admin_reports" <?php if ($active_menu == "reports") echo 'class="active"'; ?>>Reports</a>
      <div class="menu-title">Account</div>
      <a href="index.php?page=profile">Profile</a>
      <a href="index.php?page=change_password">Change Password</a>
      <a href="index.php?page=logout">Logout</a>
    </aside>

    <main class="main">

      <?php if (isset($_SESSION["flash"])): ?>
        <div class="admin-msg <?php echo ($_SESSION["flash"]["type"] == "error") ? "admin-msg-error" : "admin-msg-success"; ?>">
          <?php echo htmlspecialchars($_SESSION["flash"]["text"]); ?>
        </div>
        <?php unset($_SESSION["flash"]); ?>
      <?php endif; ?>