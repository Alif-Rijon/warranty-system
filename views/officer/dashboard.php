<?php require __DIR__ . "/../layouts/officer_top.php"; ?>

      <div class="page-title">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"] ?? "Officer"); ?>!</h1>
      </div>

      <?php if ($flash !== ""): ?>
        <p class="officer-note"><?php echo htmlspecialchars($flash); ?></p>
      <?php endif; ?>

      <h2>Dashboard Overview</h2>
      <div class="grid-4">
        <a href="index.php?page=officer_dashboard&list=all#details" class="officer-card">
          <div class="officer-stat">
            <strong><?php echo $totalCustomers; ?></strong>
            <span>Total Customers</span>
          </div>
        </a>
        <a href="index.php?page=officer_dashboard&list=active#details" class="officer-card">
          <div class="officer-stat officer-stat-green">
            <strong><?php echo (int)$count["active"]; ?></strong>
            <span>Active Warranty</span>
          </div>
        </a>
        <a href="index.php?page=officer_dashboard&list=expiring#details" class="officer-card">
          <div class="officer-stat officer-stat-yellow">
            <strong><?php echo (int)$count["expiring"]; ?></strong>
            <span>Expiring Soon</span>
          </div>
        </a>
        <a href="index.php?page=officer_dashboard&list=expired#details" class="officer-card">
          <div class="officer-stat officer-stat-red">
            <strong><?php echo (int)$count["expired"]; ?></strong>
            <span>Expired Warranty</span>
          </div>
        </a>
      </div>

      <?php if ($listRows !== null): ?>
      <!-- Details list (opens when a card is clicked) -->
      <div class="box" id="details">
        <div class="officer-head">
          <h2><?php echo $titles[$list]; ?> (<?php echo $listRows->num_rows; ?>)</h2>
          <a href="index.php?page=officer_dashboard" class="btn btn-gray btn-small">Close</a>
        </div>
        <div class="table-wrap officer-scroll">
          <table>
            <?php if ($list === "all"): ?>
            <thead>
              <tr><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Warranties</th></tr>
            </thead>
            <tbody>
              <?php while ($row = $listRows->fetch_assoc()): ?>
              <tr>
                <td><?php echo customerCode($row["id"]); ?></td>
                <td><?php echo htmlspecialchars($row["name"]); ?></td>
                <td><?php echo htmlspecialchars($row["phone"]); ?></td>
                <td><?php echo htmlspecialchars($row["email"]); ?></td>
                <td><?php echo htmlspecialchars($row["address"]); ?></td>
                <td><?php echo $row["total"]; ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
            <?php else: ?>
            <thead>
              <tr><th>ID</th><th>Customer</th><th>Phone</th><th>Product</th><th>Serial Number</th><th>Expiry Date</th><th>Days</th><th>Status</th></tr>
            </thead>
            <tbody>
              <?php while ($row = $listRows->fetch_assoc()): ?>
              <tr>
                <td><?php echo customerCode($row["id"]); ?></td>
                <td><?php echo htmlspecialchars($row["name"]); ?></td>
                <td><?php echo htmlspecialchars($row["phone"]); ?></td>
                <td><?php echo htmlspecialchars($row["product"]); ?></td>
                <td><?php echo htmlspecialchars($row["serial_no"]); ?></td>
                <td><?php echo $row["expiry_date"]; ?></td>
                <td><?php echo daysText($row["days_left"]); ?></td>
                <td><span class="badge <?php echo statusClass($row["days_left"]); ?>"><?php echo statusText($row["days_left"]); ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
            <?php endif; ?>
          </table>
        </div>
      </div>
      <?php endif; ?>

      <div class="box">
        <h2>Recent Warranty Registrations</h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Customer</th>
                <th>Product</th>
                <th>Serial Number</th>
                <th>Date</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $recent->fetch_assoc()): ?>
              <tr>
                <td><?php echo htmlspecialchars($row["customer"]); ?></td>
                <td><?php echo htmlspecialchars($row["product"]); ?></td>
                <td><?php echo htmlspecialchars($row["serial_no"]); ?></td>
                <td><?php echo $row["purchase_date"]; ?></td>
                <td><span class="badge <?php echo statusClass($row["days_left"]); ?>"><?php echo statusText($row["days_left"]); ?></span></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>

<?php require __DIR__ . "/../layouts/officer_bottom.php"; ?>
