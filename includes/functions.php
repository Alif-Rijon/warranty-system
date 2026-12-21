<?php
// functions.php - small helper functions used by the officer pages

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
