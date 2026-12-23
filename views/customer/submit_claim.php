<?php require __DIR__ . "/../layouts/customer_header.php"; ?>
<div class="page-title">
  <h1>Submit a Warranty Claim</h1>
  <a class="btn btn-gray" href="index.php?page=customer_warranties">Back to warranties</a>
</div>
<p class="customer-intro">Choose a product covered by warranty and describe the problem.</p>
<section class="box customer-form-narrow">
  <?php customer_flash_display($flash); ?>
  <?php if (!$eligible): ?>
    <p>No eligible warranties are available on your account. Ask a sales officer to register your purchase.</p>
    <a href="index.php?page=customer_warranties" class="btn btn-small">My Warranties</a>
  <?php else: ?>
    <form action="index.php?page=customer_claim_process" method="post" id="claimForm">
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
<?php require __DIR__ . "/../layouts/customer_footer.php"; ?>
