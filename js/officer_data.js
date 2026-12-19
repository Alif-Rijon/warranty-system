// officer_data.js - sample data for the Sales Officer pages (no database yet).
// Link this file BEFORE officer.js in every officer page.

let recentLimit = 3;   // how many rows "Recent Warranty Registrations" shows


// ---------- Date helpers (dates are written as text: 2026-12-09) ----------

function toDate(text) {
  let parts = text.split("-");
  return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
}

function dateText(d) {
  let month = d.getMonth() + 1;
  let day = d.getDate();
  if (month < 10) { month = "0" + month; }
  if (day < 10) { day = "0" + day; }
  return d.getFullYear() + "-" + month + "-" + day;
}

function addDays(text, n) {
  let d = toDate(text);
  d.setDate(d.getDate() + n);
  return dateText(d);
}

function addMonths(text, n) {
  let d = toDate(text);
  d.setMonth(d.getMonth() + n);
  return dateText(d);
}

let today = dateText(new Date());


// ---------- Products ----------

let products = [
  { name: "Laptop",     code: "LAP", months: 24 },
  { name: "Mobile",     code: "MOB", months: 12 },
  { name: "Television", code: "TV",  months: 24 }
];

function findProduct(name) {
  for (let i = 0; i < products.length; i++) {
    if (products[i].name === name) {
      return products[i];
    }
  }
  return null;
}


// ---------- Customers (120) ----------

let firstNames = ["Rahim", "Karim", "Sumon", "Nusrat", "Farhana", "Tanvir", "Mehedi", "Sadia", "Imran", "Jannat",
                  "Rakib", "Sharmin", "Arif", "Mitu", "Shakil", "Lamia", "Nayeem", "Tania", "Faisal", "Ritu"];
let lastNames = ["Ahmed", "Islam", "Khan", "Chowdhury", "Sarker", "Uddin"];
let areas = ["Mirpur, Dhaka", "Uttara, Dhaka", "Dhanmondi, Dhaka", "Agrabad, Chattogram", "Khulshi, Chattogram",
             "Zindabazar, Sylhet", "Boalia, Rajshahi", "Sonadanga, Khulna", "Cantonment, Cumilla", "Kotwali, Bogura"];

let customers = [
  { id: "C-001", name: "Humaira Hossain", phone: "01711-223344", email: "humaira@example.com", address: "Mirpur, Dhaka" },
  { id: "C-002", name: "Hamim Hossain",   phone: "01819-556677", email: "hamim@example.com",   address: "Uttara, Dhaka" },
  { id: "C-003", name: "Rifat Hosen",     phone: "01911-889900", email: "rifat@example.com",   address: "Agrabad, Chattogram" }
];

// 117 more customers: C-004 ... C-120
for (let i = 0; i < 117; i++) {
  let first = firstNames[i % 20];
  let last = lastNames[(i - (i % 20)) / 20];
  let number = i + 4;
  let id = "C-" + number;
  if (number < 10) { id = "C-00" + number; }
  else if (number < 100) { id = "C-0" + number; }

  customers.push({
    id: id,
    name: first + " " + last,
    phone: "01" + (7 + (i % 3)) + (10 + (i % 90)) + "-" + (100000 + (i * 7919) % 900000),
    email: first.toLowerCase() + "." + last.toLowerCase() + "@example.com",
    address: areas[i % 10]
  });
}

function findCustomer(id) {
  for (let i = 0; i < customers.length; i++) {
    if (customers[i].id === id) {
      return customers[i];
    }
  }
  return null;
}


// ---------- Warranties (120 = 85 active + 15 expiring + 20 expired) ----------

// Give the purchase date OR the expiry date. Write "" for the one you do not know.
function makeWarranty(serial, productName, customerId, invoice, purchase, expiry) {
  let months = findProduct(productName).months;
  if (purchase === "") {
    purchase = addMonths(expiry, -months);
  } else {
    expiry = addMonths(purchase, months);
  }
  return {
    serial: serial,
    product: productName,
    customerId: customerId,
    invoice: invoice,
    purchase: purchase,
    months: months,
    expiry: expiry
  };
}

let baseWarranties = [
  makeWarranty("LAP001", "Laptop",     "C-001", "INV-2026-0410", "2026-10-10", ""),
  makeWarranty("MOB002", "Mobile",     "C-002", "INV-2025-0318", "", addDays(today, 16)),
  makeWarranty("TV003",  "Television", "C-003", "INV-2026-0422", "2026-10-15", ""),
  makeWarranty("MOB005", "Mobile",     "C-003", "INV-2025-0207", "", addDays(today, -95)),
  makeWarranty("LAP004", "Laptop",     "C-002", "INV-2024-0911", "", addDays(today, -55))
];

// 115 more warranties for customers C-004 ... C-118
// 83 active + 14 expiring + 18 expired (mixed order)
let statusList = [];
for (let i = 0; i < 83; i++) { statusList.push("active"); }
for (let i = 0; i < 14; i++) { statusList.push("expiring"); }
for (let i = 0; i < 18; i++) { statusList.push("expired"); }

let activeCount = 0;
let expiringCount = 0;
let expiredCount = 0;

for (let j = 0; j < 115; j++) {
  let status = statusList[(j * 37) % 115];
  let product = products[j % 3];
  let expiry = "";

  if (status === "active") {
    expiry = addDays(today, 31 + activeCount * 7);
    activeCount++;
  } else if (status === "expiring") {
    expiry = addDays(today, 1 + expiringCount * 2);
    expiringCount++;
  } else {
    expiry = addDays(today, -(1 + expiredCount * 20));
    expiredCount++;
  }

  baseWarranties.push(makeWarranty(
    product.code + (101 + j),
    product.name,
    customers[j + 3].id,
    "INV-2026-" + (1000 + j),
    "",
    expiry
  ));
}


// ---------- Saved registrations (kept in the browser, so every page can see them) ----------

function getSaved() {
  try {
    let text = localStorage.getItem("officerSaved");
    if (text === null) {
      return [];
    }
    return JSON.parse(text);
  } catch (error) {
    return [];
  }
}

function saveWarranty(w) {
  try {
    let list = getSaved();
    list.push(w);
    localStorage.setItem("officerSaved", JSON.stringify(list));
  } catch (error) {
    alert("Could not save in this browser.");
  }
}

function getAllWarranties() {
  return baseWarranties.concat(getSaved());
}

// All warranties of one customer
function warrantiesOf(customerId) {
  let all = getAllWarranties();
  let list = [];
  for (let i = 0; i < all.length; i++) {
    if (all[i].customerId === customerId) {
      list.push(all[i]);
    }
  }
  return list;
}


// ---------- Status helpers ----------

function getDays(w) {
  return Math.round((toDate(w.expiry) - toDate(today)) / 86400000);
}

function getStatus(w) {
  let days = getDays(w);
  if (days < 0) {
    return "expired";
  } else if (days <= 30) {
    return "expiring";
  } else {
    return "active";
  }
}

function statusBadge(w) {
  let status = getStatus(w);
  let label = "Active";
  if (status === "expiring") { label = "Expiring Soon"; }
  if (status === "expired") { label = "Expired"; }
  return '<span class="badge badge-' + status + '">' + label + "</span>";
}

function daysText(w) {
  let days = getDays(w);
  if (days < 0) {
    return (-days) + " days ago";
  }
  return days + " days left";
}

// Newest saved registrations first, then the 3 default ones
function getRecent() {
  let saved = getSaved();
  let list = [];
  for (let i = saved.length - 1; i >= 0; i--) {
    list.push(saved[i]);
  }
  for (let i = 0; i < 3; i++) {
    list.push(baseWarranties[i]);
  }
  return list.slice(0, recentLimit);
}