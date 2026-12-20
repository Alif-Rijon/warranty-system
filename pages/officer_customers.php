<?php
require "../includes/officer_check.php";
require_once "../includes/db.php";
require "../includes/functions.php";

// ---------- Search (?q=...) ----------
$q = "";
if (isset($_GET["q"])) {
    $q = trim($_GET["q"]);
}

$found = array();
if ($q !== "") {
    $like = "%" . $q . "%";
    $sql = "SELECT user_id AS id, full_name AS name, phone, email, address FROM users
            WHERE role = 'customer'
              AND (CONCAT('C-', LPAD(user_id, 3, '0')) LIKE ? OR full_name LIKE ? OR phone LIKE ? OR email LIKE ?)
            ORDER BY user_id LIMIT 5";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssss", $like, $like, $like, $like);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $found[] = $row;
    }
    $stmt->close();
}

// ---------- First 10 customers for the table ----------
$sql = "SELECT users.user_id AS id, users.full_name AS name, users.phone, users.email, users.address,
               (SELECT COUNT(*) FROM warranties WHERE customer_id = users.user_id) AS total
        FROM users WHERE role = 'customer' ORDER BY user_id LIMIT 10";
$customers = $conn->query($sql);

$pageTitle = "Customers";
$active = "officer_customers.php";
require "../includes/officer_top.php";
?>

      <div class="page-title">
        <h1>Customers</h1>
      </div>

      <div class="box">
        <form method="GET" class="officer-toolbar">
          <input type="text" name="q" value="<?php echo htmlspecialchars($q); ?>" placeholder="Search by name, phone, email or ID">
          <button type="submit" class="btn">Search</button>
        </form>

        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Phone</th>
                <th>Email</th>
                <th>Address</th>
                <th>Warranties</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $customers->fetch_assoc()): ?>
              <tr>
                <td><?php echo customerCode($row["id"]); ?></td>
                <td><?php echo htmlspecialchars($row["name"]); ?></td>
                <td><?php echo htmlspecialchars($row["phone"]); ?></td>
                <td><?php echo htmlspecialchars($row["email"]); ?></td>
                <td><?php echo htmlspecialchars($row["address"]); ?></td>
                <td><?php echo $row["total"]; ?></td>
                <td><a href="officer_register_warranty.php?customer=<?php echo $row["id"]; ?>" class="btn btn-small">Register Warranty</a></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>

        <p class="officer-link">Showing the first 10 customers. Use the search box to find any customer. Customers create their own account. Use "Register Warranty" to link a purchase to a customer.</p>
      </div>

      <!-- Search result -->
      <?php if ($q !== "" && count($found) === 0): ?>
        <div class="box officer-gap-top"><p>No customer found.</p></div>
      <?php endif; ?>

      <?php foreach ($found as $c): ?>
        <?php
          // warranties of this customer
          $stmt = $conn->prepare("SELECT warranties.serial_number AS serial_no, products.name AS product, warranties.purchase_date,
                                         warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
                                  FROM warranties JOIN products ON products.product_id = warranties.product_id
                                  WHERE warranties.customer_id = ? ORDER BY warranties.expiry_date");
          $stmt->bind_param("i", $c["id"]);
          $stmt->execute();
          $warranties = $stmt->get_result();
        ?>
        <div class="box officer-gap-top">
          <h2>Customer Details: <?php echo htmlspecialchars($c["name"]); ?></h2>
          <dl class="officer-detail">
            <dt>Customer ID</dt>
            <dd><?php echo customerCode($c["id"]); ?></dd>
            <dt>Name</dt>
            <dd><?php echo htmlspecialchars($c["name"]); ?></dd>
            <dt>Phone</dt>
            <dd><?php echo htmlspecialchars($c["phone"]); ?></dd>
            <dt>Email</dt>
            <dd><?php echo htmlspecialchars($c["email"]); ?></dd>
            <dt>Address</dt>
            <dd><?php echo htmlspecialchars($c["address"]); ?></dd>
            <dt>Warranties</dt>
            <dd><?php echo $warranties->num_rows; ?></dd>
          </dl>

          <?php if ($warranties->num_rows > 0): ?>
          <div class="table-wrap officer-gap">
            <table>
              <thead>
                <tr><th>Serial Number</th><th>Product</th><th>Purchase Date</th><th>Expiry Date</th><th>Status</th></tr>
              </thead>
              <tbody>
                <?php while ($w = $warranties->fetch_assoc()): ?>
                <tr>
                  <td><?php echo htmlspecialchars($w["serial_no"]); ?></td>
                  <td><?php echo htmlspecialchars($w["product"]); ?></td>
                  <td><?php echo $w["purchase_date"]; ?></td>
                  <td><?php echo $w["expiry_date"]; ?></td>
                  <td><?php echo statusBadge($w["days_left"]); ?></td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          </div>
          <?php endif; ?>
          <?php $stmt->close(); ?>
        </div>
      <?php endforeach; ?>

<?php require "../includes/officer_bottom.php"; ?>
