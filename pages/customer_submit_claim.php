<?php
/** Claim form: only offers warranties owned by this customer that are not expired. */
require_once __DIR__ . '/customer_common.php';
require_login('customer');
require_once __DIR__ . '/../includes/db.php';
$customerId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT w.warranty_id, w.serial_number, p.name AS product
     FROM warranties w JOIN products p ON p.product_id = w.product_id
     WHERE w.customer_id = ? AND w.expiry_date >= CURDATE()
     ORDER BY w.expiry_date ASC, w.warranty_id DESC'
);
$stmt->bind_param('i', $customerId);
$stmt->execute();
$eligible = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$old = $_SESSION['customer_claim_old'] ?? [];
unset($_SESSION['customer_claim_old']);
if (!is_array($old)) $old = [];
$selected = isset($old['warranty_id']) ? (int) $old['warranty_id'] : (int) ($_GET['warranty'] ?? 0);
$issue = (string) ($old['problem_description'] ?? '');
$flash = customer_flash_take();
customer_page_start('Submit Claim', 'submit');
?>
<div class="page-title">
  <h1>Submit a Warranty Claim</h1>
  <a class="btn btn-gray" href="customer_warranties.php">Back to warranties</a>
</div>
<p class="customer-intro">Choose a product covered by warranty and describe the problem.</p>
<section class="box customer-form-narrow">
  <?php customer_flash_display($flash); ?>
  <?php if (!$eligible): ?>
    <p>No eligible warranties are available on your account. Ask a sales officer to register your purchase.</p>
    <a href="customer_warranties.php" class="btn btn-small">My Warranties</a>
  <?php else: ?>
    <form action="customer_claim_process.php" method="post" id="claimForm">
      <input type="hidden" name="csrf_token" value="<?= customer_e(customer_csrf_token()) ?>">
      <div class="form-row">
        <label for="claimWarranty">Select eligible product *</label>
        <select name="warranty_id" id="claimWarranty" required>
          <option value="">-- Select a product --</option>
          <?php foreach ($eligible as $w): ?>
            <option value="<?= (int) $w['warranty_id'] ?>" <?= $selected === (int) $w['warranty_id'] ? 'selected' : '' ?>>
              <?= customer_e($w['product']) ?> (<?= customer_e($w['serial_number']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
        <p class="form-note">Expired products cannot be used for new service claims.</p>
      </div>
      <div class="form-row">
        <label for="claimProblem">Describe the problem *</label>
        <textarea name="problem_description" id="claimProblem" minlength="10" maxlength="3000" required
                  placeholder="What is wrong with the product? When did it start?"><?= customer_e($issue) ?></textarea>
      </div>
      <button type="submit" class="btn">Submit Claim</button>
    </form>
  <?php endif; ?>
</section>
<?php customer_page_end('submit'); ?>
