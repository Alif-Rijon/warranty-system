<?php
// officer_check.php - put this at the top of every officer page.
// The login page must save these in the session:
//   $_SESSION["user_id"]  = the user's id
//   $_SESSION["role"]     = "officer"
session_start();

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "officer") {
    header("Location: officer_login.php");   // not logged in as officer
    exit;
}
?>
