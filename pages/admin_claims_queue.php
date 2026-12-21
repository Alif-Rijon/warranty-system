<?php
// Claims queue management
require_once "../includes/auth.php";
require_login("admin");
require_once "../includes/db.php";
require_once "../includes/functions.php";

// Load claims with customer, product and technician details
$claims = $conn->query(
    "SELECT c.claim_id, c.claim_date, c.problem_description, c.status, c.assigned_technician_id,
            cu.full_name AS customer_name,
            p.name AS product_name,
            w.serial_number,
            t.full_name AS technician_name
     FROM claims c
     JOIN warranties w ON w.warranty_id = c.warranty_id
     JOIN products p ON p.product_id = w.product_id
     JOIN users cu ON cu.user_id = c.customer_id
     LEFT JOIN users t ON t.user_id = c.assigned_technician_id
     ORDER BY c.claim_id DESC"
)->fetch_all(MYSQLI_ASSOC);

// Load active technicians
$technicians = $conn->query(
    "SELECT user_id, full_name FROM users
     WHERE role = 'technician' AND account_status = 'active'
     ORDER BY full_name"
)->fetch_all(MYSQLI_ASSOC);

// Calculate claim counts
$pending = 0;
$unassigned = 0;
$in_service = 0;

foreach ($claims as $c) {
    if ($c["status"] == "Pending") {
        $pending++;

        if ($c["assigned_technician_id"] === null) {
            $unassigned++;
        }
    }

    if ($c["status"] == "In Service") {
        $in_service++;
    }
}

$page_title = "Claims Queue";
$active_menu = "claims";
include "../includes/admin_header.php";
?>

<div class="page-title">
    <div>
        <h1>Claims Queue</h1>
        <p class="admin-subtitle">Review customer claims and assign each one to a technician</p>
    </div>
</div>

<div class="grid-4">
    <div class="box">
        <p class="admin-stat-label">Pending claims</p>
        <p class="admin-stat-number admin-text-orange"><?php echo $pending; ?></p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Not assigned yet</p>
        <p class="admin-stat-number admin-text-red"><?php echo $unassigned; ?></p>
    </div>

    <div class="box">
        <p class="admin-stat-label">In service</p>
        <p class="admin-stat-number"><?php echo $in_service; ?></p>
    </div>

    <div class="box">
        <p class="admin-stat-label">Technicians</p>
        <p class="admin-stat-number"><?php echo count($technicians); ?></p>
    </div>
</div>

<div class="box">
    <h2>All claims</h2>

    <div class="admin-toolbar" data-table="claimsTable">
        <div class="admin-search-box">
            <input type="text" class="admin-search" data-suggest="claims"
                   placeholder="Search by claim ID, customer, product or serial"
                   autocomplete="off">
            <div class="admin-suggest"></div>
        </div>

        <select data-col="5">
            <option value="">All status</option>
            <option value="Pending">Pending</option>
            <option value="In Service">In Service</option>
            <option value="Repaired">Repaired</option>
            <option value="Replaced">Replaced</option>
            <option value="Rejected">Rejected</option>
            <option value="Delivered">Delivered</option>
        </select>

        <select data-col="6">
            <option value="">All technicians</option>
            <option value="Not assigned">Not assigned</option>

            <?php foreach ($technicians as $t): ?>
                <option value="<?php echo htmlspecialchars($t["full_name"]); ?>">
                    <?php echo htmlspecialchars($t["full_name"]); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="table-wrap">
        <table id="claimsTable">
            <thead>
                <tr>
                    <th>Claim ID</th>
                    <th>Customer</th>
                    <th>Product / Serial</th>
                    <th>Claim Date</th>
                    <th>Problem</th>
                    <th>Status</th>
                    <th>Assigned To</th>
                    <th>Assign Technician</th>
                </tr>
            </thead>

            <tbody>
                <?php foreach ($claims as $c): ?>
                    <tr>
                        <td>CLM-<?php echo $c["claim_id"]; ?></td>

                        <td><?php echo htmlspecialchars($c["customer_name"]); ?></td>

                        <td>
                            <?php echo htmlspecialchars($c["product_name"]); ?><br>
                            <span class="admin-small">
                                <?php echo htmlspecialchars($c["serial_number"]); ?>
                            </span>
                        </td>

                        <td><?php echo show_date($c["claim_date"]); ?></td>

                        <td><?php echo htmlspecialchars($c["problem_description"]); ?></td>

                        <td>
                            <span class="badge <?php echo claim_badge($c["status"]); ?>">
                                <?php echo htmlspecialchars($c["status"]); ?>
                            </span>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($c["technician_name"] ?? "Not assigned"); ?>
                        </td>

                        <td class="admin-actions">
                            <?php if ($c["status"] == "Pending"): ?>
                                <form action="admin_claims_process.php" method="POST">
                                    <input type="hidden" name="claim_id"
                                           value="<?php echo $c["claim_id"]; ?>">

                                    <select name="technician_id"
                                            aria-label="Technician for CLM-<?php echo $c["claim_id"]; ?>">
                                        <option value="">-- Technician --</option>

                                        <?php foreach ($technicians as $t): ?>
                                            <option value="<?php echo $t["user_id"]; ?>"
                                                <?php if ($c["assigned_technician_id"] == $t["user_id"]) echo "selected"; ?>>
                                                <?php echo htmlspecialchars($t["full_name"]); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit" class="btn btn-small">
                                        <?php echo ($c["assigned_technician_id"] === null) ? "Assign" : "Reassign"; ?>
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="admin-small">Already in progress / closed</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="form-note">
        Only Pending claims can be assigned. The technician then moves the claim to In Service.
    </p>
</div>

<?php include "../includes/admin_footer.php"; ?>