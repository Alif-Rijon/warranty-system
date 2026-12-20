<?php
require "../includes/officer_check.php";
require_once "../includes/db.php";
require "../includes/functions.php";

// ---------- Lists for the two drop-downs ----------
$customers = $conn->query("SELECT user_id AS id, full_name AS name FROM users WHERE role = 'customer' ORDER BY user_id");
$products = $conn->query("SELECT product_id AS id, name, default_warranty_months AS warranty_months FROM products ORDER BY product_id");

// ---------- Form values (empty at first) ----------
$customerId = "";
$productId = "";
$serialNo = "";
$invoiceNo = "";
$purchaseDate = "";
$months = "";
$errors = array();

// Opened from the Customers page: ?customer=5 selects that customer
if (isset($_GET["customer"])) {
    $customerId = $_GET["customer"];
}

// ---------- The form was submitted ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $customerId   = trim($_POST["customer"]);
    $productId    = trim($_POST["product"]);
    $serialNo     = strtoupper(trim($_POST["serial_no"]));
    $invoiceNo    = trim($_POST["invoice_no"]);
    $purchaseDate = trim($_POST["purchase_date"]);
    $months       = trim($_POST["months"]);

    // Customer
    if ($customerId === "") {
        $errors["customer"] = "Please select a customer.";
    } else {
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'customer'");
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $errors["customer"] = "This customer does not exist.";
        }
        $stmt->close();
    }

    // Product
    if ($productId === "") {
        $errors["product"] = "Please select a product.";
    } else {
        $stmt = $conn->prepare("SELECT product_id FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        if ($stmt->get_result()->num_rows === 0) {
            $errors["product"] = "This product does not exist.";
        }
        $stmt->close();
    }

    // Serial number (must be new)
    if ($serialNo === "") {
        $errors["serial_no"] = "Serial number is required.";
    } elseif (!preg_match("/^[A-Z0-9-]+$/", $serialNo)) {
        $errors["serial_no"] = "Use only letters, numbers and dash.";
    } else {
        $stmt = $conn->prepare("SELECT warranty_id FROM warranties WHERE serial_number = ?");
        $stmt->bind_param("s", $serialNo);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors["serial_no"] = "This serial number is already registered.";
        }
        $stmt->close();
    }

    // Invoice
    if ($invoiceNo === "") {
        $errors["invoice_no"] = "Invoice number is required.";
    }

    // Purchase date
    if ($purchaseDate === "") {
        $errors["purchase_date"] = "Purchase date is required.";
    } elseif (strtotime($purchaseDate) === false) {
        $errors["purchase_date"] = "Enter a valid date.";
    } elseif ($purchaseDate > date("Y-m-d")) {
        $errors["purchase_date"] = "Purchase date cannot be in the future.";
    }

    // Warranty months
    if ($months === "") {
        $errors["months"] = "Warranty months is required.";
    } elseif (filter_var($months, FILTER_VALIDATE_INT) === false || $months < 1 || $months > 120) {
        $errors["months"] = "Enter a whole number from 1 to 120.";
    }

    // No errors: save, then go to the dashboard (Post / Redirect / Get)
    if (count($errors) === 0) {
        $sql = "INSERT INTO warranties
                    (serial_number, product_id, customer_id, invoice_no, purchase_date, warranty_months, expiry_date, created_by)
                VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(?, INTERVAL ? MONTH), ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("siissisii", $serialNo, $productId, $customerId, $invoiceNo, $purchaseDate,
                          $months, $purchaseDate, $months, $_SESSION["user_id"]);
        $stmt->execute();
        $stmt->close();

        header("Location: officer_dashboard.php?saved=1");
        exit;
    }
}

$pageTitle = "Register Warranty";
$active = "officer_register_warranty.php";
require "../includes/officer_top.php";
?>

      <div class="page-title">
        <h1>Register Warranty</h1>
      </div>

      <div class="box officer-form">

        <form method="POST" novalidate>

          <div class="form-row">
            <label for="customer">Customer</label>
            <select id="customer" name="customer">
              <option value="">-- Select customer --</option>
              <?php while ($row = $customers->fetch_assoc()): ?>
                <option value="<?php echo $row["id"]; ?>" <?php if ($customerId == $row["id"]) { echo "selected"; } ?>>
                  <?php echo customerCode($row["id"]) . " | " . htmlspecialchars($row["name"]); ?>
                </option>
              <?php endwhile; ?>
            </select>
            <?php if (isset($errors["customer"])): ?><span class="officer-error"><?php echo $errors["customer"]; ?></span><?php endif; ?>
          </div>

          <div class="form-row">
            <label for="product">Product</label>
            <select id="product" name="product" onchange="fillMonths()">
              <option value="">-- Select product --</option>
              <?php while ($row = $products->fetch_assoc()): ?>
                <option value="<?php echo $row["id"]; ?>" data-months="<?php echo $row["warranty_months"]; ?>" <?php if ($productId == $row["id"]) { echo "selected"; } ?>>
                  <?php echo htmlspecialchars($row["name"]); ?>
                </option>
              <?php endwhile; ?>
            </select>
            <?php if (isset($errors["product"])): ?><span class="officer-error"><?php echo $errors["product"]; ?></span><?php endif; ?>
          </div>

          <div class="form-row">
            <label for="serial_no">Serial Number</label>
            <input type="text" id="serial_no" name="serial_no" value="<?php echo htmlspecialchars($serialNo); ?>" placeholder="e.g. LAP006">
            <?php if (isset($errors["serial_no"])): ?><span class="officer-error"><?php echo $errors["serial_no"]; ?></span><?php endif; ?>
          </div>

          <div class="form-row">
            <label for="invoice_no">Invoice No.</label>
            <input type="text" id="invoice_no" name="invoice_no" value="<?php echo htmlspecialchars($invoiceNo); ?>" placeholder="e.g. INV-2026-0501">
            <?php if (isset($errors["invoice_no"])): ?><span class="officer-error"><?php echo $errors["invoice_no"]; ?></span><?php endif; ?>
          </div>

          <div class="form-row">
            <label for="purchase_date">Purchase Date</label>
            <input type="date" id="purchase_date" name="purchase_date" value="<?php echo htmlspecialchars($purchaseDate); ?>">
            <?php if (isset($errors["purchase_date"])): ?><span class="officer-error"><?php echo $errors["purchase_date"]; ?></span><?php endif; ?>
          </div>

          <div class="form-row">
            <label for="months">Warranty Months</label>
            <input type="number" id="months" name="months" value="<?php echo htmlspecialchars($months); ?>" placeholder="Filled from the product">
            <p class="form-note">Filled from the product. You can change it. The expiry date is calculated when you save.</p>
            <?php if (isset($errors["months"])): ?><span class="officer-error"><?php echo $errors["months"]; ?></span><?php endif; ?>
          </div>

          <button type="submit" class="btn">Save Warranty</button>
          <a href="officer_dashboard.php" class="btn btn-gray">Cancel</a>

        </form>
      </div>

      <script>
        // When a product is chosen, fill the warranty months
        function fillMonths() {
          let select = document.getElementById("product");
          let option = select.options[select.selectedIndex];
          if (select.value !== "") {
            document.getElementById("months").value = option.getAttribute("data-months");
          }
        }
      </script>

<?php require "../includes/officer_bottom.php"; ?>
