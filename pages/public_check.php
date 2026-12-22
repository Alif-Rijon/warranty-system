<?php
/** Public warranty lookup. No session login required; no private customer info. */
require_once __DIR__ . '/customer_common.php';
require_once __DIR__ . '/../includes/db.php';

$serialInput = $_GET['serial'] ?? '';
$serial = is_string($serialInput) ? strtoupper(trim($serialInput)) : '';
$result = null;
$error = '';

if (array_key_exists('serial', $_GET)) {
    if (strlen($serial) < 3 || strlen($serial) > 50) {
        $error = 'Enter a valid product serial number (3–50 characters).';
    } else {
        $stmt = $conn->prepare(
            'SELECT p.name AS product, p.brand, p.model, w.purchase_date, w.expiry_date
             FROM warranties w JOIN products p ON p.product_id = w.product_id
             WHERE UPPER(w.serial_number) = ? LIMIT 1'
        );
        $stmt->bind_param('s', $serial);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$result) $error = 'No matching warranty found. Check the serial number and try again.';
    }
}

customer_page_start('Public Warranty Check');
?>
<section class="box customer-public-card">
  <h1>Check your warranty</h1>
  <p class="customer-intro">Enter the product serial number to view limited coverage information. No login required.</p>
  <form action="public_check.php" method="get" id="publicCheckForm">
    <div class="form-row">
      <label for="serialLookup">Product serial number *</label>
      <input id="serialLookup" name="serial" type="text" required maxlength="50" autocomplete="off"
             placeholder="e.g. SN-2026-004821" value="<?= customer_e($serial) ?>">
    </div>
    <button type="submit" class="btn">Check Warranty</button>
  </form>
  <p class="customer-help">Example from the team's sample database: <code>SN-2026-004821</code>.</p>

  <?php if ($error): ?>
    <div class="customer-alert customer-alert-error" role="status"><?= customer_e($error) ?></div>
  <?php elseif ($result): ?>
    <section class="customer-result" aria-live="polite">
      <h2><?= customer_e($result['product']) ?></h2>
      <?= customer_status_badge(warranty_status($result['expiry_date'])) ?>
      <dl>
        <dt>Brand / Model</dt><dd><?= customer_e($result['brand']) ?> / <?= customer_e($result['model']) ?></dd>
        <dt>Purchase date</dt><dd><?= customer_readable_date($result['purchase_date']) ?></dd>
        <dt>Warranty expires</dt><dd><?= customer_readable_date($result['expiry_date']) ?></dd>
      </dl>
      <p class="customer-help">Public results do not show customer names, contact information, invoices, or service notes.</p>
    </section>
  <?php endif; ?>
  <p class="customer-help customer-top-gap">
    <a href="customer_register.php">Create a customer account</a> |
    <a href="login.php?role=customer">Sign in to Customer Dashboard</a>
  </p>
</section>
<?php customer_page_end(); ?>
