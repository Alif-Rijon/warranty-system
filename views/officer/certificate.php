<?php require __DIR__ . "/../layouts/officer_top.php"; ?>

      <div class="page-title">
        <h1>Warranty Certificate</h1>
      </div>

      <div class="box no-print">
        <form action="index.php" method="GET" class="officer-toolbar" onsubmit="return validateSerialSearch();" novalidate>
          <input type="hidden" name="page" value="officer_certificate">
          <input type="text" id="serial" name="serial" value="<?php echo htmlspecialchars($serial); ?>" placeholder="Enter serial number (e.g. LAP001)">
          <button type="submit" class="btn">Search</button>
        </form>
        <span class="officer-error" id="serialError"><?php if (isset($_GET["serial"]) && $serial === "") { echo "Type a serial number first."; } ?></span>
        <?php if ($lastSerial !== "" && $lastSerial !== $serial): ?>
          <p class="officer-msg">Last searched: <a href="index.php?page=officer_certificate&serial=<?php echo urlencode($lastSerial); ?>"><?php echo htmlspecialchars($lastSerial); ?></a></p>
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

<?php require __DIR__ . "/../layouts/officer_bottom.php"; ?>
