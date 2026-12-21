<?php
// Database connection and admin authentication
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";

// Summary cards
$total_users = $conn->query(
    "SELECT COUNT(*) AS total FROM users"
)->fetch_assoc()["total"];

$total_roles = $conn->query(
    "SELECT COUNT(DISTINCT role) AS total FROM users"
)->fetch_assoc()["total"];

$active_warranties = $conn->query(
    "SELECT COUNT(*) AS total FROM warranties WHERE expiry_date > CURDATE() + INTERVAL 30 DAY"
)->fetch_assoc()["total"];

$expiring_warranties = $conn->query(
    "SELECT COUNT(*) AS total FROM warranties WHERE expiry_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY"
)->fetch_assoc()["total"];

$open_claims = $conn->query(
    "SELECT COUNT(*) AS total FROM claims WHERE status IN ('Pending', 'In Service')"
)->fetch_assoc()["total"];

// Claims by status
$status_count = [
    "Pending" => 0,
    "In Service" => 0,
    "Repaired" => 0,
    "Replaced" => 0,
    "Rejected" => 0,
    "Delivered" => 0
];

$result = $conn->query(
    "SELECT status, COUNT(*) AS total FROM claims GROUP BY status"
);

while ($row = $result->fetch_assoc()) {
    $status_count[$row["status"]] = $row["total"];
}

// Bar labels, values and colours
$bars = [
    ["Pending", $status_count["Pending"], "admin-fill-pending"],
    ["In Service", $status_count["In Service"], "admin-fill-service"],
    ["Repaired / Replaced", $status_count["Repaired"] + $status_count["Replaced"], "admin-fill-done"],
    ["Rejected", $status_count["Rejected"], "admin-fill-rejected"]
];

// Technician workload
$technicians = $conn->query(
    "SELECT u.full_name,
           SUM(c.status IN ('Pending', 'In Service')) AS assigned,
           SUM(c.status IN ('Repaired', 'Replaced', 'Rejected', 'Delivered')) AS done
    FROM users u
    LEFT JOIN claims c ON c.assigned_technician_id = u.user_id
    WHERE u.role = 'technician'
    GROUP BY u.user_id, u.full_name
    ORDER BY u.full_name"
);

// Load dashboard header
$page_title = "Administrator Dashboard";
$active_menu = "dashboard";
include "../includes/admin_header.php";
?>

<!-- Dashboard title and reports link -->
<div class="page-title">
    <div>
        <h1>Administrator Dashboard</h1>
        <p class="admin-subtitle">System-wide overview of users, warranties and claims</p>
    </div>
    <a href="admin_reports.php" class="btn">View Reports</a>
</div>

<!-- 4 summary cards -->
<div class="grid-4">
    <div class="box">
        <p class="admin-stat-label">Registered users</p>
        <p class="admin-stat-number"><?php echo $total_users; ?></p>
        <p class="admin-stat-note"><?php echo $total_roles; ?> roles</p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Active warranties</p>
        <p class="admin-stat-number admin-text-green"><?php echo $active_warranties; ?></p>
        <p class="admin-stat-note">More than 30 days left</p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Expiring in 30 days</p>
        <p class="admin-stat-number admin-text-orange"><?php echo $expiring_warranties; ?></p>
        <p class="admin-stat-note">Need attention soon</p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Open claims</p>
        <p class="admin-stat-number admin-text-red"><?php echo $open_claims; ?></p>
        <p class="admin-stat-note">Pending + In Service</p>
    </div>
</div>

<div class="admin-two-col">

    <!-- Claims by status (bar width is set by admin.js) -->
    <div class="box">
        <h2>Claims by status</h2>

        <?php foreach ($bars as $bar): ?>
            <div class="admin-bar-row">
                <p><?php echo $bar[0]; ?> &middot; <?php echo $bar[1]; ?></p>

                <div class="admin-bar">
                    <div class="admin-bar-fill <?php echo $bar[2]; ?>"
                         data-value="<?php echo $bar[1]; ?>">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Technician workload -->
    <div class="box">
        <h2>Technician workload</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Technician</th>
                        <th>Assigned</th>
                        <th>Done</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($tech = $technicians->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($tech["full_name"]); ?></td>
                            <td><?php echo (int) $tech["assigned"]; ?></td>
                            <td><?php echo (int) $tech["done"]; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Quick actions -->
<div class="box admin-quick">
    <h2>Quick actions</h2>
    <a href="admin_users.php" class="btn">Create Staff Account</a>
    <a href="admin_products.php" class="btn">Add Product</a>
    <a href="admin_claims_queue.php" class="btn">Assign Claims</a>
    <a href="admin_reports.php" class="btn btn-gray">Print Reports</a>
</div>

<?php include "../includes/admin_footer.php"; ?>