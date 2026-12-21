<?php
require "../includes/officer_check.php";
require_once "../includes/db.php";
require "../includes/functions.php";

// ---------- Search by serial number (?serial=LAP001) ----------
$serial = "";
$w = null;
$lastSerial = "";   // the serial searched last time (saved in a cookie)
if (isset($_COOKIE["last_serial"])) {
    $lastSerial = $_COOKIE["last_serial"];
}

if (isset($_GET["serial"])) {
    $serial = strtoupper(trim($_GET["serial"]));

    if ($serial !== "") {
        $sql = "SELECT warranties.serial_number AS serial_no, warranties.invoice_no, warranties.purchase_date, warranties.warranty_months,
                       warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left,
                       products.name AS product, users.user_id AS customer_id, users.full_name AS customer, users.phone
                FROM warranties
                JOIN products ON products.product_id = warranties.product_id
                JOIN users ON users.user_id = warranties.customer_id
                WHERE warranties.serial_number = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $serial);
        $stmt->execute();
        $w = $stmt->get_result()->fetch_assoc();   // null if not found
        $stmt->close();

        // remember this serial for 7 days (cookie). Must be before any HTML is printed.
        setcookie("last_serial", $serial, time() + 7 * 24 * 60 * 60, "/");
    }
}

$pageTitle = "Warranty Certificate";
$active = "officer_certificate.php";
require "../includes/officer_top.php";
?>

      <div class="page-title">
        <h1>Warranty Certificate</h1>
      </div>

      <div class="box no-print">
        <form method="GET" class="officer-toolbar" onsubmit="return validateSerialSearch();" novalidate>
          <input type="text" id="serial" name="serial" value="<?php echo htmlspecialchars($serial); ?>" placeholder="Enter serial number (e.g. LAP001)">
          <button type="submit" class="btn">Search</button>
        </form>
        <span class="officer-error" id="serialError"><?php if (isset($_GET["serial"]) && $serial === "") { echo "Type a serial number first."; } ?></span>
        <?php if ($lastSerial !== "" && $lastSerial !== $serial): ?>
          <p class="officer-msg">Last searched: <a href="officer_certificate.php?serial=<?php echo urlencode($lastSerial); ?>"><?php echo htmlspecialchars($lastSerial); ?></a></p>
        <?php endif; ?>
        <?php if ($serial !== "" && $w === null): ?>
          <p class="officer-msg">Warranty Not Found!</p>
        <?php endif; ?>
      </div>

      <?php if ($w !== null): ?>
      <div class="box officer-certificate">
        <h2>Warranty Certificate</h2>
        <dl class="officer-detail">
          <dt>Serial Number</dt>
          <dd><?php echo htmlspecialchars($w["serial_no"]); ?></dd>
          <dt>Product</dt>
          <dd><?php echo htmlspecialchars($w["product"]); ?></dd>
          <dt>Invoice No.</dt>
          <dd><?php echo htmlspecialchars($w["invoice_no"]); ?></dd>
          <dt>Customer</dt>
          <dd><?php echo htmlspecialchars($w["customer"]); ?> (<?php echo customerCode($w["customer_id"]); ?>)</dd>
          <dt>Phone</dt>
          <dd><?php echo htmlspecialchars($w["phone"]); ?></dd>
          <dt>Purchase Date</dt>
          <dd><?php echo $w["purchase_date"]; ?></dd>
          <dt>Warranty Period</dt>
          <dd><?php echo $w["warranty_months"]; ?> months</dd>
          <dt>Expiry Date</dt>
          <dd><?php echo $w["expiry_date"]; ?></dd>
          <dt>Status</dt>
          <dd><span class="badge <?php echo statusClass($w["days_left"]); ?>"><?php echo statusText($w["days_left"]); ?></span> <?php echo daysText($w["days_left"]); ?></dd>
        </dl>
        <p class="officer-link no-print"><button type="button" class="btn" onclick="window.print()">Print Certificate</button></p>
      </div>
      <?php endif; ?>

<?php require "../includes/officer_bottom.php"; ?>
