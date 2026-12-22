<?php
/** My Claims: only this customer's claims and associated service logs. */
require_once __DIR__ . '/customer_common.php';
require_login('customer');
require_once __DIR__ . '/../includes/db.php';
$customerId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT c.claim_id, c.claim_date, c.status, c.problem_description,
            c.assigned_technician_id, c.service_note, c.resolved_date,
            p.name AS product, w.serial_number
     FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
     JOIN products p ON p.product_id = w.product_id
     WHERE c.customer_id = ? ORDER BY c.claim_date DESC, c.claim_id DESC'
);
$stmt->bind_param('i', $customerId);
$stmt->execute();
$claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$requestedClaim = filter_var($_GET['claim'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selected = null;
if ($requestedClaim) {
    foreach ($claims as $claim) {
        if ((int) $claim['claim_id'] === (int) $requestedClaim) {
            $selected = $claim;
            break;
        }
    }
} elseif ($claims) {
    $selected = $claims[0];
}

$logs = [];
if ($selected) {
    $claimId = (int) $selected['claim_id'];
    $stmt = $conn->prepare(
        'SELECT s.diagnosis, s.repair_action, s.parts_used, s.created_at,
                u.full_name AS technician
         FROM service_logs s JOIN users u ON u.user_id = s.technician_id
         WHERE s.claim_id = ? ORDER BY s.created_at ASC, s.log_id ASC'
    );
    $stmt->bind_param('i', $claimId);
    $stmt->execute();
    $logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$flash = customer_flash_take();
customer_page_start('My Claims', 'claims');
?>
<div class="page-title">
  <h1>My Claims</h1>
  <a href="customer_submit_claim.php" class="btn">+ New Claim</a>
</div>
<p class="customer-intro">Track your service requests and see their progress.</p>
<?php customer_flash_display($flash); ?>
<section class="box">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Claim ID</th><th>Product</th><th>Submitted</th><th>Status</th><th>Action</th></tr></thead>
      <tbody>
      <?php foreach ($claims as $c): ?>
        <tr>
          <td>CLM-<?= (int) $c['claim_id'] ?></td>
          <td><?= customer_e($c['product']) ?></td>
          <td><?= customer_readable_date($c['claim_date']) ?></td>
          <td><?= customer_status_badge($c['status']) ?></td>
          <td><a class="btn btn-small" href="customer_claims.php?claim=<?= (int) $c['claim_id'] ?>#claim-detail">View details</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$claims): ?>
        <tr><td colspan="5">You have not submitted any claims yet.</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if ($selected): ?>
  <section class="box customer-detail" id="claim-detail">
    <div class="customer-section-head">
      <h2>Claim CLM-<?= (int) $selected['claim_id'] ?></h2>
      <?= customer_status_badge($selected['status']) ?>
    </div>
    <p><strong>Product:</strong> <?= customer_e($selected['product']) ?> (<?= customer_e($selected['serial_number']) ?>)</p>
    <p><strong>Reported problem:</strong> <?= nl2br(customer_e($selected['problem_description'])) ?></p>
    <?php if (!empty($selected['service_note'])): ?>
      <p><strong>Service note:</strong> <?= nl2br(customer_e($selected['service_note'])) ?></p>
    <?php endif; ?>
    <h2>Service history</h2>
    <ol class="customer-timeline">
      <li>Claim submitted (Pending)<small><?= customer_readable_date($selected['claim_date']) ?></small></li>
      <?php foreach ($logs as $log): ?>
        <li>
          <strong>Technician update — <?= customer_e($log['technician']) ?></strong>
          <div>Diagnosis: <?= nl2br(customer_e($log['diagnosis'])) ?></div>
          <?php if ($log['repair_action']): ?><div>Repair action: <?= nl2br(customer_e($log['repair_action'])) ?></div><?php endif; ?>
          <?php if ($log['parts_used']): ?><div>Parts: <?= customer_e($log['parts_used']) ?></div><?php endif; ?>
          <small><?= customer_e(date('d M Y, h:i A', strtotime($log['created_at']))) ?></small>
        </li>
      <?php endforeach; ?>
      <?php if ($selected['resolved_date']): ?>
        <li>Claim marked <?= customer_e($selected['status']) ?><small><?= customer_readable_date($selected['resolved_date']) ?></small></li>
      <?php endif; ?>
    </ol>
    <?php if (!$logs && !$selected['resolved_date']): ?>
      <p class="customer-help">No technician updates have been recorded yet.</p>
    <?php endif; ?>
  </section>
<?php elseif ($requestedClaim): ?>
  <div class="customer-alert customer-alert-error">The requested claim was not found on your account.</div>
<?php endif; ?>
<?php customer_page_end('claims'); ?>
