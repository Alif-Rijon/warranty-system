<?php
// officer_logout.php - ends the session and goes back to the login page
session_start();
session_unset();
session_destroy();
header("Location: officer_login.php");
exit;
?>
