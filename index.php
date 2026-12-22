<?php
// NEW: index.php - FRONT CONTROLLER (router).
// Every request comes here first. It decides which controller method runs.
// Example: index.php?page=admin_users -> AdminController -> users()
require_once __DIR__ . "/includes/auth.php";
require_once __DIR__ . "/includes/functions.php";
require_once __DIR__ . "/includes/customer_helpers.php";
require_once __DIR__ . "/includes/technician_helpers.php";

// This table lists the ONLY allowed pages:  page => [controller, method]
$routes = [
    // Member 1 (login, logout), Member 3 (forgot password)
    "login"                       => ["Auth", "login"],
    "login_process"               => ["Auth", "loginProcess"],
    "logout"                      => ["Auth", "logout"],
    "forgot_password"             => ["Auth", "forgotPassword"],

    // Member 3 (common pages for every role)
    "profile"                     => ["Account", "profile"],
    "change_password"             => ["Account", "changePassword"],

    // Member 1
    "admin_dashboard"             => ["Admin", "dashboard"],
    "admin_users"                 => ["Admin", "users"],
    "admin_users_process"         => ["Admin", "usersProcess"],
    "admin_check_email"           => ["Admin", "checkEmail"],
    "admin_products"              => ["Admin", "products"],
    "admin_products_process"      => ["Admin", "productsProcess"],
    "admin_claims_queue"          => ["Admin", "claimsQueue"],
    "admin_claims_process"        => ["Admin", "claimsProcess"],
    "admin_reports"               => ["Admin", "reports"],
    "admin_search_suggest"        => ["Admin", "searchSuggest"],

    // Member 2
    "officer_dashboard"           => ["Officer", "dashboard"],
    "officer_customers"           => ["Officer", "customers"],
    "officer_customer_search"     => ["Officer", "customerSearch"],
    "officer_register_warranty"   => ["Officer", "registerWarranty"],
    "officer_serial_check"        => ["Officer", "serialCheck"],
    "officer_certificate"         => ["Officer", "certificate"],
    "officer_sales_report"        => ["Officer", "salesReport"],
    "officer_login"               => ["Officer", "login"],
    "officer_logout"              => ["Officer", "logout"],

    // Member 3
    "technician_dashboard"        => ["Technician", "dashboard"],
    "technician_jobs"             => ["Technician", "jobs"],
    "technician_service_log"      => ["Technician", "serviceLog"],

    // Member 4
    "customer_dashboard"          => ["Customer", "dashboard"],
    "customer_warranties"         => ["Customer", "warranties"],
    "customer_warranty_search"    => ["Customer", "warrantySearch"],
    "customer_submit_claim"       => ["Customer", "submitClaim"],
    "customer_claim_process"      => ["Customer", "claimProcess"],
    "customer_claims"             => ["Customer", "claims"],
    "customer_register"           => ["Customer", "register"],
    "customer_register_process"   => ["Customer", "registerProcess"],
    "public_check"                => ["Customer", "publicCheck"]
];

$page = $_GET["page"] ?? "home";

// Landing page: needs no database
if ($page === "home") {
    require __DIR__ . "/views/home.php";
    exit();
}

// Unknown page
if (!is_string($page) || !isset($routes[$page])) {
    http_response_code(404);
    exit("Page not found.");
}

require_once __DIR__ . "/includes/db.php";   // $conn (mysqli) and $pdo (PDO)

list($name, $method) = $routes[$page];
require_once __DIR__ . "/models/" . $name . "Model.php";
require_once __DIR__ . "/controllers/" . $name . "Controller.php";

// Technician and Account models use PDO, the others use mysqli
$db = in_array($name, ["Technician", "Account"], true) ? $pdo : $conn;

$model_class = $name . "Model";
$controller_class = $name . "Controller";
$controller = new $controller_class(new $model_class($db));
$controller->$method();
