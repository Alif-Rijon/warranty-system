<?php
// NEW: db.php - one database connection file for the whole group.
// $conn = mysqli (admin, officer and customer pages)
// $pdo  = PDO    (technician, profile and change password pages)
require_once __DIR__ . "/config.php";

try {
    $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $conn->set_charset("utf8mb4");

    $pdo = new PDO(
        "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4",
        $db_user,
        $db_pass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit("Cannot connect to the database.");
}
