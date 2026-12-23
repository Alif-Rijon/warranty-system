<?php
// OfficerController.php - CONTROLLER. Owner: Member 2
// Takes the request, asks OfficerModel for data, then shows a view or redirects.
require_once __DIR__ . "/Controller.php";

class OfficerController extends Controller {
    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    // Every officer page calls this first (was includes/officer_check.php)
    private function requireOfficer() {
        if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "officer") {
            header("Location: index.php?page=login");   // not logged in as officer
            exit;
        }
    }

    // index.php?page=officer_dashboard
    public function dashboard() {
        $this->requireOfficer();

        // ---------- Numbers on the four cards ----------
        $totalCustomers = $this->model->countCustomers();

        $count = $this->model->countWarranties();

        // ---------- Which card was clicked? (?list=all / active / expiring / expired) ----------
        $list = "";
        if (isset($_GET["list"])) {
            $list = $_GET["list"];
        }

        $titles = array(
            "all"      => "All Customers",
            "active"   => "Active Warranty",
            "expiring" => "Expiring Soon (next 30 days)",
            "expired"  => "Expired Warranty"
        );

        $listRows = null;
        if ($list === "all") {
            $listRows = $this->model->customerList();
        } elseif ($list === "active" || $list === "expiring" || $list === "expired") {
            $listRows = $this->model->warrantyList($list);
        }

        // ---------- Recent registrations (newest first, 3 rows) ----------
        $recent = $this->model->recentWarranties();

        // message saved in the session by the Register page (shown once, then removed)
        $flash = "";
        if (isset($_SESSION["flash"])) {
            $flash = $_SESSION["flash"];
            unset($_SESSION["flash"]);
        }

        $pageTitle = "Officer Dashboard";
        $active = "officer_dashboard";

        $this->render("officer/dashboard", compact(
            "totalCustomers", "count", "list", "titles", "listRows", "recent", "flash", "pageTitle",
            "active"
        ));
    }

    // index.php?page=officer_customers
    public function customers() {
        $this->requireOfficer();

        // ---------- First 10 customers for the table ----------
        $customers = $this->model->firstCustomers();

        $pageTitle = "Customers";
        $active = "officer_customers";

        $this->render("officer/customers", compact("customers", "pageTitle", "active"));
    }

    // index.php?page=officer_customer_search
    public function customerSearch() {
        // officer_customer_search.php - AJAX: find customers and their warranties. Prints JSON.
        // Called by searchCustomer() in js/officer.js.

        header("Content-Type: application/json");

        // only a logged-in officer may use this
        if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "officer") {
            http_response_code(403);
            echo json_encode(array("error" => "Not allowed"));
            exit;
        }

        $q = "";
        if (isset($_GET["q"])) {
            $q = trim($_GET["q"]);
        }

        $data = array();

        if ($q !== "") {
            $data = $this->model->searchCustomers($q);
        }

        echo json_encode($data);
    }

    // index.php?page=officer_register_warranty
    public function registerWarranty() {
        $this->requireOfficer();

        // ---------- Lists for the two drop-downs ----------
        $customers = $this->model->customerOptions();
        $products = $this->model->productOptions();

        // ---------- Form values (empty at first) ----------
        $customerId = "";
        $productId = "";
        $serialNo = "";
        $invoiceNo = "";
        $purchaseDate = "";
        $months = "";
        $errors = array();

        // Opened from the Customers page: ?customer=5 selects that customer
        if (isset($_GET["customer"])) {
            $customerId = $_GET["customer"];
        }

        // ---------- The form was submitted ----------
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $customerId   = trim($_POST["customer"]);
            $productId    = trim($_POST["product"]);
            $serialNo     = strtoupper(trim($_POST["serial_no"]));
            $invoiceNo    = trim($_POST["invoice_no"]);
            $purchaseDate = trim($_POST["purchase_date"]);
            $months       = trim($_POST["months"]);

            // Customer
            if ($customerId === "") {
                $errors["customer"] = "Please select a customer.";
            } else {
                if (!$this->model->customerExists($customerId)) {
                    $errors["customer"] = "This customer does not exist.";
                }
            }

            // Product
            if ($productId === "") {
                $errors["product"] = "Please select a product.";
            } else {
                if (!$this->model->productExists($productId)) {
                    $errors["product"] = "This product does not exist.";
                }
            }

            // Serial number (must be new)
            if ($serialNo === "") {
                $errors["serial_no"] = "Serial number is required.";
            } elseif (!preg_match("/^[A-Z0-9-]+$/", $serialNo)) {
                $errors["serial_no"] = "Use only letters, numbers and dash.";
            } else {
                if ($this->model->serialExists($serialNo)) {
                    $errors["serial_no"] = "This serial number is already registered.";
                }
            }

            // Invoice
            if ($invoiceNo === "") {
                $errors["invoice_no"] = "Invoice number is required.";
            }

            // Purchase date
            if ($purchaseDate === "") {
                $errors["purchase_date"] = "Purchase date is required.";
            } elseif (strtotime($purchaseDate) === false) {
                $errors["purchase_date"] = "Enter a valid date.";
            } elseif ($purchaseDate > date("Y-m-d")) {
                $errors["purchase_date"] = "Purchase date cannot be in the future.";
            }

            // Warranty months
            if ($months === "") {
                $errors["months"] = "Warranty months is required.";
            } elseif (filter_var($months, FILTER_VALIDATE_INT) === false || $months < 1 || $months > 120) {
                $errors["months"] = "Enter a whole number from 1 to 120.";
            }

            // No errors: save, then go to the dashboard (Post / Redirect / Get)
            if (count($errors) === 0) {
                $this->model->createWarranty($serialNo, $productId, $customerId, $invoiceNo, $purchaseDate, $months, $_SESSION["user_id"]);

                $_SESSION["flash"] = "Warranty saved. It is now in Recent Warranty Registrations.";   // shown once on the dashboard
                header("Location: index.php?page=officer_dashboard");
                exit;
            }
        }

        $pageTitle = "Register Warranty";
        $active = "officer_register_warranty";

        $this->render("officer/register_warranty", compact(
            "customers", "products", "customerId", "productId", "serialNo", "invoiceNo",
            "purchaseDate", "months", "errors", "pageTitle", "active"
        ));
    }

    // index.php?page=officer_serial_check
    public function serialCheck() {
        // officer_serial_check.php - AJAX: is this serial number already used?
        // Called by checkSerial() in js/officer.js. Prints JSON.

        header("Content-Type: application/json");

        // only a logged-in officer may use this
        if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "officer") {
            http_response_code(403);
            echo json_encode(array("error" => "Not allowed"));
            exit;
        }

        $serial = "";
        if (isset($_GET["serial"])) {
            $serial = strtoupper(trim($_GET["serial"]));
        }

        $exists = $this->model->serialExists($serial);

        echo json_encode(array("exists" => $exists));
    }

    // index.php?page=officer_certificate
    public function certificate() {
        $this->requireOfficer();

        // ---------- Search by serial number (?serial=LAP001) ----------
        $serial = "";
        $w = null;
        $lastSerial = "";   // the serial searched last time (saved in a cookie)
        if (isset($_COOKIE["last_serial"])) {
            $lastSerial = $_COOKIE["last_serial"];
        }

        if (isset($_GET["serial"])) {
            $serial = strtoupper(trim($_GET["serial"]));

            if ($serial !== "") {
                $w = $this->model->findWarranty($serial);

                // remember this serial for 7 days (cookie). Must be before any HTML is printed.
                setcookie("last_serial", $serial, time() + 7 * 24 * 60 * 60, "/");
            }
        }

        $pageTitle = "Warranty Certificate";
        $active = "officer_certificate";

        $this->render("officer/certificate", compact("serial", "w", "lastSerial", "pageTitle", "active"));
    }

    // index.php?page=officer_sales_report
    public function salesReport() {
        $this->requireOfficer();

        // ---------- Table 1: warranties by product ----------
        $byProduct = $this->model->warrantiesByProduct();

        $sumTotal = 0;
        $sumActive = 0;
        $sumExpiring = 0;
        $sumExpired = 0;

        // ---------- Table 2: registrations in the last 6 months (by purchase date) ----------
        $productNames = $this->model->productNames();

        $months = array();
        for ($i = 0; $i < 6; $i++) {
            $month = date("Y-m", strtotime("-" . $i . " months", strtotime(date("Y-m-01"))));   // example: 2026-12

            $counts = $this->model->countByMonth($month, $productNames);

            $months[$month] = $counts;
        }

        $pageTitle = "Sales Report";
        $active = "officer_sales_report";

        $this->render("officer/sales_report", compact(
            "byProduct", "sumTotal", "sumActive", "sumExpiring", "sumExpired", "productNames",
            "months", "pageTitle", "active"
        ));
    }

    // index.php?page=officer_login
    public function login() {
        // officer_login.php - login page of the Sales Officer (SESSION + "Remember me" COOKIE)

        $error = "";
        $email = "";
        $remember = false;

        // the email saved by the "Remember me" cookie
        if (isset($_COOKIE["remember_email"])) {
            $email = $_COOKIE["remember_email"];
            $remember = true;
        }

        // ---------- The form was submitted ----------
        if ($_SERVER["REQUEST_METHOD"] === "POST") {
            $email = trim($_POST["email"] ?? "");
            $password = $_POST["password"] ?? "";
            $remember = isset($_POST["remember"]);

            if ($email === "" || $password === "") {
                $error = "Email and password are required.";
            } else {
                $user = $this->model->findOfficer($email);

                if ($user !== null && password_verify($password, $user["password_hash"])) {
                    session_regenerate_id(true);               // new session id at login
                    $_SESSION["user_id"] = $user["user_id"];
                    $_SESSION["full_name"] = $user["full_name"];
                    $_SESSION["name"] = $user["full_name"];
                    $_SESSION["role"] = "officer";

                    // Remember me: keep the email in a cookie for 30 days
                    if ($remember) {
                        setcookie("remember_email", $email, time() + 30 * 24 * 60 * 60, "/");
                    } else {
                        setcookie("remember_email", "", time() - 3600, "/");   // delete the cookie
                    }

                    header("Location: index.php?page=officer_dashboard");
                    exit;
                }
                $error = "Wrong email or password.";
            }
        }

        $this->render("officer/login", compact("error", "email", "remember"));
    }

    // index.php?page=officer_logout
    public function logout() {
        // officer_logout.php - ends the session and goes back to the login page
        session_unset();
        session_destroy();
        header("Location: index.php?page=login");
        exit;
    }
}
