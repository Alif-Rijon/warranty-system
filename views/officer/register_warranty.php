<?php require __DIR__ . "/../layouts/officer_top.php"; ?>

      <div class="page-title">
        <h1>Register Warranty</h1>
      </div>

      <div class="box officer-form">

        <form method="POST" novalidate onsubmit="return validateWarrantyForm();">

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
            <span class="officer-error" id="customerError"><?php if (isset($errors["customer"])) { echo $errors["customer"]; } ?></span>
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
            <span class="officer-error" id="productError"><?php if (isset($errors["product"])) { echo $errors["product"]; } ?></span>
          </div>

          <div class="form-row">
            <label for="serial_no">Serial Number</label>
            <input type="text" id="serial_no" name="serial_no" value="<?php echo htmlspecialchars($serialNo); ?>" placeholder="e.g. LAP006" onblur="checkSerial()">
            <span id="serialCheck"></span>
            <span class="officer-error" id="serial_noError"><?php if (isset($errors["serial_no"])) { echo $errors["serial_no"]; } ?></span>
          </div>

          <div class="form-row">
            <label for="invoice_no">Invoice No.</label>
            <input type="text" id="invoice_no" name="invoice_no" value="<?php echo htmlspecialchars($invoiceNo); ?>" placeholder="e.g. INV-2026-0501">
            <span class="officer-error" id="invoice_noError"><?php if (isset($errors["invoice_no"])) { echo $errors["invoice_no"]; } ?></span>
          </div>

          <div class="form-row">
            <label for="purchase_date">Purchase Date</label>
            <input type="date" id="purchase_date" name="purchase_date" value="<?php echo htmlspecialchars($purchaseDate); ?>">
            <span class="officer-error" id="purchase_dateError"><?php if (isset($errors["purchase_date"])) { echo $errors["purchase_date"]; } ?></span>
          </div>

          <div class="form-row">
            <label for="months">Warranty Months</label>
            <input type="number" id="months" name="months" value="<?php echo htmlspecialchars($months); ?>" placeholder="Filled from the product">
            <p class="form-note">Filled from the product. You can change it. The expiry date is calculated when you save.</p>
            <span class="officer-error" id="monthsError"><?php if (isset($errors["months"])) { echo $errors["months"]; } ?></span>
          </div>

          <button type="submit" class="btn">Save Warranty</button>
          <a href="index.php?page=officer_dashboard" class="btn btn-gray">Cancel</a>

        </form>
      </div>

<?php require __DIR__ . "/../layouts/officer_bottom.php"; ?>
