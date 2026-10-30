
// 1. Customer Search

function searchCustomers() {

    let input = document.getElementById("customerSearch").value.toLowerCase();

    let table = document.getElementById("customerTable");
    let rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {

        let text = rows[i].innerText.toLowerCase();

        if (text.includes(input)) {
            rows[i].style.display = "";
        } else {
            rows[i].style.display = "none";
        }
    }
}


// 2. Warranty Search

function searchWarranty() {

    let serial = document.getElementById("serialSearch").value;

    let result = document.getElementById("warrantyResult");
    let message = document.getElementById("searchMessage");

    if (serial.toUpperCase() == "LAP001") {

        result.style.display = "block";
        message.innerHTML = "";

    } else {

        result.style.display = "none";
        message.innerHTML = "Warranty Not Found!";

    }
}


// 3. Calculate Expiry Date

let purchase = document.getElementById("purchaseDate");
let period = document.getElementById("warrantyPeriod");
let expiry = document.getElementById("expiryDate");

if (purchase && period) {

    function calculateExpiry() {

        if (purchase.value && period.value) {

            let date = new Date(purchase.value);

            date.setMonth(date.getMonth() + Number(period.value));

            expiry.value = date.toISOString().split("T")[0];

        } else {

            expiry.value = "";

        }
    }

    purchase.addEventListener("change", calculateExpiry);
    period.addEventListener("change", calculateExpiry);
}


// 4. Register Warranty Demo

let form = document.getElementById("warrantyForm");

if (form) {

    form.addEventListener("submit", function(event) {

        event.preventDefault();

        alert("Warranty Registered Successfully!");

        form.reset();
        expiry.value = "";

    });
}


// 5. Warranty Status Filter

function filterWarranty() {

    let filter = document.getElementById("statusFilter").value;

    let table = document.getElementById("expiryTable");
    let rows = table.getElementsByTagName("tr");

    for (let i = 1; i < rows.length; i++) {

        let status = rows[i].getAttribute("data-status");

        if (filter == "all" || filter == status) {

            rows[i].style.display = "";

        } else {

            rows[i].style.display = "none";

        }
    }
}
