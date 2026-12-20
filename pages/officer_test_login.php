<?php
// officer_test_login.php - ONLY FOR TESTING on your own computer.
// Pretends the officer logged in. Delete this file before you push to GitHub.
// The real login page (Member 1) must do the same: save user_id and role in the session.
session_start();
require_once "../includes/db.php";

$result = $conn->query("SELECT user_id, full_name FROM users WHERE email = 'officer@warrantydesk.com'");
$row = $result->fetch_assoc();

$_SESSION["user_id"] = $row["user_id"];
$_SESSION["full_name"] = $row["full_name"];
$_SESSION["role"] = "officer";

header("Location: officer_dashboard.php");
exit;
?>
