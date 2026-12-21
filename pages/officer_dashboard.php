<?php
require "../includes/officer_check.php";
require_once "../includes/db.php";
require "../includes/functions.php";

// ---------- Numbers on the four cards ----------
$totalCustomers = $conn->query("SELECT COUNT(*) AS n FROM users WHERE role = 'customer'")->fetch_assoc()["n"];

$sql = "SELECT
            SUM(expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS active,
            SUM(expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS expiring,
            SUM(expiry_date < CURDATE()) AS expired
        FROM warranties";
$count = $conn->query($sql)->fetch_assoc();

// ---------- Which card was clicked? (?list=all / active / expiring / expired) ----------
$list = "";
if (isset($_GET["list"])) {
    $list = $_GET["list"];
}

$titles = array(
    "all"      => "All Customers",
    "active"   => "Active Warranty",
    "expiring" => "Expiring Soon (next 30 days)",
    "expired"  => "Expired Warranty"
);

$listRows = null;
if ($list === "all") {
    $sql = "SELECT user_id AS id, full_name AS name, phone, email, address,
                   (SELECT COUNT(*) FROM warranties WHERE customer_id = users.user_id) AS total
            FROM users WHERE role = 'customer' ORDER BY user_id";
    $listRows = $conn->query($sql);
} elseif ($list === "active" || $list === "expiring" || $list === "expired") {
    // fixed text chosen by us, nothing from the visitor goes into the SQL
    if ($list === "active") {
        $where = "warranties.expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } elseif ($list === "expiring") {
        $where = "warranties.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
    } else {
        $where = "warranties.expiry_date < CURDATE()";
    }
    $sql = "SELECT users.user_id AS id, users.full_name AS name, users.phone, products.name AS product, warranties.serial_number AS serial_no,
                   warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
            FROM warranties
            JOIN users ON users.user_id = warranties.customer_id
            JOIN products ON products.product_id = warranties.product_id
            WHERE $where
            ORDER BY warranties.expiry_date";
    $listRows = $conn->query($sql);
}

// ---------- Recent registrations (newest first, 3 rows) ----------
$sql = "SELECT users.full_name AS customer, products.name AS product, warranties.serial_number AS serial_no,
               warranties.purchase_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
        FROM warranties
        JOIN users ON users.user_id = warranties.customer_id
        JOIN products ON products.product_id = warranties.product_id
        ORDER BY warranties.warranty_id DESC
        LIMIT 3";
$recent = $conn->query($sql);

// message saved in the session by the Register page (shown once, then removed)
$flash = "";
if (isset($_SESSION["flash"])) {
    $flash = $_SESSION["flash"];
    unset($_SESSION["flash"]);
}

$pageTitle = "Officer Dashboard";
$active = "officer_dashboard.php";
require "../includes/officer_top.php";
?>

      <div class="page-title">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"] ?? "Officer"); ?>!</h1>
      </div>

      <?php if ($flash !== ""): ?>
        <p class="officer-note"><?php echo htmlspecialchars($flash); ?></p>
      <?php endif; ?>

      <h2>Dashboard Overview</h2>
      <div class="grid-4">
        <a href="officer_dashboard.php?list=all#details" class="officer-card">
          <div class="officer-stat">
            <strong><?php echo $totalCustomers; ?></strong>
            <span>Total Customers</span>
          </div>
        </a>
        <a href="officer_dashboard.php?list=active#details" class="officer-card">
          <div class="officer-stat officer-stat-green">
            <strong><?php echo (int)$count["active"]; ?></strong>
            <span>Active Warranty</span>
          </div>
        </a>
        <a href="officer_dashboard.php?list=expiring#details" class="officer-card">
          <div class="officer-stat officer-stat-yellow">
            <strong><?php echo (int)$count["expiring"]; ?></strong>
            <span>Expiring Soon</span>
          </div>
        </a>
        <a href="officer_dashboard.php?list=expired#details" class="officer-card">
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
          <a href="officer_dashboard.php" class="btn btn-gray btn-small">Close</a>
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

<?php require "../includes/officer_bottom.php"; ?>
