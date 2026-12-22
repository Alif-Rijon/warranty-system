<?php
/** Customer's own warranties, including search and claim eligibility. */
require_once __DIR__ . '/customer_common.php';
require_login('customer');
require_once __DIR__ . '/../includes/db.php';
$customerId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare(
    'SELECT w.warranty_id, w.serial_number, w.purchase_date, w.expiry_date, p.name AS product
     FROM warranties w JOIN products p ON p.product_id = w.product_id
     WHERE w.customer_id = ? ORDER BY w.expiry_date DESC, w.warranty_id DESC'
);
$stmt->bind_param('i', $customerId);
$stmt->execute();
$warranties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

customer_page_start('My Warranties', 'warranties');
?>
<div class="page-title">
  <h1>My Warranties</h1>
  <a href="customer_submit_claim.php" class="btn">+ Submit Claim</a>
</div>
<p class="customer-intro">View your registered products and their warranty coverage status.</p>
<section class="box">
  <div class="customer-filter">
    <label for="warrantySearch">Search product or serial number</label>
    <input id="warrantySearch" type="search" placeholder="Search warranties..." autocomplete="off">
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Serial number</th><th>Purchased</th><th>Expires</th><th>Status</th><th>Action</th></tr></thead>
      <tbody id="warrantyRows">
        <?php foreach ($warranties as $w): ?>
          <?php $status = warranty_status($w['expiry_date']); ?>
          <tr data-search="<?= customer_e(customer_lowercase($w['product'] . ' ' . $w['serial_number'])) ?>">
            <td><?= customer_e($w['product']) ?></td>
            <td><?= customer_e($w['serial_number']) ?></td>
            <td><?= customer_readable_date($w['purchase_date']) ?></td>
            <td><?= customer_readable_date($w['expiry_date']) ?></td>
            <td><?= customer_status_badge($status) ?></td>
            <td class="customer-table-actions">
              <?php if ($status === 'Expired'): ?>
                <span class="customer-meta">Not eligible</span>
              <?php else: ?>
                <a class="btn btn-small" href="customer_submit_claim.php?warranty=<?= (int) $w['warranty_id'] ?>">Submit claim</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p id="warrantyEmpty" class="customer-empty" <?= $warranties ? 'hidden' : '' ?>><?= $warranties ? 'No matching warranties.' : 'No registered warranties found.' ?></p>
</section>
<p class="customer-help">Active: more than 30 days left. Expiring Soon: 0–30 days left. Expired: past the expiry date.</p>
<?php customer_page_end('warranties'); ?>
