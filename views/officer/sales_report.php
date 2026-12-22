<?php require __DIR__ . "/../layouts/officer_top.php"; ?>

      <div class="page-title">
        <h1>Sales Report</h1>
      </div>

      <div class="box">
        <h2>Warranties by Product</h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Product</th>
                <th>Registered</th>
                <th>Active</th>
                <th>Expiring Soon</th>
                <th>Expired</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $byProduct->fetch_assoc()): ?>
              <?php
                $sumTotal += $row["total"];
                $sumActive += $row["active"];
                $sumExpiring += $row["expiring"];
                $sumExpired += $row["expired"];
              ?>
              <tr>
                <td><?php echo htmlspecialchars($row["name"]); ?></td>
                <td><?php echo $row["total"]; ?></td>
                <td><?php echo $row["active"]; ?></td>
                <td><?php echo $row["expiring"]; ?></td>
                <td><?php echo $row["expired"]; ?></td>
              </tr>
              <?php endwhile; ?>
              <tr>
                <td><b>Total</b></td>
                <td><b><?php echo $sumTotal; ?></b></td>
                <td><b><?php echo $sumActive; ?></b></td>
                <td><b><?php echo $sumExpiring; ?></b></td>
                <td><b><?php echo $sumExpired; ?></b></td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="box">
        <h2>Registrations in the Last 6 Months</h2>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Month</th>
                <?php foreach ($productNames as $name): ?>
                  <th><?php echo htmlspecialchars($name); ?></th>
                <?php endforeach; ?>
                <th>Total</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($months as $month => $counts): ?>
              <tr>
                <td><?php echo $month; ?></td>
                <?php foreach ($counts as $n): ?>
                  <td><?php echo $n; ?></td>
                <?php endforeach; ?>
                <td><b><?php echo array_sum($counts); ?></b></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

<?php require __DIR__ . "/../layouts/officer_bottom.php"; ?>
