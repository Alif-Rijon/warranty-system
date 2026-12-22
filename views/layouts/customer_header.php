<?php
// customer_header.php - header and sidebar of the customer pages ($title, $active; $active = null -> public page)
$public = $active === null;
$menu = [
    'dashboard' => ['Dashboard', 'index.php?page=customer_dashboard'],
    'warranties' => ['My Warranties', 'index.php?page=customer_warranties'],
    'submit' => ['Submit Claim', 'index.php?page=customer_submit_claim'],
    'claims' => ['My Claims', 'index.php?page=customer_claims'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= customer_e($title) ?> | WarrantyDesk</title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/layout.css">
  <link rel="stylesheet" href="css/status.css">
  <link rel="stylesheet" href="css/customer.css">
  <link rel="stylesheet" href="css/customer_php.css">
  <script src="js/customer_php.js" defer></script>
</head>
<body>
  <header class="header">
    <a class="brand customer-brand" href="index.php">WarrantyDesk</a>
    <nav class="customer-top-links" aria-label="Quick links">
      <a href="index.php?page=public_check">Check Warranty</a>
      <?php if ($public): ?>
        <a href="index.php?page=customer_register">Register</a>
        <a href="index.php?page=login&role=customer">Sign in</a>
      <?php else: ?>
        <a href="index.php?page=logout">Logout</a>
      <?php endif; ?>
    </nav>
  </header>
  <?php if ($public): ?>
    <main class="customer-public-wrap">
  <?php else: ?>
    <div class="wrapper">
      <aside class="sidebar" aria-label="Customer navigation">
        <div class="menu-title">Customer</div>
        <?php foreach ($menu as $key => $item): ?>
          <a href="<?= customer_e($item[1]) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= customer_e($item[0]) ?></a>
        <?php endforeach; ?>
        <div class="menu-title">Other</div>
        <a href="index.php?page=public_check">Public Warranty Check</a>
        <a href="index.php?page=profile">Profile</a>
        <a href="index.php?page=change_password">Change Password</a>
      </aside>
      <main class="main">
  <?php endif; ?>
