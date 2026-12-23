// officer.js - JavaScript of the officer pages
// 1) form validation   2) AJAX (XMLHttpRequest + JSON)

// ---------- Small helper: make an element with a class and a text ----------
// textContent writes plain text, so no HTML is needed and nothing can be injected
function makeElement(tag, className, text) {
  let element = document.createElement(tag);
  if (className !== "") {
    element.className = className;
  }
  if (text !== "") {
    element.textContent = text;
  }
  return element;
}

// ---------- Register Warranty page ----------

// When a product is chosen, fill the warranty months
function fillMonths() {
  let select = document.getElementById("product");
  let option = select.options[select.selectedIndex];
  if (select.value !== "") {
    document.getElementById("months").value = option.getAttribute("data-months");
  }
}

// JS validation: runs when the form is submitted. Returns false = do not send the form.
function validateWarrantyForm() {
  let valid = true;

  let customer = document.getElementById("customer").value;
  let product = document.getElementById("product").value;
  let serial = document.getElementById("serial_no").value.trim();
  let invoice = document.getElementById("invoice_no").value.trim();
  let date = document.getElementById("purchase_date").value;
  let months = document.getElementById("months").value.trim();

  // clear old messages
  let ids = ["customer", "product", "serial_no", "invoice_no", "purchase_date", "months"];
  for (let i = 0; i < ids.length; i++) {
    document.getElementById(ids[i] + "Error").textContent = "";
  }

  if (customer === "") {
    document.getElementById("customerError").textContent = "Please select a customer.";
    valid = false;
  }

  if (product === "") {
    document.getElementById("productError").textContent = "Please select a product.";
    valid = false;
  }

  if (serial === "") {
    document.getElementById("serial_noError").textContent = "Serial number is required.";
    valid = false;
  } else if (!/^[A-Za-z0-9-]+$/.test(serial)) {
    document.getElementById("serial_noError").textContent = "Use only letters, numbers and dash.";
    valid = false;
  }

  if (invoice === "") {
    document.getElementById("invoice_noError").textContent = "Invoice number is required.";
    valid = false;
  }

  if (date === "") {
    document.getElementById("purchase_dateError").textContent = "Purchase date is required.";
    valid = false;
  } else if (date > todayText()) {
    document.getElementById("purchase_dateError").textContent = "Purchase date cannot be in the future.";
    valid = false;
  }

  if (months === "") {
    document.getElementById("monthsError").textContent = "Warranty months is required.";
    valid = false;
  } else if (!/^[0-9]+$/.test(months) || Number(months) < 1 || Number(months) > 120) {
    document.getElementById("monthsError").textContent = "Enter a whole number from 1 to 120.";
    valid = false;
  }

  return valid;
}

// today as text: 2026-12-20 (same shape as the date input value)
function todayText() {
  let now = new Date();
  let month = String(now.getMonth() + 1).padStart(2, "0");
  let day = String(now.getDate()).padStart(2, "0");
  return now.getFullYear() + "-" + month + "-" + day;
}

// AJAX 1: is this serial number already registered? (runs when the user leaves the box)
function checkSerial() {
  let serial = document.getElementById("serial_no").value.trim();
  let msg = document.getElementById("serialCheck");

  if (serial === "") {
    msg.textContent = "";
    return;
  }

  let xhr = new XMLHttpRequest();
  xhr.open("GET", "index.php?page=officer_serial_check&serial=" + encodeURIComponent(serial), true);
  xhr.onload = function () {
    if (xhr.status === 200) {
      let data = JSON.parse(xhr.responseText);
      if (data.exists) {
        msg.textContent = "This serial number is already registered.";
        msg.className = "officer-error";
      } else {
        msg.textContent = "Serial number is available.";
        msg.className = "officer-ok";
      }
    } else {
      msg.textContent = "Could not check the serial number (error " + xhr.status + ").";
      msg.className = "officer-error";
    }
  };
  xhr.onerror = function () {
    msg.textContent = "Could not check the serial number.";
    msg.className = "officer-error";
  };
  xhr.send();
}

// ---------- Certificate page ----------

// JS validation of the serial search box
function validateSerialSearch() {
  let serial = document.getElementById("serial").value.trim();
  if (serial === "") {
    document.getElementById("serialError").textContent = "Type a serial number first.";
    return false;
  }
  return true;
}

// ---------- Customers page ----------

// AJAX 2: search customers without reloading the page
function searchCustomer() {
  let q = document.getElementById("q").value.trim();

  if (q === "") {
    showMessage("Type a name, phone, email or ID first.", "officer-error");
    return;
  }

  let xhr = new XMLHttpRequest();
  xhr.open("GET", "index.php?page=officer_customer_search&q=" + encodeURIComponent(q), true);
  xhr.onload = function () {
    if (xhr.status === 200) {
      showCustomers(JSON.parse(xhr.responseText));
    } else {
      showMessage("Error " + xhr.status, "officer-error");
    }
  };
  xhr.onerror = function () {
    showMessage("Request failed.", "officer-error");
  };
  xhr.send();
}

// Show one message inside a box under the search form
function showMessage(text, className) {
  let result = document.getElementById("searchResult");
  result.textContent = "";

  let box = makeElement("div", "box officer-gap-top", "");
  box.appendChild(makeElement("p", className, text));
  result.appendChild(box);
}

// Build the details boxes from the JSON array
function showCustomers(customers) {
  let result = document.getElementById("searchResult");
  result.textContent = "";

  if (customers.length === 0) {
    showMessage("No customer found.", "");
    return;
  }

  for (let i = 0; i < customers.length; i++) {
    let c = customers[i];

    let box = makeElement("div", "box officer-gap-top", "");
    box.appendChild(makeElement("h2", "", "Customer Details: " + c.name));

    // the details list (label + value pairs)
    let list = makeElement("dl", "officer-detail", "");
    let labels = ["Customer ID", "Name", "Phone", "Email", "Address", "Warranties"];
    let values = [c.code, c.name, c.phone, c.email, c.address, c.warranties.length];
    for (let k = 0; k < labels.length; k++) {
      list.appendChild(makeElement("dt", "", labels[k]));
      list.appendChild(makeElement("dd", "", String(values[k])));
    }
    box.appendChild(list);

    // the warranties table
    if (c.warranties.length > 0) {
      let wrap = makeElement("div", "table-wrap officer-gap", "");
      let table = document.createElement("table");

      let headRow = document.createElement("tr");
      let heads = ["Serial Number", "Product", "Purchase Date", "Expiry Date", "Status"];
      for (let k = 0; k < heads.length; k++) {
        headRow.appendChild(makeElement("th", "", heads[k]));
      }
      let thead = document.createElement("thead");
      thead.appendChild(headRow);
      table.appendChild(thead);

      let tbody = document.createElement("tbody");
      for (let j = 0; j < c.warranties.length; j++) {
        let w = c.warranties[j];
        let row = document.createElement("tr");
        row.appendChild(makeElement("td", "", w.serial));
        row.appendChild(makeElement("td", "", w.product));
        row.appendChild(makeElement("td", "", w.purchase_date));
        row.appendChild(makeElement("td", "", w.expiry_date));

        // status cell: same rule as the PHP statusBadge()
        let cell = document.createElement("td");
        if (w.days_left < 0) {
          cell.appendChild(makeElement("span", "badge badge-expired", "Expired"));
        } else if (w.days_left <= 30) {
          cell.appendChild(makeElement("span", "badge badge-expiring", "Expiring Soon"));
        } else {
          cell.appendChild(makeElement("span", "badge badge-active", "Active"));
        }
        row.appendChild(cell);

        tbody.appendChild(row);
      }
      table.appendChild(tbody);
      wrap.appendChild(table);
      box.appendChild(wrap);
    }

    result.appendChild(box);
  }
}

// ---------- Officer login page ----------

// JS validation of the login form. Returns false = do not send the form.
function validateLoginForm() {
  let valid = true;
  let email = document.getElementById("loginEmail").value.trim();
  let password = document.getElementById("loginPassword").value;

  document.getElementById("loginEmailError").textContent = "";
  document.getElementById("loginPasswordError").textContent = "";

  if (email === "") {
    document.getElementById("loginEmailError").textContent = "Email is required.";
    valid = false;
  } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    document.getElementById("loginEmailError").textContent = "Enter a valid email address.";
    valid = false;
  }

  if (password === "") {
    document.getElementById("loginPasswordError").textContent = "Password is required.";
    valid = false;
  } else if (password.length < 6) {
    document.getElementById("loginPasswordError").textContent = "Password must be at least 6 characters.";
    valid = false;
  }

  return valid;
}
