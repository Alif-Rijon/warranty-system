<?php

session_start();  

function require_login(string $role) {
    
    if (!isset($_SESSION["user_id"])) {
        header("Location: index.php?page=login");
        exit();
    }

    
    if ($_SESSION["role"] !== $role) {
        http_response_code(403);
        die("Access denied. This page is only for the " . $role . " role.");
    }
}
?>