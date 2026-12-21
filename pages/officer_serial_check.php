<?php
// officer_serial_check.php - AJAX: is this serial number already used?
// Called by checkSerial() in js/officer.js. Prints JSON.
session_start();
require_once "../includes/db.php";

header("Content-Type: application/json");

// only a logged-in officer may use this
if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "officer") {
    http_response_code(403);
    echo json_encode(array("error" => "Not allowed"));
    exit;
}

$serial = "";
if (isset($_GET["serial"])) {
    $serial = strtoupper(trim($_GET["serial"]));
}

$stmt = $conn->prepare("SELECT warranty_id FROM warranties WHERE serial_number = ?");
$stmt->bind_param("s", $serial);
$stmt->execute();
$exists = $stmt->get_result()->num_rows > 0;
$stmt->close();

echo json_encode(array("exists" => $exists));
?>
