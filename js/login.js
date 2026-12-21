
const form = document.getElementById("loginForm");

form.addEventListener("submit", function (event) {
  clearErrors();

  let email = document.getElementById("loginEmail");
  let password = document.getElementById("loginPassword");

  let valid = true;

  // Email validation
  if (email.value.trim() === "") {
    showError(email, "loginEmailError", "Email is required.");
    valid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
    showError(email, "loginEmailError", "Enter a valid email address.");
    valid = false;
  } else {
    showSuccess(email);
  }

  // Password validation
  if (password.value === "") {
    showError(password, "loginPasswordError", "Password is required.");
    valid = false;
  } else if (password.value.length < 6) {
    showError(password, "loginPasswordError", "Password must be at least 6 characters.");
    valid = false;
  }
  else {
    showSuccess(password);
  }

  if (!valid) {
    event.preventDefault();
  }
});

// ---------- Functions ----------

// Show error
function showError(input, errorId, message) {
  input.classList.add("login-error-border");
  input.classList.remove("login-success-border");
  document.getElementById(errorId).innerHTML = message;
}

// Show success
function showSuccess(input) {
  input.classList.remove("login-error-border");
  input.classList.add("login-success-border");
}

// Clear all errors
function clearErrors() {
  let errors = document.querySelectorAll(".login-error");
  errors.forEach(function (item) {
    item.innerHTML = "";
  });

  let fields = document.querySelectorAll("input");
  fields.forEach(function (field) {
    field.classList.remove("login-error-border");
    field.classList.remove("login-success-border");
  });
}