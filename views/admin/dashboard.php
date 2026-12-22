<?php require __DIR__ . "/../layouts/admin_header.php"; ?>

<!-- Dashboard title and reports link -->
<div class="page-title">
    <div>
        <h1>Administrator Dashboard</h1>
        <p class="admin-subtitle">System-wide overview of users, warranties and claims</p>
    </div>
    <a href="index.php?page=admin_reports" class="btn">View Reports</a>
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
    <a href="index.php?page=admin_users" class="btn">Create Staff Account</a>
    <a href="index.php?page=admin_products" class="btn">Add Product</a>
    <a href="index.php?page=admin_claims_queue" class="btn">Assign Claims</a>
    <a href="index.php?page=admin_reports" class="btn btn-gray">Print Reports</a>
</div>

<?php require __DIR__ . "/../layouts/admin_footer.php"; ?>
