function showCounts() {
  let all = getAllWarranties();
  let active = 0;
  let expiring = 0;
  let expired = 0;

  for (let i = 0; i < all.length; i++) {
    let status = getStatus(all[i]);
    if (status === "active") { active++; }
    else if (status === "expiring") { expiring++; }
    else { expired++; }
  }

  document.getElementById("countAll").innerHTML = customers.length;
  document.getElementById("countActive").innerHTML = active;
  document.getElementById("countExpiring").innerHTML = expiring;
  document.getElementById("countExpired").innerHTML = expired;
}

function showRecent() {
  let recent = getRecent();
  let text = "";

  for (let i = 0; i < recent.length; i++) {
    let w = recent[i];
    text += "<tr>" +
      "<td>" + findCustomer(w.customerId).name + "</td>" +
      "<td>" + w.product + "</td>" +
      "<td>" + w.serial + "</td>" +
      "<td>" + w.purchase + "</td>" +
      "<td>" + statusBadge(w) + "</td>" +
      "</tr>";
  }
  document.getElementById("recentBody").innerHTML = text;
}

// Click on a card: type is "all", "active", "expiring" or "expired"
function showList(type) {
  let titles = {
    all: "All Customers",
    active: "Active Warranty",
    expiring: "Expiring Soon (next 30 days)",
    expired: "Expired Warranty"
  };
  let head = "";
  let body = "";
  let total = 0;

  if (type === "all") {
    head = "<tr><th>ID</th><th>Name</th><th>Phone</th><th>Email</th><th>Address</th><th>Warranties</th></tr>";
    for (let i = 0; i < customers.length; i++) {
      let c = customers[i];
      body += "<tr><td>" + c.id + "</td><td>" + c.name + "</td><td>" + c.phone + "</td><td>" + c.email +
              "</td><td>" + c.address + "</td><td>" + warrantiesOf(c.id).length + "</td></tr>";
      total++;
    }
  } else {
    head = "<tr><th>ID</th><th>Customer</th><th>Phone</th><th>Product</th><th>Serial Number</th>" +
           "<th>Expiry Date</th><th>Days</th><th>Status</th></tr>";
    let all = getAllWarranties();
    for (let i = 0; i < all.length; i++) {
      let w = all[i];
      if (getStatus(w) === type) {
        let c = findCustomer(w.customerId);
        body += "<tr><td>" + c.id + "</td><td>" + c.name + "</td><td>" + c.phone + "</td><td>" + w.product +
                "</td><td>" + w.serial + "</td><td>" + w.expiry + "</td><td>" + daysText(w) +
                "</td><td>" + statusBadge(w) + "</td></tr>";
        total++;
      }
    }
  }

  document.getElementById("listTitle").innerHTML = titles[type] + " (" + total + ")";
  document.getElementById("listHead").innerHTML = head;
  document.getElementById("listBody").innerHTML = body;
  document.getElementById("listBox").style.display = "block";
  document.getElementById("listBox").scrollIntoView();
}

function closeList() {
  document.getElementById("listBox").style.display = "none";
}

if (document.getElementById("countAll")) {
  showCounts();
  showRecent();

  // After "Save Warranty" the register page opens dashboard.html?saved=1
  if (window.location.search === "?saved=1") {
    document.getElementById("savedNote").style.display = "block";
  }
}


// ---------- 2. Customers: search one customer ----------

let customerForm = document.getElementById("customerForm");

if (customerForm) {
  customerForm.addEventListener("submit", function (event) {
    event.preventDefault();   // stops page reload on submit

    let word = document.getElementById("customerSearch").value.trim().toLowerCase();
    let result = document.getElementById("customerResult");

    if (word === "") {
      result.innerHTML = '<div class="box"><p>Type a name, phone, email or ID first.</p></div>';
      return;
    }

    // Find the customers that match
    let found = [];
    for (let i = 0; i < customers.length; i++) {
      let c = customers[i];
      let text = (c.id + " " + c.name + " " + c.phone + " " + c.email).toLowerCase();
      if (text.indexOf(word) !== -1) {
        found.push(c);
      }
    }

    if (found.length === 0) {
      result.innerHTML = '<div class="box"><p>No customer found.</p></div>';
      return;
    }

    // Show details of the first 5 matches
    let text = "";
    for (let i = 0; i < found.length && i < 5; i++) {
      let c = found[i];
      let list = warrantiesOf(c.id);

      text += '<div class="box">' +
        "<h2>Customer Details: " + c.name + "</h2>" +
        '<dl class="officer-detail">' +
        "<dt>Customer ID</dt><dd>" + c.id + "</dd>" +
        "<dt>Name</dt><dd>" + c.name + "</dd>" +
        "<dt>Phone</dt><dd>" + c.phone + "</dd>" +
        "<dt>Email</dt><dd>" + c.email + "</dd>" +
        "<dt>Address</dt><dd>" + c.address + "</dd>" +
        "<dt>Warranties</dt><dd>" + list.length + "</dd>" +
        "</dl>";

      if (list.length > 0) {
        text += '<div class="table-wrap officer-gap"><table>' +
          "<thead><tr><th>Serial Number</th><th>Product</th><th>Purchase Date</th><th>Expiry Date</th><th>Status</th></tr></thead><tbody>";
        for (let k = 0; k < list.length; k++) {
          text += "<tr><td>" + list[k].serial + "</td><td>" + list[k].product + "</td><td>" + list[k].purchase +
                  "</td><td>" + list[k].expiry + "</td><td>" + statusBadge(list[k]) + "</td></tr>";
        }
        text += "</tbody></table></div>";
      }
      text += "</div>";
    }

    if (found.length > 5) {
      text += '<p class="form-note">Showing 5 of ' + found.length + " customers. Type more of the name.</p>";
    }
    result.innerHTML = text;
  });
}


// ---------- 3. Register Warranty ----------

let warrantyForm = document.getElementById("warrantyForm");

if (warrantyForm) {
  let customer = document.getElementById("customer");
  let product = document.getElementById("product");
  let serialNo = document.getElementById("serialNo");
  let invoiceNo = document.getElementById("invoiceNo");
  let purchaseDate = document.getElementById("purchaseDate");
  let months = document.getElementById("months");
  let expiryDate = document.getElementById("expiryDate");
  let preview = document.getElementById("preview");

  // Fill the customer list
  let options = '<option value="">-- Select customer --</option>';
  for (let i = 0; i < customers.length; i++) {
    options += '<option value="' + customers[i].id + '">' + customers[i].id + " | " + customers[i].name + "</option>";
  }
  customer.innerHTML = options;

  // Calculate the expiry date and show the status
  function updateExpiry() {
    if (purchaseDate.value !== "" && months.value !== "") {
      expiryDate.value = addMonths(purchaseDate.value, Number(months.value));
      let w = { expiry: expiryDate.value };
      preview.innerHTML = "Expires on <b>" + expiryDate.value + "</b> &nbsp; " + statusBadge(w);
    } else {
      expiryDate.value = "";
      preview.innerHTML = "Expiry date and status will appear here.";
    }
  }

  // Product chosen: fill the warranty months
  product.addEventListener("change", function () {
    if (product.value !== "") {
      months.value = findProduct(product.value).months;
    }
    updateExpiry();
  });
  purchaseDate.addEventListener("change", updateExpiry);
  months.addEventListener("keyup", updateExpiry);

  warrantyForm.addEventListener("submit", function (event) {
    event.preventDefault();   // stops page reload on submit

    let serial = serialNo.value.trim().toUpperCase();

    // Same serial number cannot be registered twice
    let all = getAllWarranties();
    for (let i = 0; i < all.length; i++) {
      if (all[i].serial === serial) {
        alert("This serial number is already registered.");
        return;
      }
    }

    saveWarranty({
      serial: serial,
      product: product.value,
      customerId: customer.value,
      invoice: invoiceNo.value.trim(),
      purchase: purchaseDate.value,
      months: Number(months.value),
      expiry: expiryDate.value
    });

    // Go to the dashboard, the new row is in Recent Warranty Registrations
    window.location.href = "officer_dashboard.html?saved=1";
  });
}


// ---------- 4. Warranty Certificate ----------

let certForm = document.getElementById("certForm");

if (certForm) {
  certForm.addEventListener("submit", function (event) {
    event.preventDefault();   // stops page reload on submit

    let serial = document.getElementById("certInput").value.trim().toUpperCase();
    let message = document.getElementById("certMsg");
    document.getElementById("certificate").style.display = "none";

    if (serial === "") {
      message.innerHTML = "Type a serial number first.";
      return;
    }

    // Look for the serial number
    let w = null;
    let all = getAllWarranties();
    for (let i = 0; i < all.length; i++) {
      if (all[i].serial === serial) {
        w = all[i];
      }
    }

    if (w === null) {
      message.innerHTML = "Warranty Not Found!";
      return;
    }

    let c = findCustomer(w.customerId);
    message.innerHTML = "";
    document.getElementById("cSerial").innerHTML = w.serial;
    document.getElementById("cProduct").innerHTML = w.product;
    document.getElementById("cInvoice").innerHTML = w.invoice;
    document.getElementById("cCustomer").innerHTML = c.name + " (" + c.id + ")";
    document.getElementById("cPhone").innerHTML = c.phone;
    document.getElementById("cPurchase").innerHTML = w.purchase;
    document.getElementById("cPeriod").innerHTML = w.months + " months";
    document.getElementById("cExpiry").innerHTML = w.expiry;
    document.getElementById("cStatus").innerHTML = statusBadge(w) + " " + daysText(w);
    document.getElementById("certificate").style.display = "block";
  });
}


// ---------- 5. Sales Report ----------

function showSalesReport() {
  let all = getAllWarranties();

  // Table 1: by product
  let text = "";
  let totalAll = 0;
  let totalActive = 0;
  let totalExpiring = 0;
  let totalExpired = 0;

  for (let p = 0; p < products.length; p++) {
    let count = 0;
    let active = 0;
    let expiring = 0;
    let expired = 0;

    for (let i = 0; i < all.length; i++) {
      if (all[i].product === products[p].name) {
        count++;
        let status = getStatus(all[i]);
        if (status === "active") { active++; }
        else if (status === "expiring") { expiring++; }
        else { expired++; }
      }
    }

    text += "<tr><td>" + products[p].name + "</td><td>" + count + "</td><td>" + active +
            "</td><td>" + expiring + "</td><td>" + expired + "</td></tr>";
    totalAll += count;
    totalActive += active;
    totalExpiring += expiring;
    totalExpired += expired;
  }

  text += "<tr><td><b>Total</b></td><td><b>" + totalAll + "</b></td><td><b>" + totalActive +
          "</b></td><td><b>" + totalExpiring + "</b></td><td><b>" + totalExpired + "</b></td></tr>";
  document.getElementById("productBody").innerHTML = text;

  // Table 2: last 6 months (by purchase date)
  text = "";
  for (let m = 0; m < 6; m++) {
    let month = addMonths(today.substring(0, 8) + "01", -m).substring(0, 7);   // example: 2026-12
    let counts = [0, 0, 0];

    for (let i = 0; i < all.length; i++) {
      if (all[i].purchase.substring(0, 7) === month) {
        for (let p = 0; p < products.length; p++) {
          if (all[i].product === products[p].name) {
            counts[p]++;
          }
        }
      }
    }

    text += "<tr><td>" + month + "</td><td>" + counts[0] + "</td><td>" + counts[1] + "</td><td>" +
            counts[2] + "</td><td><b>" + (counts[0] + counts[1] + counts[2]) + "</b></td></tr>";
  }
  document.getElementById("monthBody").innerHTML = text;
}

if (document.getElementById("productBody")) {
  showSalesReport();
}