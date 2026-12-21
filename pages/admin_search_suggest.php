<?php
// AJAX search suggestions
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";
require_once "../includes/functions.php";

header("Content-Type: application/json");

$type = test_input($_GET["type"] ?? "");
$q = test_input($_GET["q"] ?? "");

// Return empty list if search is blank
if ($q === "") {
    echo json_encode([]);
    exit();
}

$like = "%" . addcslashes($q, "%_") . "%";

// Allowed search queries
$queries = [
    "users" =>
        "SELECT full_name AS suggestion FROM users WHERE role IN ('officer', 'technician') AND full_name LIKE ?
         UNION SELECT email FROM users WHERE role IN ('officer', 'technician') AND SUBSTRING_INDEX(email, '@', 1) LIKE ?
         UNION SELECT phone FROM users WHERE role IN ('officer', 'technician') AND phone LIKE ?",

    "products" =>
        "SELECT name AS suggestion FROM products WHERE name LIKE ?
         UNION SELECT brand FROM products WHERE brand LIKE ?
         UNION SELECT model FROM products WHERE model LIKE ?",

    "claims" =>
        "SELECT u.full_name AS suggestion FROM claims c JOIN users u ON u.user_id = c.customer_id WHERE u.full_name LIKE ?
         UNION SELECT p.name FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
               JOIN products p ON p.product_id = w.product_id WHERE p.name LIKE ?
         UNION SELECT w.serial_number FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
               WHERE w.serial_number LIKE ?",

    "warranties" =>
        "SELECT serial_number AS suggestion FROM warranties WHERE serial_number LIKE ?
         UNION SELECT u.full_name FROM warranties w JOIN users u ON u.user_id = w.customer_id WHERE u.full_name LIKE ?
         UNION SELECT p.name FROM warranties w JOIN products p ON p.product_id = w.product_id WHERE p.name LIKE ?"
];

// Validate search type
if (!array_key_exists($type, $queries)) {
    echo json_encode([]);
    exit();
}

$stmt = $conn->prepare($queries[$type] . " ORDER BY suggestion LIMIT 8");
$stmt->bind_param("sss", $like, $like, $like);
$stmt->execute();
$result = $stmt->get_result();

$suggestions = [];
while ($row = $result->fetch_assoc()) {
    $suggestions[] = $row["suggestion"];
}

$stmt->close();

echo json_encode($suggestions);
