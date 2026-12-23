<?php
// TechnicianController.php - CONTROLLER. Owner: Member 3
// Takes the request, asks TechnicianModel for data, then shows a view or redirects.
require_once __DIR__ . "/Controller.php";

class TechnicianController extends Controller {
    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    // index.php?page=technician_dashboard
    public function dashboard() {
        if (
            !isset($_SESSION['user_id']) ||
            ($_SESSION['role'] ?? '') !== 'technician'
        ) {
            header("Location: index.php?page=login");
            exit;
        }

        $technicianId = (int) $_SESSION['user_id'];

        // Check the account in the database, not only in the session.
        if (!$this->model->isActiveTechnician($technicianId)) {
            header("Location: index.php?page=login");
            exit;
        }

        // Summary counts for this technician only
        $stats = $this->model->jobStats($technicianId);

        // Recent assigned jobs
        $jobs = $this->model->recentJobs($technicianId);

        // Recent service activity
        $updates = $this->model->recentUpdates($technicianId);

        $this->render("technician/dashboard", compact("stats", "jobs", "updates"));
    }

    // index.php?page=technician_jobs
    public function jobs() {
        if (
            !isset($_SESSION['user_id']) ||
            ($_SESSION['role'] ?? '') !== 'technician'
        ) {
            header("Location: index.php?page=login");
            exit;
        }

        $technicianId = (int) $_SESSION['user_id'];

        // Check the account in the database, not only in the session.
        if (!$this->model->isActiveTechnician($technicianId)) {
            header("Location: index.php?page=login");
            exit;
        }

        $allowedStatuses = [
            'Pending',
            'In Service',
            'Repaired',
            'Replaced',
            'Rejected',
            'Delivered'
        ];

        // Search and status filters (ignore anything that is not plain text)
        $search = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
        $status = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';

        if (!in_array($status, $allowedStatuses, true)) {
            $status = '';
        }

        $jobs = $this->model->searchJobs($technicianId, $search, $status);

        // Total jobs for this technician, to tell "none assigned" from "no match".
        $totalJobs = $this->model->countJobs($technicianId);

        $this->render("technician/jobs", compact("allowedStatuses", "search", "status", "jobs", "totalJobs"));
    }

    // index.php?page=technician_service_log
    public function serviceLog() {
        if (
            !isset($_SESSION['user_id']) ||
            !in_array($_SESSION['role'] ?? '', ['technician', 'Service Technician'], true)
        ) {
            header("Location: index.php?page=login");
            exit;
        }

        $technicianId = (int) $_SESSION['user_id'];
        $claimId = filter_input(INPUT_GET, 'claim_id', FILTER_VALIDATE_INT);

        if (!$claimId || $claimId < 1) {
            header("Location: index.php?page=technician_jobs");
            exit;
        }

        if (empty($_SESSION['technician_csrf'])) {
            $_SESSION['technician_csrf'] = bin2hex(random_bytes(32));
        }

        $csrfToken = $_SESSION['technician_csrf'];

        $claim = $this->model->loadAssignedClaim($claimId, $technicianId);

        if (!$claim) {
            http_response_code(404);
            exit('Claim not found or not assigned to your account.');
        }

        $transitions = [
            'Pending' => ['In Service'],
            'In Service' => ['Repaired', 'Replaced', 'Rejected'],
            'Repaired' => ['Delivered'],
            'Replaced' => ['Delivered'],
            'Rejected' => [],
            'Delivered' => []
        ];

        $error = '';
        $success = isset($_GET['saved']) ? 'Service record saved successfully.' : '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            $token = $_POST['csrf_token'] ?? '';

            if (!hash_equals($csrfToken, $token)) {
                http_response_code(403);
                exit('Invalid form token.');
            }

            $diagnosis = trim($_POST['diagnosis'] ?? '');
            $repairAction = trim($_POST['repair_action'] ?? '');
            $partsUsed = trim($_POST['parts_used'] ?? '');
            $newStatus = trim($_POST['status'] ?? '');
            $rejectionReason = trim($_POST['rejection_reason'] ?? '');

            if ($diagnosis === '' || $repairAction === '') {
                $error = 'Diagnosis and repair action are required.';
            } elseif (
                strlen($diagnosis) > 5000 ||
                strlen($repairAction) > 5000 ||
                strlen($partsUsed) > 5000 ||
                strlen($rejectionReason) > 5000
            ) {
                $error = 'One or more fields exceed the allowed length.';
            } elseif ($newStatus === 'Rejected' && $rejectionReason === '') {
                $error = 'A rejection reason is required.';
            } else {
                try {
                    $this->model->saveServiceLog($claimId, $technicianId, $diagnosis, $repairAction, $partsUsed, $newStatus, $rejectionReason, $transitions);

                    header(
                        "Location: index.php?page=technician_service_log&claim_id=" .
                        $claimId . "&saved=1"
                    );
                    exit;

                } catch (Throwable $e) {
                    $error = $e instanceof RuntimeException
                        ? $e->getMessage()
                        : 'Unable to save the service record.';
                }
            }
        }

        // Refresh claim data after processing.
        $claim = $this->model->loadAssignedClaim($claimId, $technicianId);

        $history = $this->model->serviceHistory($claimId);

        $allowedNext = $transitions[$claim['status']] ?? [];

        $today = new DateTimeImmutable('today');
        $expiry = new DateTimeImmutable($claim['expiry_date']);
        $daysRemaining = (int) $today->diff($expiry)->format('%r%a');

        if ($daysRemaining < 0) {
            $warrantyStatus = 'Expired';
            $warrantyClass = 'badge-expired';
        } elseif ($daysRemaining <= 30) {
            $warrantyStatus = 'Expiring Soon';
            $warrantyClass = 'badge-expiring';
        } else {
            $warrantyStatus = 'Active';
            $warrantyClass = 'badge-active';
        }

        $this->render("technician/service_log", compact(
            "claimId", "csrfToken", "claim", "error", "success", "history", "allowedNext",
            "warrantyStatus", "warrantyClass"
        ));
    }
}
