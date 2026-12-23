<?php
// CustomerController.php - CONTROLLER. Owner: Member 4
// Takes the request, asks CustomerModel for data, then shows a view or redirects.
require_once __DIR__ . "/Controller.php";

class CustomerController extends Controller {
    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    private function claim_fail(string $message, array $old): void
    {
        $_SESSION['customer_claim_old'] = $old;
        customer_flash_set('error', $message);
        header('Location: index.php?page=customer_submit_claim');
        exit;
    }

    private function registration_fail(string $message, array $old): void
    {
        $_SESSION['customer_register_old'] = $old;
        customer_flash_set('error', $message);
        header('Location: index.php?page=customer_register');
        exit;
    }

    // index.php?page=customer_dashboard
    public function dashboard() {
        /** Customer dashboard: reads only this signed-in customer's data. */
        require_login('customer');
        $customerId = (int) $_SESSION['user_id'];

        $stats = $this->model->warrantyStats($customerId);

        $totalClaims = $this->model->countClaims($customerId);

        $warranties = $this->model->latestWarranties($customerId);

        $latest = $this->model->latestClaim($customerId);

        $customerName = (string) ($_SESSION['name'] ?? 'Customer');

        $title = 'Customer Dashboard';
        $active = 'dashboard';

        $this->render("customer/dashboard", compact("stats", "totalClaims", "warranties", "latest", "customerName", "title", "active"));
    }

    // index.php?page=customer_warranties
    public function warranties() {
        /** Customer's own warranties, including search and claim eligibility. */
        require_login('customer');
        $customerId = (int) $_SESSION['user_id'];
        $warranties = $this->model->allWarranties($customerId);

        $title = 'My Warranties';
        $active = 'warranties';

        $this->render("customer/warranties", compact("warranties", "title", "active"));
    }

    // index.php?page=customer_warranty_search
    public function warrantySearch() {
        /** Member 4: authenticated AJAX/JSON warranty search. */

        require_login('customer');

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');

        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            http_response_code(405);
            header('Allow: GET');
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }

        $customerId = (int) $_SESSION['user_id'];
        $query = trim((string) ($_GET['q'] ?? ''));
        if (customer_text_length($query) > 100) {
            http_response_code(400);
            echo json_encode(['error' => 'Search is too long']);
            exit;
        }

        $rows = $this->model->searchWarranties($customerId, $query);
        $warranties = [];
        foreach ($rows as $row) {
            $status = warranty_status($row['expiry_date']);
            $warranties[] = [
                'warranty_id' => (int) $row['warranty_id'],
                'product' => $row['product'],
                'serial_number' => $row['serial_number'],
                'purchased' => show_date($row['purchase_date']),
                'expires' => show_date($row['expiry_date']),
                'status' => $status,
                'eligible' => $status !== 'Expired',
            ];
        }

        echo json_encode(['warranties' => $warranties], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    // index.php?page=customer_submit_claim
    public function submitClaim() {
        /** Claim form: only offers warranties owned by this customer that are not expired. */
        require_login('customer');
        $customerId = (int) $_SESSION['user_id'];

        $eligible = $this->model->eligibleWarranties($customerId);

        $old = $_SESSION['customer_claim_old'] ?? [];
        unset($_SESSION['customer_claim_old']);
        if (!is_array($old)) $old = [];
        $selected = isset($old['warranty_id']) ? (int) $old['warranty_id'] : (int) ($_GET['warranty'] ?? 0);
        $issue = (string) ($old['problem_description'] ?? '');
        $flash = customer_flash_take();

        $title = 'Submit Claim';
        $active = 'submit';

        $this->render("customer/submit_claim", compact("eligible", "selected", "issue", "flash", "title", "active"));
    }

    // index.php?page=customer_claim_process
    public function claimProcess() {
        /** POST handler: validates ownership and coverage on the SERVER before saving a claim. */
        require_login('customer');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=customer_submit_claim');
            exit;
        }

        $customerId = (int) $_SESSION['user_id'];
        $warrantyId = filter_var($_POST['warranty_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $issueValue = $_POST['problem_description'] ?? '';
        $issue = is_string($issueValue) ? trim($issueValue) : '';
        $old = ['warranty_id' => $warrantyId ?: '', 'problem_description' => $issue];

        if (!customer_valid_csrf()) $this->claim_fail('Your form session expired. Reload and try again.', $old);
        if (!$warrantyId) $this->claim_fail('Please select an eligible warranty.', $old);
        if (customer_text_length($issue) < 10 || customer_text_length($issue) > 3000) {
            $this->claim_fail('Please describe the problem using 10–3000 characters.', $old);
        }

        try {
            $claimId = $this->model->createClaim($warrantyId, $customerId, $issue);
            if (!$claimId) {
                $this->claim_fail('This warranty is expired, unavailable, or does not belong to your account.', $old);
            }
        } catch (mysqli_sql_exception $ex) {
            $this->claim_fail('Could not submit the claim. Please try again.', $old);
        }

        unset($_SESSION['customer_claim_old']);
        customer_flash_set('success', 'Claim CLM-' . $claimId . ' submitted successfully. Current status: Pending.');
        header('Location: index.php?page=customer_claims&claim=' . $claimId . '#claim-detail');
        exit;
    }

    // index.php?page=customer_claims
    public function claims() {
        /** My Claims: only this customer's claims and associated service logs. */
        require_login('customer');
        $customerId = (int) $_SESSION['user_id'];

        $claims = $this->model->allClaims($customerId);

        $requestedClaim = filter_var($_GET['claim'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $selected = null;
        if ($requestedClaim) {
            foreach ($claims as $claim) {
                if ((int) $claim['claim_id'] === (int) $requestedClaim) {
                    $selected = $claim;
                    break;
                }
            }
        } elseif ($claims) {
            $selected = $claims[0];
        }

        $logs = [];
        if ($selected) {
            $claimId = (int) $selected['claim_id'];
            $logs = $this->model->serviceLogs($claimId);
        }

        $flash = customer_flash_take();

        $title = 'My Claims';
        $active = 'claims';

        $this->render("customer/claims", compact("claims", "requestedClaim", "selected", "logs", "flash", "title", "active"));
    }

    // index.php?page=customer_register
    public function register() {
        /** Public customer signup, using the existing users table. */
        $flash = customer_flash_take();
        $old = $_SESSION['customer_register_old'] ?? [];
        unset($_SESSION['customer_register_old']);
        if (!is_array($old)) $old = [];

        $title = 'Customer Registration';
        $active = null;

        $this->render("customer/register", compact("flash", "old", "title", "active"));
    }

    // index.php?page=customer_register_process
    public function registerProcess() {
        /** POST handler: secure customer registration. Never stores plain passwords. */

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=customer_register');
            exit;
        }

        $old = [
            'full_name' => trim((string) ($_POST['full_name'] ?? '')),
            'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
            'phone' => trim((string) ($_POST['phone'] ?? '')),
            'address' => trim((string) ($_POST['address'] ?? '')),
        ];

        if (!customer_valid_csrf()) $this->registration_fail('Your form session expired. Reload and try again.', $old);
        $name = $old['full_name'];
        $email = $old['email'];
        $phone = $old['phone'];
        $address = $old['address'];
        $password = $_POST['password'] ?? '';
        $confirmation = $_POST['confirm_password'] ?? '';

        if ($name === '' || customer_text_length($name) > 100) {
            $this->registration_fail('Enter a full name (up to 100 characters).', $old);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $this->registration_fail('Enter a valid email address.', $old);
        }
        if ($phone !== '' && !preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
            $this->registration_fail('Phone must be a valid 11-digit Bangladesh number, or left blank.', $old);
        }
        if (customer_text_length($address) > 255) {
            $this->registration_fail('Address must be 255 characters or fewer.', $old);
        }
        if (!is_string($password) || !is_string($confirmation) || strlen($password) < 8 || $password !== $confirmation) {
            $this->registration_fail('Password must be at least 8 characters and match its confirmation.', $old);
        }

        try {
            $exists = $this->model->findByEmail($email);
            if ($exists) $this->registration_fail('This email is already registered. Please sign in.', $old);

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';
            $this->model->createCustomer($name, $email, $hash, $role, $phone, $address);
        } catch (mysqli_sql_exception $ex) {
            // The unique email constraint also protects against duplicate concurrent registration.
            $this->registration_fail($ex->getCode() === 1062 ? 'This email is already registered.' : 'Could not create account. Please try again.', $old);
        }

        unset($_SESSION['customer_register_old']);
        customer_flash_set('success', 'Customer account created successfully. Please sign in.');
        header('Location: index.php?page=customer_register');
        exit;
    }

    // index.php?page=public_check
    public function publicCheck() {
        /** Public warranty lookup. No session login required; no private customer info. */

        $serialInput = $_GET['serial'] ?? '';
        $serial = is_string($serialInput) ? strtoupper(trim($serialInput)) : '';
        $result = null;
        $error = '';

        if (array_key_exists('serial', $_GET)) {
            if (strlen($serial) < 3 || strlen($serial) > 50) {
                $error = 'Enter a valid product serial number (3–50 characters).';
            } else {
                $result = $this->model->findBySerial($serial);
                if (!$result) $error = 'No matching warranty found. Check the serial number and try again.';
            }
        }

        $title = 'Public Warranty Check';
        $active = null;

        $this->render("customer/public_check", compact("serial", "result", "error", "title", "active"));
    }
}
