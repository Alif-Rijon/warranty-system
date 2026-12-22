/* customer_register.js - checks the customer registration form in the browser.
   Same rules as registerProcess() in controllers/CustomerController.php.
   If something is wrong the form is NOT sent. PHP checks everything again. */

const registerForm = document.getElementById("registerForm");

registerForm.addEventListener("submit", function (event) {
  clearErrors();

  let name = document.getElementById("registerName");
  let email = document.getElementById("registerEmail");
  let phone = document.getElementById("registerPhone");
  let address = document.getElementById("registerAddress");
  let password = document.getElementById("registerPassword");
  let confirmPassword = document.getElementById("registerConfirm");

  let valid = true;

  // Name validation
  if (name.value.trim() === "") {
    showError(name, "registerNameError", "Full name is required.");
    valid = false;
  } else if (name.value.trim().length > 100) {
    showError(name, "registerNameError", "Name can be up to 100 characters.");
    valid = false;
  } else {
    showSuccess(name);
  }

  // Email validation
  if (email.value.trim() === "") {
    showError(email, "registerEmailError", "Email is required.");
    valid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
    showError(email, "registerEmailError", "Enter a valid email address.");
    valid = false;
  } else {
    showSuccess(email);
  }

  // Phone validation (optional: empty is allowed)
  if (phone.value.trim() !== "" && !/^01[3-9][0-9]{8}$/.test(phone.value.trim())) {
    showError(phone, "registerPhoneError", "Use the format 01XXXXXXXXX (11 digits).");
    valid = false;
  } else {
    showSuccess(phone);
  }

  // Address validation (optional: empty is allowed)
  if (address.value.trim().length > 255) {
    showError(address, "registerAddressError", "Address can be up to 255 characters.");
    valid = false;
  } else {
    showSuccess(address);
  }

  // Password validation
  if (password.value === "") {
    showError(password, "registerPasswordError", "Password is required.");
    valid = false;
  } else if (password.value.length < 8) {
    showError(password, "registerPasswordError", "Password must be at least 8 characters.");
    valid = false;
  } else {
    showSuccess(password);
  }

  // Confirm password validation
  if (confirmPassword.value === "") {
    showError(confirmPassword, "registerConfirmError", "Please confirm your password.");
    valid = false;
  } else if (confirmPassword.value !== password.value) {
    showError(confirmPassword, "registerConfirmError", "Passwords do not match.");
    valid = false;
  } else {
    showSuccess(confirmPassword);
  }

  // Something is wrong: stop the form here. Otherwise it goes to PHP.
  if (!valid) {
    event.preventDefault();
  }
});

// ---------- Functions ----------

// Show error
function showError(input, errorId, message) {
  input.classList.add("customer-error-border");
  input.classList.remove("customer-success-border");
  document.getElementById(errorId).innerHTML = message;
}

// Show success
function showSuccess(input) {
  input.classList.remove("customer-error-border");
  input.classList.add("customer-success-border");
}

// Clear all errors
function clearErrors() {
  let errors = document.querySelectorAll(".customer-error");
  errors.forEach(function (item) {
    item.innerHTML = "";
  });

  let fields = document.querySelectorAll("#registerForm input");
  fields.forEach(function (field) {
    field.classList.remove("customer-error-border");
    field.classList.remove("customer-success-border");
  });
}
