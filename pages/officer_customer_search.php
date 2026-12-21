<?php
// officer_customer_search.php - AJAX: find customers and their warranties. Prints JSON.
// Called by searchCustomer() in js/officer.js.
session_start();
require_once "../includes/db.php";
require "../includes/functions.php";

header("Content-Type: application/json");

// only a logged-in officer may use this
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "officer") {
    http_response_code(403);
    echo json_encode(array("error" => "Not allowed"));
    exit;
}

$q = "";
if (isset($_GET["q"])) {
    $q = trim($_GET["q"]);
}

$data = array();

if ($q !== "") {
    $like = "%" . $q . "%";
    $sql = "SELECT user_id, full_name, phone, email, address FROM users
            WHERE role = 'customer'
              AND (CONCAT('C-', LPAD(user_id, 3, '0')) LIKE ? OR full_name LIKE ? OR phone LIKE ? OR email LIKE ?)
            ORDER BY user_id LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $like, $like, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        // warranties of this customer
        $sql2 = "SELECT warranties.serial_number, products.name AS product, warranties.purchase_date,
                        warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
                 FROM warranties JOIN products ON products.product_id = warranties.product_id
                 WHERE warranties.customer_id = ? ORDER BY warranties.expiry_date";
        $stmt2 = $conn->prepare($sql2);
        $stmt2->bind_param("i", $row["user_id"]);
        $stmt2->execute();
        $result2 = $stmt2->get_result();

        $warranties = array();
        while ($w = $result2->fetch_assoc()) {
            $warranties[] = array(
                "serial"        => $w["serial_number"],
                "product"       => $w["product"],
                "purchase_date" => $w["purchase_date"],
                "expiry_date"   => $w["expiry_date"],
                "days_left"     => (int)$w["days_left"]
            );
        }
        $stmt2->close();

        $data[] = array(
            "code"       => customerCode($row["user_id"]),
            "name"       => $row["full_name"],
            "phone"      => (string)$row["phone"],
            "email"      => $row["email"],
            "address"    => (string)$row["address"],
            "warranties" => $warranties
        );
    }
    $stmt->close();
}

echo json_encode($data);
?>
