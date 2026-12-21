<?php
// User management
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";
require_once "../includes/functions.php";

// Allow POST requests only
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: admin_users.php");
    exit();
}

// Get form action and user ID
$action = test_input($_POST["action"] ?? "");
$user_id = filter_var($_POST["user_id"] ?? "", FILTER_VALIDATE_INT);

// Activate / Deactivate account
if ($action == "toggle" && $user_id !== false) {
    $stmt = $conn->prepare(
        "UPDATE users SET account_status = IF(account_status = 'active', 'deactivated', 'active')
         WHERE user_id = ? AND role IN ('officer', 'technician')"
    );
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION["flash"] = ["type" => "success", "text" => "Account status changed."];
    header("Location: admin_users.php");
    exit();
}

// Reset password
if ($action == "reset" && $user_id !== false) {
    $temp_password = "Temp" . random_int(1000, 9999);
    $hash = password_hash($temp_password, PASSWORD_DEFAULT);

    $stmt = $conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ? AND role IN ('officer', 'technician')");
    $stmt->bind_param("si", $hash, $user_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION["flash"] = ["type" => "success", "text" => "Password reset. New temporary password: " . $temp_password];
    header("Location: admin_users.php");
    exit();
}

// Create / Update account
if ($action != "save") {
    header("Location: admin_users.php");
    exit();
}

$errors = [];
$editing = ($user_id !== false);

// Collect form values
$name = test_input($_POST["name"] ?? "");
$email = test_input($_POST["email"] ?? "");
$phone = test_input($_POST["phone"] ?? "");
$role = test_input($_POST["role"] ?? "");
$password = $_POST["password"] ?? "";
if (!is_string($password)) {
    $password = "";
}

// Validate name
if ($name === "") {
    $errors["name"] = "Name is required.";
} elseif (!preg_match("/^[a-zA-Z' .-]+$/", $name)) {
    $errors["name"] = "Only letters and spaces are allowed.";
} elseif (strlen($name) < 3) {
    $errors["name"] = "Name must be at least 3 characters.";
}

// Validate email
if ($email === "") {
    $errors["email"] = "Email is required.";
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors["email"] = "Invalid email format.";
} else {
    $check_id = $editing ? $user_id : 0;
    $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
    $stmt->bind_param("si", $email, $check_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors["email"] = "This email is already used.";
    }
    $stmt->close();
}

// Validate phone
if ($phone === "") {
    $errors["phone"] = "Phone number is required.";
} elseif (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
    $errors["phone"] = "Use the format 01XXXXXXXXX (11 digits).";
}

// Validate role
if ($role === "") {
    $errors["role"] = "Please select a role.";
} elseif (!in_array($role, ["officer", "technician"], true)) {
    $errors["role"] = "Invalid role.";
}

// Validate password
if (!$editing && $password === "") {
    $errors["password"] = "Password is required.";
} elseif ($password !== "" && strlen($password) < 6) {
    $errors["password"] = "Password must be at least 6 characters.";
}

// Save account if there are no errors
if (count($errors) == 0) {

    if (!$editing) {
        // Create new account
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (full_name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $hash, $role, $phone);
        $message = "Account created for " . $name . ".";

    } elseif ($password === "") {
        // Update without changing password
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("ssssi", $name, $email, $phone, $role, $user_id);
        $message = "Account of " . $name . " updated.";

    } else {
        // Update with new password
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, password_hash = ? WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("sssssi", $name, $email, $phone, $role, $hash, $user_id);
        $message = "Account of " . $name . " updated with a new password.";
    }

    $stmt->execute();
    $stmt->close();

    // Redirect after saving
    $_SESSION["flash"] = ["type" => "success", "text" => $message];
    header("Location: admin_users.php");
    exit();
}

// Return to form with errors and old values
$old = [
    "user_id" => $editing ? $user_id : "",
    "name"    => $name,
    "email"   => $email,
    "phone"   => $phone,
    "role"    => $role
];
include "admin_users.php";