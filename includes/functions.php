<?php
// functions.php - small helper functions used by the officer pages

// Customer id 1 -> C-001
function customerCode($id) {
    return "C-" . str_pad($id, 3, "0", STR_PAD_LEFT);
}

// $days = days left until expiry (negative = already expired)
function statusBadge($days) {
    if ($days < 0) {
        return '<span class="badge badge-expired">Expired</span>';
    } elseif ($days <= 30) {
        return '<span class="badge badge-expiring">Expiring Soon</span>';
    } else {
        return '<span class="badge badge-active">Active</span>';
    }
}

function daysText($days) {
    if ($days < 0) {
        return abs($days) . " days ago";
    }
    return $days . " days left";
}
?>
