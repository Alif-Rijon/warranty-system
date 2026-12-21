<?php
// System reports
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";
require_once "../includes/functions.php";

// Warranty expiry report
$warranties = $conn->query(
    "SELECT w.serial_number, w.purchase_date, w.warranty_months, w.expiry_date,
            u.full_name AS customer_name, p.name AS product_name
     FROM warranties w
     JOIN users u ON u.user_id = w.customer_id
     JOIN products p ON p.product_id = w.product_id
     ORDER BY w.expiry_date"
)->fetch_all(MYSQLI_ASSOC);

$count = ["Active" => 0, "Expiring Soon" => 0, "Expired" => 0];

foreach ($warranties as $i => $w) {
    $status = warranty_status($w["expiry_date"]);
    $warranties[$i]["status"] = $status;
    $warranties[$i]["days"] = days_left($w["expiry_date"]);
    $count[$status]++;
}

// Claims by status
$claim_count = [
    "Pending" => 0,
    "In Service" => 0,
    "Repaired" => 0,
    "Replaced" => 0,
    "Rejected" => 0,
    "Delivered" => 0
];

$result = $conn->query(
    "SELECT status, COUNT(*) AS total
     FROM claims
     GROUP BY status"
);

while ($row = $result->fetch_assoc()) {
    $claim_count[$row["status"]] = $row["total"];
}

$total_claims = array_sum($claim_count);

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

// Product-wise service statistics
$product_stats = $conn->query(
    "SELECT p.name,
            COUNT(DISTINCT w.warranty_id) AS warranties,
            COUNT(c.claim_id) AS claims,
            SUM(c.status = 'Repaired') AS repaired,
            SUM(c.status = 'Replaced') AS replaced,
            SUM(c.status = 'Rejected') AS rejected
     FROM products p
     LEFT JOIN warranties w ON w.product_id = p.product_id
     LEFT JOIN claims c ON c.warranty_id = w.warranty_id
     GROUP BY p.product_id, p.name
     ORDER BY p.name"
);

$page_title = "Reports";
$active_menu = "reports";
include "../includes/admin_header.php";
?>

<div class="page-title">
    <div>
        <h1>System Reports</h1>
        <p class="admin-subtitle">Warranty totals, expiry, claims by status, technician workload and product statistics</p>
    </div>
    <button type="button" class="btn admin-no-print" onclick="window.print()">Print Report</button>
</div>

<div class="grid-4">
    <div class="box">
        <p class="admin-stat-label">Total warranties</p>
        <p class="admin-stat-number"><?php echo count($warranties); ?></p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Active</p>
        <p class="admin-stat-number admin-text-green"><?php echo $count["Active"]; ?></p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Expiring Soon (30 days)</p>
        <p class="admin-stat-number admin-text-orange"><?php echo $count["Expiring Soon"]; ?></p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Expired</p>
        <p class="admin-stat-number admin-text-red"><?php echo $count["Expired"]; ?></p>
    </div>
</div>

<!-- Warranty expiry report -->
<div class="box">
    <h2>Warranty expiry report</h2>
    <p class="admin-small">Expiry date = purchase date + warranty months. Status: Active (&gt; 30 days left), Expiring Soon (0–30 days), Expired (date passed).</p>

    <div class="admin-toolbar admin-no-print" data-table="expiryTable">
        <div class="admin-search-box">
            <input type="text" class="admin-search" data-suggest="warranties" placeholder="Search by serial, customer or product" autocomplete="off">
            <div class="admin-suggest"></div>
        </div>

        <div>
            <label for="statusFilter">Status</label>
            <select id="statusFilter" data-col="7">
                <option value="">All</option>
                <option value="Active">Active</option>
                <option value="Expiring Soon">Expiring Soon</option>
                <option value="Expired">Expired</option>
            </select>
        </div>

        <div>
            <label for="expiryFrom">Expiry from</label>
            <input type="date" id="expiryFrom" data-col="5" data-range="from">
        </div>

        <div>
            <label for="expiryTo">Expiry to</label>
            <input type="date" id="expiryTo" data-col="5" data-range="to">
        </div>

        <button type="button" class="btn btn-gray" data-reset>Reset</button>
    </div>

    <div class="table-wrap">
        <table id="expiryTable">
            <thead>
                <tr>
                    <th>Serial No.</th>
                    <th>Customer</th>
                    <th>Product</th>
                    <th>Purchase Date</th>
                    <th>Warranty</th>
                    <th>Expiry Date</th>
                    <th>Days Left</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($warranties as $w): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($w["serial_number"]); ?></td>
                        <td><?php echo htmlspecialchars($w["customer_name"]); ?></td>
                        <td><?php echo htmlspecialchars($w["product_name"]); ?></td>
                        <td><?php echo show_date($w["purchase_date"]); ?></td>
                        <td><?php echo $w["warranty_months"]; ?> months</td>
                        <td data-date="<?php echo htmlspecialchars($w["expiry_date"]); ?>">
                            <?php echo show_date($w["expiry_date"]); ?>
                        </td>
                        <td>
                            <?php echo ($w["days"] < 0) ? abs($w["days"]) . " days ago" : $w["days"] . " days"; ?>
                        </td>
                        <td>
                            <span class="badge <?php echo warranty_badge($w["status"]); ?>">
                                <?php echo htmlspecialchars($w["status"]); ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-two-col">

    <!-- Claims by status -->
    <div class="box">
        <h2>Claims by status</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Status</th>
                        <th>Claims</th>
                        <th>Share</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($claim_count as $status => $number): ?>
                        <tr>
                            <td>
                                <span class="badge <?php echo claim_badge($status); ?>">
                                    <?php echo htmlspecialchars($status); ?>
                                </span>
                            </td>
                            <td><?php echo $number; ?></td>
                            <td>
                                <?php echo ($total_claims > 0) ? round($number / $total_claims * 100, 1) : 0; ?>%
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr>
                        <td><strong>Total</strong></td>
                        <td><strong><?php echo $total_claims; ?></strong></td>
                        <td><strong>100%</strong></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Technician workload -->
    <div class="box">
        <h2>Technician workload</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Technician</th>
                        <th>Open (Assigned)</th>
                        <th>Done</th>
                        <th>Total</th>
                    </tr>
                </thead>

                <tbody>
                    <?php while ($t = $technicians->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t["full_name"]); ?></td>
                            <td><?php echo (int) $t["assigned"]; ?></td>
                            <td><?php echo (int) $t["done"]; ?></td>
                            <td><?php echo (int) $t["assigned"] + (int) $t["done"]; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Product-wise service statistics -->
<div class="box">
    <h2>Product-wise service statistics</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Warranties</th>
                    <th>Claims</th>
                    <th>Repaired</th>
                    <th>Replaced</th>
                    <th>Rejected</th>
                    <th>Claim Rate</th>
                </tr>
            </thead>

            <tbody>
                <?php while ($p = $product_stats->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($p["name"]); ?></td>
                        <td><?php echo $p["warranties"]; ?></td>
                        <td><?php echo $p["claims"]; ?></td>
                        <td><?php echo (int) $p["repaired"]; ?></td>
                        <td><?php echo (int) $p["replaced"]; ?></td>
                        <td><?php echo (int) $p["rejected"]; ?></td>
                        <td>
                            <?php echo ($p["warranties"] > 0) ? round($p["claims"] / $p["warranties"] * 100, 1) : 0; ?>%
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include "../includes/admin_footer.php"; ?>
