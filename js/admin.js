// Common functions

// Show error
function showError(input, errorId, message) {
  input.classList.add("admin-invalid");
  input.classList.remove("admin-valid");
  document.getElementById(errorId).innerHTML = message;
}

// Show success
function showSuccess(input) {
  input.classList.remove("admin-invalid");
  input.classList.add("admin-valid");
}

// Clear errors
function clearErrors() {
  let errors = document.querySelectorAll(".admin-error");
  errors.forEach(function (item) {
    item.innerHTML = "";
  });

  let fields = document.querySelectorAll("input, select");
  fields.forEach(function (field) {
    field.classList.remove("admin-invalid");
    field.classList.remove("admin-valid");
  });
}


// Dashboard: fill the status bars
let bars = document.querySelectorAll(".admin-bar-fill");
let maxValue = 0;

bars.forEach(function (bar) {
  let value = Number(bar.getAttribute("data-value"));
  if (value > maxValue) {
    maxValue = value;
  }
});

if (maxValue > 0) {
  bars.forEach(function (bar) {
    let value = Number(bar.getAttribute("data-value"));
    bar.style.width = (value / maxValue * 100) + "%";
  });
}


// Table search and filters
let toolbars = document.querySelectorAll(".admin-toolbar[data-table]");

toolbars.forEach(function (toolbar) {
  let controls = toolbar.querySelectorAll("input, select");
  controls.forEach(function (control) {
    control.addEventListener("input", function () { filterTable(toolbar); });
    control.addEventListener("change", function () { filterTable(toolbar); });
  });

  let resetButton = toolbar.querySelector("[data-reset]");
  if (resetButton !== null) {
    resetButton.addEventListener("click", function () {
      controls.forEach(function (control) { control.value = ""; });
      filterTable(toolbar);
    });
  }
});

function filterTable(toolbar) {
  let table = document.getElementById(toolbar.getAttribute("data-table"));
  let search = toolbar.querySelector(".admin-search").value.trim().toLowerCase();
  let rows = table.querySelectorAll("tbody tr:not(.admin-empty-row)");
  let shown = 0;

  rows.forEach(function (row) {
    let show = true;

    // Search in table rows
    let text = "";
    for (let i = 0; i < row.cells.length; i++) {
      if (!row.cells[i].classList.contains("admin-actions")) {
        text = text + " " + row.cells[i].textContent.toLowerCase();
      }
    }
    if (search !== "" && !text.includes(search)) {
      show = false;
    }

    // Dropdown filter
    toolbar.querySelectorAll("select[data-col]").forEach(function (select) {
      let cellText = row.cells[select.getAttribute("data-col")].textContent.trim();
      if (select.value !== "" && cellText !== select.value) {
        show = false;
      }
    });

    // Date range filter
    toolbar.querySelectorAll("input[type='date']").forEach(function (input) {
      if (input.value === "") {
        return;
      }
      let cellDate = row.cells[input.getAttribute("data-col")].getAttribute("data-date");
      if (input.getAttribute("data-range") === "from" && cellDate < input.value) {
        show = false;
      }
      if (input.getAttribute("data-range") === "to" && cellDate > input.value) {
        show = false;
      }
    });

    if (show) {
      row.style.display = "";
      shown++;
    } else {
      row.style.display = "none";
    }
  });

  // Show or hide the empty row
  let tbody = table.querySelector("tbody");
  let emptyRow = tbody.querySelector(".admin-empty-row");
  if (emptyRow === null) {
    emptyRow = tbody.insertRow();
    emptyRow.className = "admin-empty-row";
    let cell = emptyRow.insertCell();
    cell.colSpan = table.querySelectorAll("thead th").length;
    cell.textContent = "No matching records found.";
  }
  if (shown === 0) {
    emptyRow.style.display = "";
  } else {
    emptyRow.style.display = "none";
  }
}


// User & Role Management
const userForm = document.getElementById("userForm");

if (userForm !== null) {
  userForm.addEventListener("submit", function (event) {
    clearErrors();

    let name = document.getElementById("userName");
    let email = document.getElementById("userEmail");
    let phone = document.getElementById("userPhone");
    let role = document.getElementById("userRole");
    let password = document.getElementById("userPassword");
    let editing = document.getElementById("userId").value !== "";

    let valid = true;

    if (name.value.trim() === "") {
      showError(name, "userNameError", "Name is required.");
      valid = false;
    } else if (!/^[A-Za-z' .-]+$/.test(name.value.trim())) {
      showError(name, "userNameError", "Only letters and spaces are allowed.");
      valid = false;
    } else if (name.value.trim().length < 3) {
      showError(name, "userNameError", "Name must be at least 3 characters.");
      valid = false;
    } else {
      showSuccess(name);
    }

    if (email.value.trim() === "") {
      showError(email, "userEmailError", "Email is required.");
      valid = false;
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
      showError(email, "userEmailError", "Invalid email format.");
      valid = false;
    } else {
      showSuccess(email);
    }

    if (phone.value.trim() === "") {
      showError(phone, "userPhoneError", "Phone number is required.");
      valid = false;
    } else if (!/^01[3-9][0-9]{8}$/.test(phone.value.trim())) {
      showError(phone, "userPhoneError", "Use the format 01XXXXXXXXX (11 digits).");
      valid = false;
    } else {
      showSuccess(phone);
    }

    if (role.value === "") {
      showError(role, "userRoleError", "Please select a role.");
      valid = false;
    } else {
      showSuccess(role);
    }

    if (!editing && password.value === "") {
      showError(password, "userPasswordError", "Password is required.");
      valid = false;
    } else if (password.value !== "" && password.value.length < 6) {
      showError(password, "userPasswordError", "Password must be at least 6 characters.");
      valid = false;
    }

    if (!valid) {
      event.preventDefault();
    }
  });
}


// Product Catalogue
const productForm = document.getElementById("productForm");

if (productForm !== null) {
  productForm.addEventListener("submit", function (event) {
    clearErrors();

    let name = document.getElementById("productName");
    let brand = document.getElementById("productBrand");
    let model = document.getElementById("productModel");
    let category = document.getElementById("productCategory");
    let price = document.getElementById("productPrice");
    let months = document.getElementById("productMonths");

    let valid = true;

    if (name.value.trim() === "") {
      showError(name, "productNameError", "Product name is required.");
      valid = false;
    } else if (/[<>]/.test(name.value)) {
      showError(name, "productNameError", "HTML tags are not allowed.");
      valid = false;
    } else {
      showSuccess(name);
    }

    if (brand.value.trim() === "") {
      showError(brand, "productBrandError", "Brand is required.");
      valid = false;
    } else if (!/^[A-Za-z0-9 ]+$/.test(brand.value.trim())) {
      showError(brand, "productBrandError", "Only letters, numbers and spaces are allowed.");
      valid = false;
    } else {
      showSuccess(brand);
    }

    if (model.value.trim() === "") {
      showError(model, "productModelError", "Model is required.");
      valid = false;
    } else if (!/^[A-Za-z0-9-]+$/.test(model.value.trim())) {
      showError(model, "productModelError", "Only letters, numbers and - are allowed.");
      valid = false;
    } else {
      showSuccess(model);
    }

    if (category.value === "") {
      showError(category, "productCategoryError", "Please select a category.");
      valid = false;
    } else {
      showSuccess(category);
    }

    let priceValue = Number(price.value);
    if (price.value.trim() === "") {
      showError(price, "productPriceError", "Price is required.");
      valid = false;
    } else if (isNaN(priceValue) || priceValue <= 0) {
      showError(price, "productPriceError", "Price must be a number greater than 0.");
      valid = false;
    } else {
      showSuccess(price);
    }

    let monthsValue = Number(months.value);
    if (months.value.trim() === "") {
      showError(months, "productMonthsError", "Warranty months is required.");
      valid = false;
    } else if (!Number.isInteger(monthsValue) || monthsValue < 1 || monthsValue > 120) {
      showError(months, "productMonthsError", "Must be a whole number from 1 to 120.");
      valid = false;
    } else {
      showSuccess(months);
    }

    if (!valid) {
      event.preventDefault();
    }
  });
}


// User & Role Management
const emailInput = document.getElementById("userEmail");

if (emailInput !== null) {
  let emailTimer = null;

  emailInput.addEventListener("input", function () {
    clearTimeout(emailTimer);
    emailTimer = setTimeout(checkEmail, 500);
  });
}
//Ajax

function checkEmail() {
  let email = emailInput.value.trim();
  let userId = document.getElementById("userId").value;

  // Check email format first
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    return;
  }

  let url = "index.php?page=admin_check_email&email=" + encodeURIComponent(email) +
            "&user_id=" + encodeURIComponent(userId);

  fetch(url)
    .then(function (response) {
      return response.json();
    })
    .then(function (data) {
      if (data.available) {
        showSuccess(emailInput);
        document.getElementById("userEmailError").innerHTML = "";
      } else {
        showError(emailInput, "userEmailError", data.message);
      }
    })
    .catch(function () {
      // PHP checks again when the form is submitted
    });
}


// Search suggestions
let suggestInputs = document.querySelectorAll(".admin-search[data-suggest]");

suggestInputs.forEach(function (searchBox) {
  let list = searchBox.nextElementSibling;
  let timer = null;

  // Search suggestions
  searchBox.addEventListener("input", function () {
    clearTimeout(timer);
    timer = setTimeout(function () {
      loadSuggestions(searchBox, list);
    }, 300);
  });

  // Select a suggestion
  list.addEventListener("mousedown", function (event) {
    if (event.target.classList.contains("admin-suggest-item")) {
      clearTimeout(timer);
      searchBox.value = event.target.textContent;
      list.innerHTML = "";
      filterTable(searchBox.closest(".admin-toolbar"));
    }
  });

  // Hide suggestions
  searchBox.addEventListener("blur", function () {
    clearTimeout(timer);
    list.innerHTML = "";
  });
});

function loadSuggestions(searchBox, list) {
  let text = searchBox.value.trim();
  if (text === "") {
    list.innerHTML = "";
    return;
  }

  let url = "index.php?page=admin_search_suggest&type=" + searchBox.getAttribute("data-suggest") +
            "&q=" + encodeURIComponent(text);

  fetch(url)
    .then(function (response) {
      return response.json();
    })
    .then(function (suggestions) {
      list.innerHTML = "";
      suggestions.forEach(function (item) {
        let div = document.createElement("div");
        div.className = "admin-suggest-item";
        div.textContent = item;
        list.appendChild(div);
      });
    })
    .catch(function () {
      list.innerHTML = "";
    });
}