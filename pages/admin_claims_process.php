<?php
// Assign technician to a Pending claim
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: admin_claims_queue.php");
    exit();
}

$errors = [];

// Collect and validate IDs
$claim_id = filter_var($_POST["claim_id"] ?? "", FILTER_VALIDATE_INT);
$technician_id = filter_var($_POST["technician_id"] ?? "", FILTER_VALIDATE_INT);

if ($claim_id === false) {
    $errors["claim"] = "Invalid claim.";
}

if ($technician_id === false) {
    $errors["technician"] = "Please select a technician first.";
} else {
    // Check whether technician exists and is active
    $stmt = $conn->prepare(
        "SELECT full_name FROM users
         WHERE user_id = ? AND role = 'technician' AND account_status = 'active'"
    );
    $stmt->bind_param("i", $technician_id);
    $stmt->execute();
    $tech = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($tech === null) {
        $errors["technician"] = "Invalid technician.";
    }
}

// Assign technician if validation passes
if (count($errors) == 0) {
    $stmt = $conn->prepare(
        "UPDATE claims
         SET assigned_technician_id = ?
         WHERE claim_id = ? AND status = 'Pending'"
    );
    $stmt->bind_param("ii", $technician_id, $claim_id);
    $stmt->execute();

    $changed = $stmt->affected_rows;
    $stmt->close();

    if ($changed > 0) {
        $_SESSION["flash"] = [
            "type" => "success",
            "text" => "CLM-" . $claim_id . " assigned to " . $tech["full_name"] . "."
        ];
    } else {
        $_SESSION["flash"] = [
            "type" => "error",
            "text" => "This claim is not Pending (or is already assigned to that technician)."
        ];
    }
} else {
    $_SESSION["flash"] = [
        "type" => "error",
        "text" => implode(" ", $errors)
    ];
}

header("Location: admin_claims_queue.php");
exit();