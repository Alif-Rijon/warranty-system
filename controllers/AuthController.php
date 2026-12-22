<?php
// NEW: AuthController.php - the PHP part (checks, redirects) of the old pages/login, login_process, logout and forgot_password files.
require_once __DIR__ . "/Controller.php";

class AuthController extends Controller {
    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    // NEW: was pages/login.php   (URL: index.php?page=login)
    public function login($errors = [], $old = []) {
        $errors = $errors ?? [];
        $old = $old ?? [];

        $remembered_email = $_COOKIE["remember_email"] ?? "";
        if (!is_string($remembered_email)) {
            $remembered_email = "";
        }

        if (!isset($old["email"])) {
            $roles = ["admin", "officer", "technician", "customer"];
            if (in_array($_GET["role"] ?? "", $roles, true)) {
                $old["email"] = $_GET["role"] . "@warrantydesk.com";
            } else {

                $old["email"] = $remembered_email;
            }
        }

        if (isset($_POST["email"])) {
            $remember_checked = isset($_POST["remember"]);
        } else {
            $remember_checked = ($remembered_email !== "");
        }

        // NEW: the HTML part is in views/auth/login.php
        $this->render("auth/login", compact("errors", "old", "remember_checked"));
    }

    // NEW: was pages/login_process.php   (URL: index.php?page=login_process)
    public function loginProcess() {
        if ($_SERVER["REQUEST_METHOD"] != "POST") {
            header("Location: index.php?page=login");
            exit();
        }

        $errors = [];

        $email = test_input($_POST["email"] ?? "");
        $password = $_POST["password"] ?? "";        
        if (!is_string($password)) {
            $password = "";
        }

        if ($email === "") {
            $errors["email"] = "Email is required.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors["email"] = "Invalid email format.";
        }

        if ($password === "") {
            $errors["password"] = "Password is required.";
        }

        if (count($errors) == 0) {
            $user = $this->model->findByEmail($email);

            if ($user === null || !password_verify($password, $user["password_hash"])) {
                $errors["login"] = "Wrong email or password.";
            } elseif ($user["account_status"] != "active") {
                $errors["login"] = "This account is deactivated. Contact the administrator.";
            }
        }

        if (count($errors) == 0) {
            session_regenerate_id(true);              
            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["full_name"];
            $_SESSION["full_name"] = $user["full_name"];   // NEW: officer and technician pages use this name
            $_SESSION["role"] = $user["role"];

            // "Remember me": keep the email in a cookie for 30 days, or delete the cookie
            if (isset($_POST["remember"])) {
                setcookie("remember_email", $email, time() + (30 * 24 * 60 * 60), "/");
            } else {
                setcookie("remember_email", "", time() - 3600, "/");   
            }


            $dashboards = [
                "admin"      => "index.php?page=admin_dashboard",
                "officer"    => "index.php?page=officer_dashboard",
                "technician" => "index.php?page=technician_dashboard",
                "customer"   => "index.php?page=customer_dashboard"
            ];
            header("Location: " . $dashboards[$user["role"]]);
            exit();
        }

        $old = ["email" => $email];
        $this->login($errors, $old);
    }

    // NEW: was pages/logout.php   (URL: index.php?page=logout)
    public function logout() {
        $_SESSION = [];        
        session_destroy();     
        header("Location: index.php?page=login");
        exit();
    }

    // NEW: was pages/forgot_password.php   (URL: index.php?page=forgot_password)
    public function forgotPassword() {
        $error = '';
        $message = '';
        $email = '';

        if (empty($_SESSION['forgot_csrf'])) {
            $_SESSION['forgot_csrf'] = bin2hex(random_bytes(32));
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $sentToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';

            if (!hash_equals($_SESSION['forgot_csrf'], $sentToken)) {
                http_response_code(403);
                exit('Invalid form token. Please go back and refresh the page.');
            }

            $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';

            if ($email === '') {
                $error = 'Please enter your email address.';
            } elseif (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Please enter a valid email address.';
            } else {
                // The system has no email sending, so resets are done by the admin.
                // The same message is shown for every valid email, so nobody can use
                // this page to find out which emails are registered.
                $message = 'Please contact your system administrator '
                         . 'to request a password reset. '
                         . 'The administrator must verify your identity '
                         . 'before resetting your account password.';
            }
        }

        // NEW: the HTML part is in views/auth/forgot_password.php
        $this->render("auth/forgot_password", compact("error", "message", "email"));
    }
}
