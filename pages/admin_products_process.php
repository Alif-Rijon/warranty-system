<?php
// Product form processing
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";
require_once "../includes/functions.php";

// Allow POST requests only
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: admin_products.php");
    exit();
}

$action = test_input($_POST["action"] ?? "");
$product_id = filter_var($_POST["product_id"] ?? "", FILTER_VALIDATE_INT);

$categories = ["Television", "Refrigerator", "Washing Machine", "Air Conditioner", "Laptop", "Mobile Phone", "Other"];

// Delete product
if ($action == "delete" && $product_id !== false) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM warranties WHERE product_id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $used = $stmt->get_result()->fetch_assoc()["total"];
    $stmt->close();

    if ($used > 0) {
        $_SESSION["flash"] = ["type" => "error", "text" => "Cannot delete: " . $used . " warranties use this product."];
    } else {
        $stmt = $conn->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $stmt->close();

        $_SESSION["flash"] = ["type" => "success", "text" => "Product deleted."];
    }

    header("Location: admin_products.php");
    exit();
}

// Only save action is allowed below
if ($action != "save") {
    header("Location: admin_products.php");
    exit();
}

$errors = [];
$editing = ($product_id !== false);

// Collect form values
$name = test_input($_POST["name"] ?? "");
$brand = test_input($_POST["brand"] ?? "");
$model = test_input($_POST["model"] ?? "");
$category = test_input($_POST["category"] ?? "");
$price_text = test_input($_POST["price"] ?? "");
$months_text = test_input($_POST["months"] ?? "");

// Validate product name
if ($name === "") {
    $errors["name"] = "Product name is required.";
} elseif (preg_match("/[<>]/", $name)) {
    $errors["name"] = "HTML tags are not allowed.";
} elseif (strlen($name) < 2) {
    $errors["name"] = "Name must be at least 2 characters.";
}

// Validate brand
if ($brand === "") {
    $errors["brand"] = "Brand is required.";
} elseif (!preg_match("/^[a-zA-Z0-9 ]+$/", $brand)) {
    $errors["brand"] = "Only letters, numbers and spaces are allowed.";
}

// Validate unique model
if ($model === "") {
    $errors["model"] = "Model is required.";
} elseif (!preg_match("/^[a-zA-Z0-9-]+$/", $model)) {
    $errors["model"] = "Only letters, numbers and - are allowed.";
} else {
    $check_id = $editing ? $product_id : 0;
    $stmt = $conn->prepare("SELECT product_id FROM products WHERE model = ? AND product_id <> ?");
    $stmt->bind_param("si", $model, $check_id);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        $errors["model"] = "This model is already in the catalogue.";
    }

    $stmt->close();
}

// Validate category
if ($category === "") {
    $errors["category"] = "Please select a category.";
} elseif (!in_array($category, $categories, true)) {
    $errors["category"] = "Invalid category.";
}

// Validate price
$price = filter_var($price_text, FILTER_VALIDATE_FLOAT);

if ($price_text === "") {
    $errors["price"] = "Price is required.";
} elseif ($price === false || $price <= 0) {
    $errors["price"] = "Price must be a number greater than 0.";
}

// Validate warranty months
$months = filter_var($months_text, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 120]]);

if ($months_text === "") {
    $errors["months"] = "Warranty months is required.";
} elseif ($months === false) {
    $errors["months"] = "Must be a whole number from 1 to 120.";
}

// Insert or update product
if (count($errors) == 0) {
    if (!$editing) {
        $stmt = $conn->prepare("INSERT INTO products (name, brand, model, category, price, default_warranty_months) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdi", $name, $brand, $model, $category, $price, $months);
        $message = $name . " added to the catalogue.";
    } else {
        $stmt = $conn->prepare("UPDATE products SET name = ?, brand = ?, model = ?, category = ?, price = ?, default_warranty_months = ? WHERE product_id = ?");
        $stmt->bind_param("ssssdii", $name, $brand, $model, $category, $price, $months, $product_id);
        $message = $name . " updated.";
    }

    $stmt->execute();
    $stmt->close();

    $_SESSION["flash"] = ["type" => "success", "text" => $message];
    header("Location: admin_products.php");
    exit();
}

// Return to form with old values and errors
$old = [
    "product_id" => $editing ? $product_id : "",
    "name"       => $name,
    "brand"      => $brand,
    "model"      => $model,
    "category"   => $category,
    "price"      => $price_text,
    "months"     => $months_text
];

include "admin_products.php";
