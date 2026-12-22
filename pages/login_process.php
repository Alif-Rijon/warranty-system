<?php
require_once "../includes/auth.php";        
require_once "../includes/db.php";          
require_once "../includes/functions.php";   

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: login.php");
    exit();
}

$errors = [];

$email = test_input($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";        
if (!is_string($password)) {
    $password = "";
}


if ($email === "") {
    $errors["email"] = "Email is required.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "Invalid email format.";
}

if ($password === "") {
    $errors["password"] = "Password is required.";
}


if (count($errors) == 0) {
    $stmt = $conn->prepare("SELECT user_id, full_name, password_hash, role, account_status FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();   
    $stmt->close();

    if ($user === null || !password_verify($password, $user["password_hash"])) {
        $errors["login"] = "Wrong email or password.";
    } elseif ($user["account_status"] != "active") {
        $errors["login"] = "This account is deactivated. Contact the administrator.";
    }
}


if (count($errors) == 0) {
    session_regenerate_id(true);              
    $_SESSION["user_id"] = $user["user_id"];
    $_SESSION["name"] = $user["full_name"];
    $_SESSION["full_name"] = $user["full_name"];   // officer and technician pages use this name
    $_SESSION["role"] = $user["role"];

    // "Remember me": keep the email in a cookie for 30 days, or delete the cookie
    if (isset($_POST["remember"])) {
        setcookie("remember_email", $email, time() + (30 * 24 * 60 * 60), "/");
    } else {
        setcookie("remember_email", "", time() - 3600, "/");   
    }

    
    $dashboards = [
        "admin"      => "admin_dashboard.php",
        "officer"    => "officer_dashboard.php",
        "technician" => "technician_dashboard.php",
        "customer"   => "customer_dashboard.php"
    ];
    header("Location: " . $dashboards[$user["role"]]);
    exit();
}

$old = ["email" => $email];
include "login.php";