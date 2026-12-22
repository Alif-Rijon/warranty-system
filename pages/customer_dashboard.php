<?php
/** Customer dashboard: reads only this signed-in customer's data. */
require_once __DIR__ . '/customer_common.php';
require_login('customer');
require_once __DIR__ . '/../includes/db.php';
$customerId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT COUNT(*) total,
        COALESCE(SUM(CASE WHEN expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) active,
        COALESCE(SUM(CASE WHEN expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) expiring
     FROM warranties WHERE customer_id = ?'
);
$stmt->bind_param('i', $customerId);
$stmt->execute();
$stats = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) total FROM claims WHERE customer_id = ?');
$stmt->bind_param('i', $customerId);
$stmt->execute();
$totalClaims = (int) $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$stmt = $conn->prepare(
    'SELECT w.warranty_id, w.serial_number, w.expiry_date, p.name AS product
     FROM warranties w JOIN products p ON p.product_id = w.product_id
     WHERE w.customer_id = ? ORDER BY w.expiry_date DESC LIMIT 8'
);
$stmt->bind_param('i', $customerId);
$stmt->execute();
$warranties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare(
    'SELECT c.claim_id, c.status, p.name AS product
     FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
     JOIN products p ON p.product_id = w.product_id
     WHERE c.customer_id = ? ORDER BY c.claim_date DESC, c.claim_id DESC LIMIT 1'
);
$stmt->bind_param('i', $customerId);
$stmt->execute();
$latest = $stmt->get_result()->fetch_assoc();
$stmt->close();

$customerName = (string) ($_SESSION['name'] ?? 'Customer');
customer_page_start('Customer Dashboard', 'dashboard');
?>
<div class="page-title">
  <h1>Welcome, <?= customer_e($customerName) ?></h1>
  <a href="customer_submit_claim.php" class="btn">+ Submit Claim</a>
</div>
<p class="customer-intro">Overview of your registered products, warranty coverage, and service requests.</p>

<div class="grid-4 customer-stats">
  <div class="box">
    <div class="customer-stat-label">My warranties</div>
    <div class="customer-stat-value"><?= (int) $stats['total'] ?></div>
    <p class="customer-stat-note">Total registered products</p>
  </div>
  <div class="box">
    <div class="customer-stat-label">Active warranties</div>
    <div class="customer-stat-value"><?= (int) $stats['active'] ?></div>
    <p class="customer-stat-note">More than 30 days remaining</p>
  </div>
  <div class="box">
    <div class="customer-stat-label">Expiring soon</div>
    <div class="customer-stat-value"><?= (int) $stats['expiring'] ?></div>
    <p class="customer-stat-note">Expiring within 30 days</p>
  </div>
  <div class="box">
    <div class="customer-stat-label">My claims</div>
    <div class="customer-stat-value"><?= $totalClaims ?></div>
    <p class="customer-stat-note">Total submitted service requests</p>
  </div>
</div>

<section class="box customer-section-spaced">
  <div class="customer-section-head">
    <h2>My products and coverage</h2>
    <a href="customer_warranties.php" class="customer-link">View all warranties</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Product</th><th>Serial number</th><th>Expires</th><th>Status</th></tr></thead>
      <tbody>
      <?php foreach ($warranties as $w): ?>
        <tr>
          <td><?= customer_e($w['product']) ?></td>
          <td><?= customer_e($w['serial_number']) ?></td>
          <td><?= customer_readable_date($w['expiry_date']) ?></td>
          <td><?= customer_status_badge(warranty_status($w['expiry_date'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$warranties): ?>
        <tr><td colspan="4">No registered warranties yet. The sales officer registers product warranties.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<section class="box customer-section-spaced">
  <h2>Latest service claim</h2>
  <?php if ($latest): ?>
    <p>CLM-<?= (int) $latest['claim_id'] ?> &middot;
      <?= customer_e($latest['product']) ?> &middot;
      <?= customer_status_badge($latest['status']) ?></p>
    <a href="customer_claims.php?claim=<?= (int) $latest['claim_id'] ?>#claim-detail" class="btn btn-small">Track my claims</a>
  <?php else: ?>
    <p>No service claims submitted yet.</p>
    <a href="customer_submit_claim.php" class="btn btn-small">Submit your first claim</a>
  <?php endif; ?>
</section>
<?php customer_page_end('dashboard'); ?>
