<?php
// NEW: AdminController.php - the PHP part (checks, redirects) of the old pages/admin_*.php files.
require_once __DIR__ . "/Controller.php";

class AdminController extends Controller {
    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    // NEW: was pages/admin_dashboard.php   (URL: index.php?page=admin_dashboard)
    public function dashboard() {
        // Database connection and admin authentication
        require_login("admin");

        // Summary cards
        $total_users = $this->model->countUsers();

        $total_roles = $this->model->countRoles();

        $active_warranties = $this->model->countActiveWarranties();

        $expiring_warranties = $this->model->countExpiringWarranties();

        $open_claims = $this->model->countOpenClaims();

        // Claims by status
        $status_count = [
            "Pending" => 0,
            "In Service" => 0,
            "Repaired" => 0,
            "Replaced" => 0,
            "Rejected" => 0,
            "Delivered" => 0
        ];

        $result = $this->model->claimsByStatus();

        while ($row = $result->fetch_assoc()) {
            $status_count[$row["status"]] = $row["total"];
        }

        // Bar labels, values and colours
        $bars = [
            ["Pending", $status_count["Pending"], "admin-fill-pending"],
            ["In Service", $status_count["In Service"], "admin-fill-service"],
            ["Repaired / Replaced", $status_count["Repaired"] + $status_count["Replaced"], "admin-fill-done"],
            ["Rejected", $status_count["Rejected"], "admin-fill-rejected"]
        ];

        // Technician workload
        $technicians = $this->model->technicianWorkload();

        // Load dashboard header
        $page_title = "Administrator Dashboard";
        $active_menu = "dashboard";

        // NEW: the HTML part is in views/admin/dashboard.php
        $this->render("admin/dashboard", compact(
            "total_users", "total_roles", "active_warranties", "expiring_warranties", "open_claims",
            "bars", "technicians", "page_title", "active_menu"
        ));
    }

    // NEW: was pages/admin_users.php   (URL: index.php?page=admin_users)
    public function users($errors = [], $old = []) {
        // User management
        require_login("admin");

        // Form errors and old values
        $errors = $errors ?? [];
        $old = $old ?? [];

        $role_names = ["officer" => "Sales & Warranty Officer", "technician" => "Service Technician"];

        // Load account for editing
        if (count($old) == 0 && isset($_GET["edit"])) {
            $edit_id = filter_var($_GET["edit"], FILTER_VALIDATE_INT);
            if ($edit_id !== false) {
                $row = $this->model->findStaff($edit_id);

                if ($row !== null) {
                    $old = [
                        "user_id" => $row["user_id"],
                        "name"    => $row["full_name"],
                        "email"   => $row["email"],
                        "phone"   => $row["phone"],
                        "role"    => $row["role"]
                    ];
                }
            }
        }

        // Check edit mode
        $editing = ($old["user_id"] ?? "") !== "";

        // Staff accounts
        $staff = $this->model->allStaff();

        $page_title = "User & Role Management";
        $active_menu = "users";

        // NEW: the HTML part is in views/admin/users.php
        $this->render("admin/users", compact("errors", "old", "role_names", "editing", "staff", "page_title", "active_menu"));
    }

    // NEW: was pages/admin_users_process.php   (URL: index.php?page=admin_users_process)
    public function usersProcess() {
        // User management
        require_login("admin");

        // Allow POST requests only
        if ($_SERVER["REQUEST_METHOD"] != "POST") {
            header("Location: index.php?page=admin_users");
            exit();
        }

        // Get form action and user ID
        $action = test_input($_POST["action"] ?? "");
        $user_id = filter_var($_POST["user_id"] ?? "", FILTER_VALIDATE_INT);

        // Activate / Deactivate account
        if ($action == "toggle" && $user_id !== false) {
            $this->model->toggleStatus($user_id);

            $_SESSION["flash"] = ["type" => "success", "text" => "Account status changed."];
            header("Location: index.php?page=admin_users");
            exit();
        }

        // Reset password
        if ($action == "reset" && $user_id !== false) {
            $temp_password = "Temp" . random_int(1000, 9999);
            $hash = password_hash($temp_password, PASSWORD_DEFAULT);

            $this->model->resetPassword($hash, $user_id);

            $_SESSION["flash"] = ["type" => "success", "text" => "Password reset. New temporary password: " . $temp_password];
            header("Location: index.php?page=admin_users");
            exit();
        }

        // Create / Update account
        if ($action != "save") {
            header("Location: index.php?page=admin_users");
            exit();
        }

        $errors = [];
        $editing = ($user_id !== false);

        // Collect form values
        $name = test_input($_POST["name"] ?? "");
        $email = test_input($_POST["email"] ?? "");
        $phone = test_input($_POST["phone"] ?? "");
        $role = test_input($_POST["role"] ?? "");
        $password = $_POST["password"] ?? "";
        if (!is_string($password)) {
            $password = "";
        }

        // Validate name
        if ($name === "") {
            $errors["name"] = "Name is required.";
        } elseif (!preg_match("/^[a-zA-Z' .-]+$/", $name)) {
            $errors["name"] = "Only letters and spaces are allowed.";
        } elseif (strlen($name) < 3) {
            $errors["name"] = "Name must be at least 3 characters.";
        }

        // Validate email
        if ($email === "") {
            $errors["email"] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "Invalid email format.";
        } else {
            $check_id = $editing ? $user_id : 0;
            if ($this->model->emailTaken($email, $check_id)) {
                $errors["email"] = "This email is already used.";
            }
        }

        // Validate phone
        if ($phone === "") {
            $errors["phone"] = "Phone number is required.";
        } elseif (!preg_match("/^01[3-9][0-9]{8}$/", $phone)) {
            $errors["phone"] = "Use the format 01XXXXXXXXX (11 digits).";
        }

        // Validate role
        if ($role === "") {
            $errors["role"] = "Please select a role.";
        } elseif (!in_array($role, ["officer", "technician"], true)) {
            $errors["role"] = "Invalid role.";
        }

        // Validate password
        if (!$editing && $password === "") {
            $errors["password"] = "Password is required.";
        } elseif ($password !== "" && strlen($password) < 6) {
            $errors["password"] = "Password must be at least 6 characters.";
        }

        // Save account if there are no errors
        if (count($errors) == 0) {

            if (!$editing) {
                // Create new account
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $this->model->createStaff($name, $email, $hash, $role, $phone);
                $message = "Account created for " . $name . ".";

            } elseif ($password === "") {
                // Update without changing password
                $this->model->updateStaff($name, $email, $phone, $role, $user_id);
                $message = "Account of " . $name . " updated.";

            } else {
                // Update with new password
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $this->model->updateStaffWithPassword($name, $email, $phone, $role, $hash, $user_id);
                $message = "Account of " . $name . " updated with a new password.";
            }

            // Redirect after saving
            $_SESSION["flash"] = ["type" => "success", "text" => $message];
            header("Location: index.php?page=admin_users");
            exit();
        }

        // Return to form with errors and old values
        $old = [
            "user_id" => $editing ? $user_id : "",
            "name"    => $name,
            "email"   => $email,
            "phone"   => $phone,
            "role"    => $role
        ];
        $this->users($errors, $old);
    }

    // NEW: was pages/admin_check_email.php   (URL: index.php?page=admin_check_email)
    public function checkEmail() {
        // Check email availability
        require_login("admin");

        // Set JSON response
        header("Content-Type: application/json");

        // Get email and user ID
        $email = test_input($_GET["email"] ?? "");
        $user_id = filter_var($_GET["user_id"] ?? "", FILTER_VALIDATE_INT);

        if ($user_id === false) {
            $user_id = 0;
        }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["available" => false, "message" => "Invalid email format."]);
            exit();
        }

        // Check duplicate email
        $used = $this->model->emailTaken($email, $user_id);

        // Return result
        if ($used) {
            echo json_encode(["available" => false, "message" => "This email is already used."]);
        } else {
            echo json_encode(["available" => true, "message" => "This email is available."]);
        }
    }

    // NEW: was pages/admin_products.php   (URL: index.php?page=admin_products)
    public function products($errors = [], $old = []) {
        // Product management
        require_login("admin");

        // Form errors and old values
        $errors = $errors ?? [];
        $old = $old ?? [];

        $categories = ["Television", "Refrigerator", "Washing Machine", "Air Conditioner", "Laptop", "Mobile Phone", "Other"];

        // Load product for editing
        if (count($old) == 0 && isset($_GET["edit"])) {
            $edit_id = filter_var($_GET["edit"], FILTER_VALIDATE_INT);
            if ($edit_id !== false) {
                $row = $this->model->findProduct($edit_id);

                if ($row !== null) {
                    $old = [
                        "product_id" => $row["product_id"],
                        "name"       => $row["name"],
                        "brand"      => $row["brand"],
                        "model"      => $row["model"],
                        "category"   => $row["category"],
                        "price"      => $row["price"],
                        "months"     => $row["default_warranty_months"]
                    ];
                }
            }
        }

        // Check edit mode
        $editing = ($old["product_id"] ?? "") !== "";

        // Products and warranty counts
        $products = $this->model->allProducts();

        $page_title = "Product Catalogue";
        $active_menu = "products";

        // NEW: the HTML part is in views/admin/products.php
        $this->render("admin/products", compact("errors", "old", "categories", "editing", "products", "page_title", "active_menu"));
    }

    // NEW: was pages/admin_products_process.php   (URL: index.php?page=admin_products_process)
    public function productsProcess() {
        // Product form processing
        require_login("admin");

        // Allow POST requests only
        if ($_SERVER["REQUEST_METHOD"] != "POST") {
            header("Location: index.php?page=admin_products");
            exit();
        }

        $action = test_input($_POST["action"] ?? "");
        $product_id = filter_var($_POST["product_id"] ?? "", FILTER_VALIDATE_INT);

        $categories = ["Television", "Refrigerator", "Washing Machine", "Air Conditioner", "Laptop", "Mobile Phone", "Other"];

        // Delete product
        if ($action == "delete" && $product_id !== false) {
            $used = $this->model->countProductWarranties($product_id);

            if ($used > 0) {
                $_SESSION["flash"] = ["type" => "error", "text" => "Cannot delete: " . $used . " warranties use this product."];
            } else {
                $this->model->deleteProduct($product_id);

                $_SESSION["flash"] = ["type" => "success", "text" => "Product deleted."];
            }

            header("Location: index.php?page=admin_products");
            exit();
        }

        // Only save action is allowed below
        if ($action != "save") {
            header("Location: index.php?page=admin_products");
            exit();
        }

        $errors = [];
        $editing = ($product_id !== false);

        // Collect form values
        $name = test_input($_POST["name"] ?? "");
        $brand = test_input($_POST["brand"] ?? "");
        $model = test_input($_POST["model"] ?? "");
        $category = test_input($_POST["category"] ?? "");
        $price_text = test_input($_POST["price"] ?? "");
        $months_text = test_input($_POST["months"] ?? "");

        // Validate product name
        if ($name === "") {
            $errors["name"] = "Product name is required.";
        } elseif (preg_match("/[<>]/", $name)) {
            $errors["name"] = "HTML tags are not allowed.";
        } elseif (strlen($name) < 2) {
            $errors["name"] = "Name must be at least 2 characters.";
        }

        // Validate brand
        if ($brand === "") {
            $errors["brand"] = "Brand is required.";
        } elseif (!preg_match("/^[a-zA-Z0-9 ]+$/", $brand)) {
            $errors["brand"] = "Only letters, numbers and spaces are allowed.";
        }

        // Validate unique model
        if ($model === "") {
            $errors["model"] = "Model is required.";
        } elseif (!preg_match("/^[a-zA-Z0-9-]+$/", $model)) {
            $errors["model"] = "Only letters, numbers and - are allowed.";
        } else {
            $check_id = $editing ? $product_id : 0;
            if ($this->model->modelTaken($model, $check_id)) {
                $errors["model"] = "This model is already in the catalogue.";
            }
        }

        // Validate category
        if ($category === "") {
            $errors["category"] = "Please select a category.";
        } elseif (!in_array($category, $categories, true)) {
            $errors["category"] = "Invalid category.";
        }

        // Validate price
        $price = filter_var($price_text, FILTER_VALIDATE_FLOAT);

        if ($price_text === "") {
            $errors["price"] = "Price is required.";
        } elseif ($price === false || $price <= 0) {
            $errors["price"] = "Price must be a number greater than 0.";
        }

        // Validate warranty months
        $months = filter_var($months_text, FILTER_VALIDATE_INT, ["options" => ["min_range" => 1, "max_range" => 120]]);

        if ($months_text === "") {
            $errors["months"] = "Warranty months is required.";
        } elseif ($months === false) {
            $errors["months"] = "Must be a whole number from 1 to 120.";
        }

        // Insert or update product
        if (count($errors) == 0) {
            if (!$editing) {
                $this->model->createProduct($name, $brand, $model, $category, $price, $months);
                $message = $name . " added to the catalogue.";
            } else {
                $this->model->updateProduct($name, $brand, $model, $category, $price, $months, $product_id);
                $message = $name . " updated.";
            }

            $_SESSION["flash"] = ["type" => "success", "text" => $message];
            header("Location: index.php?page=admin_products");
            exit();
        }

        // Return to form with old values and errors
        $old = [
            "product_id" => $editing ? $product_id : "",
            "name"       => $name,
            "brand"      => $brand,
            "model"      => $model,
            "category"   => $category,
            "price"      => $price_text,
            "months"     => $months_text
        ];

        $this->products($errors, $old);
    }

    // NEW: was pages/admin_claims_queue.php   (URL: index.php?page=admin_claims_queue)
    public function claimsQueue() {
        // Claims queue management
        require_login("admin");

        // Load claims with customer, product and technician details
        $claims = $this->model->allClaims();

        // Load active technicians
        $technicians = $this->model->activeTechnicians();

        // Calculate claim counts
        $pending = 0;
        $unassigned = 0;
        $in_service = 0;

        foreach ($claims as $c) {
            if ($c["status"] == "Pending") {
                $pending++;

                if ($c["assigned_technician_id"] === null) {
                    $unassigned++;
                }
            }

            if ($c["status"] == "In Service") {
                $in_service++;
            }
        }

        $page_title = "Claims Queue";
        $active_menu = "claims";

        // NEW: the HTML part is in views/admin/claims_queue.php
        $this->render("admin/claims_queue", compact(
            "claims", "technicians", "pending", "unassigned", "in_service", "page_title",
            "active_menu"
        ));
    }

    // NEW: was pages/admin_claims_process.php   (URL: index.php?page=admin_claims_process)
    public function claimsProcess() {
        // Assign technician to a Pending claim
        require_login("admin");

        if ($_SERVER["REQUEST_METHOD"] != "POST") {
            header("Location: index.php?page=admin_claims_queue");
            exit();
        }

        $errors = [];

        // Collect and validate IDs
        $claim_id = filter_var($_POST["claim_id"] ?? "", FILTER_VALIDATE_INT);
        $technician_id = filter_var($_POST["technician_id"] ?? "", FILTER_VALIDATE_INT);

        if ($claim_id === false) {
            $errors["claim"] = "Invalid claim.";
        }

        if ($technician_id === false) {
            $errors["technician"] = "Please select a technician first.";
        } else {
            // Check whether technician exists and is active
            $tech = $this->model->findActiveTechnician($technician_id);

            if ($tech === null) {
                $errors["technician"] = "Invalid technician.";
            }
        }

        // Assign technician if validation passes
        if (count($errors) == 0) {
            $changed = $this->model->assignTechnician($technician_id, $claim_id);

            if ($changed > 0) {
                $_SESSION["flash"] = [
                    "type" => "success",
                    "text" => "CLM-" . $claim_id . " assigned to " . $tech["full_name"] . "."
                ];
            } else {
                $_SESSION["flash"] = [
                    "type" => "error",
                    "text" => "This claim is not Pending (or is already assigned to that technician)."
                ];
            }
        } else {
            $_SESSION["flash"] = [
                "type" => "error",
                "text" => implode(" ", $errors)
            ];
        }

        header("Location: index.php?page=admin_claims_queue");
        exit();
    }

    // NEW: was pages/admin_reports.php   (URL: index.php?page=admin_reports)
    public function reports() {
        // System reports
        require_login("admin");

        // Warranty expiry report
        $warranties = $this->model->allWarranties();

        $count = ["Active" => 0, "Expiring Soon" => 0, "Expired" => 0];

        foreach ($warranties as $i => $w) {
            $status = warranty_status($w["expiry_date"]);
            $warranties[$i]["status"] = $status;
            $warranties[$i]["days"] = days_left($w["expiry_date"]);
            $count[$status]++;
        }

        // Claims by status
        $claim_count = [
            "Pending" => 0,
            "In Service" => 0,
            "Repaired" => 0,
            "Replaced" => 0,
            "Rejected" => 0,
            "Delivered" => 0
        ];

        $result = $this->model->claimsByStatus();

        while ($row = $result->fetch_assoc()) {
            $claim_count[$row["status"]] = $row["total"];
        }

        $total_claims = array_sum($claim_count);

        // Technician workload
        $technicians = $this->model->technicianWorkload();

        // Product-wise service statistics
        $product_stats = $this->model->productStatistics();

        $page_title = "Reports";
        $active_menu = "reports";

        // NEW: the HTML part is in views/admin/reports.php
        $this->render("admin/reports", compact(
            "warranties", "count", "claim_count", "total_claims", "technicians", "product_stats",
            "page_title", "active_menu"
        ));
    }

    // NEW: was pages/admin_search_suggest.php   (URL: index.php?page=admin_search_suggest)
    public function searchSuggest() {
        // AJAX search suggestions
        require_login("admin");

        header("Content-Type: application/json");

        $type = test_input($_GET["type"] ?? "");
        $q = test_input($_GET["q"] ?? "");

        // Return empty list if search is blank
        if ($q === "") {
            echo json_encode([]);
            exit();
        }

        $like = "%" . addcslashes($q, "%_") . "%";

        $suggestions = $this->model->searchSuggestions($type, $like);

        echo json_encode($suggestions);
    }
}
