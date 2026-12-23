<?php
// officer_top.php - head, header and sidebar of every officer page.
// Before requiring this file set:  $pageTitle  and  $active (the file name of the page)
$menu = array(
    "officer_dashboard"         => "Dashboard",
    "officer_customers"         => "Customers",
    "officer_register_warranty" => "Register Warranty",
    "officer_certificate"       => "Warranty Certificate",
    "officer_sales_report"      => "Sales Report"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($pageTitle); ?></title>
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/layout.css">
  <link rel="stylesheet" href="css/status.css">
  <link rel="stylesheet" href="css/officer.css">
</head>
<body>

  <div class="header">
    <div class="brand">Warranty System</div>
    <div class="user"><?php echo htmlspecialchars($_SESSION["full_name"] ?? "Sales Officer"); ?> (Sales Officer)</div>
  </div>

  <div class="wrapper">

    <div class="sidebar">
      <div class="menu-title">Officer menu</div>
      <?php foreach ($menu as $file => $label): ?>
        <a href="index.php?page=<?php echo $file; ?>"<?php if ($file === $active) { echo ' class="active"'; } ?>><?php echo $label; ?></a>
      <?php endforeach; ?>
      <div class="menu-title">Account</div>
      <a href="index.php?page=profile">Profile</a>
      <a href="index.php?page=change_password">Change Password</a>
      <a href="index.php?page=officer_logout">Logout</a>
    </div>

    <div class="main">
