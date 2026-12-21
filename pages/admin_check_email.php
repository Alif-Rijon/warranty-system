<?php
// Check email availability
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";
require_once "../includes/functions.php";

// Set JSON response
header("Content-Type: application/json");

// Get email and user ID
$email = test_input($_GET["email"] ?? "");
$user_id = filter_var($_GET["user_id"] ?? "", FILTER_VALIDATE_INT);

if ($user_id === false) {
    $user_id = 0;
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(["available" => false, "message" => "Invalid email format."]);
    exit();
}

// Check duplicate email
$stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
$stmt->bind_param("si", $email, $user_id);
$stmt->execute();
$used = $stmt->get_result()->num_rows > 0;
$stmt->close();

// Return result
if ($used) {
    echo json_encode(["available" => false, "message" => "This email is already used."]);
} else {
    echo json_encode(["available" => true, "message" => "This email is available."]);
}
