<?php

date_default_timezone_set("Asia/Dhaka");   

// STEP 1 of the class note: clean one value
function test_input(mixed $data) {
    if (!is_string($data)) {      
        return "";
    }
    $data = trim($data);         
    $data = stripslashes($data);  
    return $data;
}

// Business rule: expiry date = purchase date + warranty months.
function expiry_date(string $purchase_date, int $months) {
    $purchase = new DateTime($purchase_date);
    $day = (int) $purchase->format("d");

    $expiry = new DateTime($purchase->format("Y-m-01"));   
    $expiry->modify("+" . $months . " months");          
    $last_day = (int) $expiry->format("t");                  

    $expiry->setDate((int) $expiry->format("Y"), (int) $expiry->format("m"), min($day, $last_day));
    return $expiry->format("Y-m-d");
}

// Days from today to the expiry date (negative = already expired)
function days_left(string $expiry_date) {
    $today = new DateTime("today");
    $expiry = new DateTime($expiry_date);
    return (int) $today->diff($expiry)->format("%r%a");
}

// Business rule: Active (more than 30 days left), Expiring Soon (0 to 30), Expired (below 0)
function warranty_status(string $expiry_date) {
    $days = days_left($expiry_date);
    if ($days < 0) {
        return "Expired";
    } elseif ($days <= 30) {
        return "Expiring Soon";
    } else {
        return "Active";
    }
}

// CSS class for a warranty status badge (status.css)
function warranty_badge(string $status) {
    if ($status == "Expired") {
        return "badge-expired";
    } elseif ($status == "Expiring Soon") {
        return "badge-expiring";
    } else {
        return "badge-active";
    }
}

// CSS class for a claim status badge (admin.css)
function claim_badge(string $status) {
    $classes = [
        "Pending"    => "admin-badge-pending",
        "In Service" => "admin-badge-service",
        "Repaired"   => "admin-badge-repaired",
        "Replaced"   => "admin-badge-replaced",
        "Rejected"   => "admin-badge-rejected",
        "Delivered"  => "admin-badge-delivered"
    ];
    return $classes[$status] ?? "";
}

// "2026-11-15" -> "15 Nov 2026"
function show_date(string $date) {
    return date("d M Y", strtotime($date));
}

// ---------- NEW: functions of the officer pages (Member 2) ----------

// Customer id 1 -> C-001
function customerCode($id) {
    return "C-" . str_pad($id, 3, "0", STR_PAD_LEFT);
}

// $days = days left until expiry (negative = already expired)
// Two small functions give the css class and the text. The page writes the <span> itself.
function statusClass($days) {
    if ($days < 0) {
        return "badge-expired";
    } elseif ($days <= 30) {
        return "badge-expiring";
    }
    return "badge-active";
}

function statusText($days) {
    if ($days < 0) {
        return "Expired";
    } elseif ($days <= 30) {
        return "Expiring Soon";
    }
    return "Active";
}

function daysText($days) {
    if ($days < 0) {
        return abs($days) . " days ago";
    }
    return $days . " days left";
}
?>
