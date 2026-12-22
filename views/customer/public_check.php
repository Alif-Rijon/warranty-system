<?php require __DIR__ . "/../layouts/customer_header.php"; ?>
<section class="box customer-public-card">
  <h1>Check your warranty</h1>
  <p class="customer-intro">Enter the product serial number to view limited coverage information. No login required.</p>
  <form action="index.php" method="get" id="publicCheckForm">
    <input type="hidden" name="page" value="public_check">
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
    <a href="index.php?page=customer_register">Create a customer account</a> |
    <a href="index.php?page=login&role=customer">Sign in to Customer Dashboard</a>
  </p>
</section>
<?php require __DIR__ . "/../layouts/customer_footer.php"; ?>
