<?php require __DIR__ . "/../layouts/customer_header.php"; ?>
<div class="page-title">
  <h1>Welcome, <?= customer_e($customerName) ?></h1>
  <a href="index.php?page=customer_submit_claim" class="btn">+ Submit Claim</a>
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
    <a href="index.php?page=customer_warranties" class="customer-link">View all warranties</a>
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
    <a href="index.php?page=customer_claims&claim=<?= (int) $latest['claim_id'] ?>#claim-detail" class="btn btn-small">Track my claims</a>
  <?php else: ?>
    <p>No service claims submitted yet.</p>
    <a href="index.php?page=customer_submit_claim" class="btn btn-small">Submit your first claim</a>
  <?php endif; ?>
</section>
<?php require __DIR__ . "/../layouts/customer_footer.php"; ?>
