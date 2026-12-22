<?php require __DIR__ . "/../layouts/customer_header.php"; ?>
<section class="box customer-public-card">
  <h1>Create a customer account</h1>
  <p class="customer-intro">Register for WarrantyDesk to access your warranties and service claims.</p>
  <?php customer_flash_display($flash); ?>
  <form action="index.php?page=customer_register_process" method="post" id="registerForm" novalidate>
    <input type="hidden" name="csrf_token" value="<?= customer_e(customer_csrf_token()) ?>">
    <div class="customer-form-grid">
      <div class="form-row">
        <label for="registerName">Full name *</label>
        <input id="registerName" name="full_name" type="text" required maxlength="100"
               autocomplete="name" placeholder="e.g. Rahim Ahmed" value="<?= customer_e($old['full_name'] ?? '') ?>">
        <span class="customer-error" id="registerNameError"></span>
      </div>
      <div class="form-row">
        <label for="registerEmail">Email *</label>
        <input id="registerEmail" name="email" type="email" required maxlength="150"
               autocomplete="email" placeholder="e.g. name@example.com" value="<?= customer_e($old['email'] ?? '') ?>">
        <span class="customer-error" id="registerEmailError"></span>
      </div>
      <div class="form-row">
        <label for="registerPhone">Phone</label>
        <input id="registerPhone" name="phone" type="tel" maxlength="20"
               placeholder="01XXXXXXXXX" value="<?= customer_e($old['phone'] ?? '') ?>">
        <span class="customer-error" id="registerPhoneError"></span>
      </div>
      <div class="form-row">
        <label for="registerAddress">Address</label>
        <input id="registerAddress" name="address" type="text" maxlength="255"
               placeholder="Your address" value="<?= customer_e($old['address'] ?? '') ?>">
        <span class="customer-error" id="registerAddressError"></span>
      </div>
      <div class="form-row">
        <label for="registerPassword">Password *</label>
        <input id="registerPassword" name="password" type="password" required minlength="8"
               autocomplete="new-password">
        <span class="customer-error" id="registerPasswordError"></span>
      </div>
      <div class="form-row">
        <label for="registerConfirm">Confirm password *</label>
        <input id="registerConfirm" name="confirm_password" type="password" required minlength="8"
               autocomplete="new-password">
        <span class="customer-error" id="registerConfirmError"></span>
      </div>
    </div>
    <button class="btn" type="submit">Create Account</button>
  </form>
  <p class="customer-help">Already registered? <a href="index.php?page=login&role=customer">Sign in</a>.</p>
</section>
<script src="js/customer_register.js"></script>
<?php require __DIR__ . "/../layouts/customer_footer.php"; ?>
