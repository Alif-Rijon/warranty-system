<?php
require "../includes/officer_check.php";
require_once "../includes/db.php";

// ---------- Table 1: warranties by product ----------
$sql = "SELECT products.name,
               COUNT(warranties.warranty_id) AS total,
               COALESCE(SUM(warranties.expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)), 0) AS active,
               COALESCE(SUM(warranties.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)), 0) AS expiring,
               COALESCE(SUM(warranties.expiry_date < CURDATE()), 0) AS expired
        FROM products
        LEFT JOIN warranties ON warranties.product_id = products.product_id
        GROUP BY products.product_id, products.name
        ORDER BY products.product_id";
$byProduct = $conn->query($sql);

$sumTotal = 0;
$sumActive = 0;
$sumExpiring = 0;
$sumExpired = 0;

// ---------- Table 2: registrations in the last 6 months (by purchase date) ----------
$productNames = array();
$result = $conn->query("SELECT name FROM products ORDER BY product_id");
while ($row = $result->fetch_assoc()) {
    $productNames[] = $row["name"];
}

$months = array();
for ($i = 0; $i < 6; $i++) {
    $month = date("Y-m", strtotime("-" . $i . " months", strtotime(date("Y-m-01"))));   // example: 2026-12

    $counts = array();
    foreach ($productNames as $name) {
        $counts[$name] = 0;
    }

    $stmt = $conn->prepare("SELECT products.name, COUNT(*) AS n
                            FROM warranties JOIN products ON products.product_id = warranties.product_id
                            WHERE DATE_FORMAT(warranties.purchase_date, '%Y-%m') = ?
                            GROUP BY products.name");
    $stmt->bind_param("s", $month);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $counts[$row["name"]] = $row["n"];
    }
    $stmt->close();

    $months[$month] = $counts;
}

$pageTitle = "Sales Report";
$active = "officer_sales_report.php";
require "../includes/officer_top.php";
?>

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

<?php require "../includes/officer_bottom.php"; ?>
