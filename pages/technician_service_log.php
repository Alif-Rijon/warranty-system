
<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    !in_array($_SESSION['role'] ?? '', ['technician', 'Service Technician'], true)
) {
    header("Location: login.php");
    exit;
}

require_once '../includes/db.php';

$technicianId = (int) $_SESSION['user_id'];
$claimId = filter_input(INPUT_GET, 'claim_id', FILTER_VALIDATE_INT);

function serviceEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (!$claimId || $claimId < 1) {
    header("Location: technician_jobs.php");
    exit;
}

if (empty($_SESSION['technician_csrf'])) {
    $_SESSION['technician_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['technician_csrf'];

function loadAssignedClaim($pdo, $claimId, $technicianId, $lock = false) {
    $sql = "
        SELECT
            c.claim_id,
            c.customer_id,
            c.claim_date,
            c.problem_description,
            c.status,
            c.service_note,
            c.resolved_date,
            p.name AS product_name,
            p.brand,
            p.model,
            w.serial_number,
            w.purchase_date,
            w.expiry_date,
            u.full_name AS customer_name
        FROM claims c
        JOIN warranties w ON c.warranty_id = w.warranty_id
        JOIN products p ON w.product_id = p.product_id
        JOIN users u ON c.customer_id = u.user_id
        WHERE c.claim_id = ?
          AND c.assigned_technician_id = ?
        LIMIT 1
    ";

    if ($lock) {
        $sql .= " FOR UPDATE";
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$claimId, $technicianId]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}

/** @var PDO $pdo Database connection supplied by ../includes/db.php. */
$claim = loadAssignedClaim($pdo, $claimId, $technicianId);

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
            $pdo->beginTransaction();

            // Lock claim and verify ownership again before updating.
            $current = loadAssignedClaim(
                $pdo,
                $claimId,
                $technicianId,
                true
            );

            if (!$current) {
                throw new RuntimeException('Claim is no longer assigned to you.');
            }

            $currentStatus = $current['status'];
            $allowedNext = $transitions[$currentStatus] ?? [];

            if (!in_array($newStatus, $allowedNext, true)) {
                throw new RuntimeException(
                    'This claim status transition is not permitted.'
                );
            }

            // Save the timestamped service history.
            $stmt = $pdo->prepare("
                INSERT INTO service_logs
                    (claim_id, technician_id, diagnosis,
                     repair_action, parts_used, created_at)
                VALUES
                    (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $claimId,
                $technicianId,
                $diagnosis,
                $repairAction,
                $partsUsed
            ]);

            // The proposal stores the reason in claims.service_note.
            $serviceNote = $newStatus === 'Rejected'
                ? $rejectionReason
                : $repairAction;

            $resolvedStatuses = [
                'Repaired',
                'Replaced',
                'Rejected',
                'Delivered'
            ];

            if (in_array($newStatus, $resolvedStatuses, true)) {
                $stmt = $pdo->prepare("
                    UPDATE claims
                    SET status = ?,
                        service_note = ?,
                        resolved_date = COALESCE(resolved_date, NOW())
                    WHERE claim_id = ?
                      AND assigned_technician_id = ?
                ");

                $stmt->execute([
                    $newStatus,
                    $serviceNote,
                    $claimId,
                    $technicianId
                ]);
            } else {
                $stmt = $pdo->prepare("
                    UPDATE claims
                    SET status = ?,
                        service_note = ?
                    WHERE claim_id = ?
                      AND assigned_technician_id = ?
                ");

                $stmt->execute([
                    $newStatus,
                    $serviceNote,
                    $claimId,
                    $technicianId
                ]);
            }

            $pdo->commit();

            header(
                "Location: technician_service_log.php?claim_id=" .
                $claimId . "&saved=1"
            );
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : 'Unable to save the service record.';
        }
    }
}

// Refresh claim data after processing.
$claim = loadAssignedClaim($pdo, $claimId, $technicianId);

$stmt = $pdo->prepare("
    SELECT
        s.log_id,
        s.diagnosis,
        s.repair_action,
        s.parts_used,
        s.created_at,
        u.full_name AS technician_name
    FROM service_logs s
    JOIN users u ON s.technician_id = u.user_id
    WHERE s.claim_id = ?
    ORDER BY s.created_at DESC, s.log_id DESC
");
$stmt->execute([$claimId]);
$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Details - WarrantyDesk</title>
    <link rel="icon" href="../images/favicon.ico">
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/status.css">
    <link rel="stylesheet" href="../css/technician.css">
</head>

<body class="technician-page">

<header class="header">
    <div class="brand">WarrantyDesk</div>
    <div class="user">Service Technician</div>
</header>

<div class="wrapper">

<nav class="sidebar" aria-label="Technician navigation">
    <div class="menu-title">Technician</div>
    <a href="technician_dashboard.php">Dashboard</a>
    <a href="technician_jobs.php" class="active">Assigned Jobs</a>
    <a href="profile.php">Profile</a>
    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>
</nav>

<main class="main">

    <div class="page-title">
        <div>
            <h1>Claim #<?= (int) $claim['claim_id'] ?></h1>
            <p class="technician-subtitle">
                <?= serviceEscape($claim['product_name']) ?> |
                <?= serviceEscape($claim['serial_number']) ?> |
                <?= serviceEscape($claim['customer_name']) ?>
            </p>
        </div>

        <strong><?= serviceEscape($claim['status']) ?></strong>
    </div>

    <?php if ($error !== ''): ?>
        <p class="technician-error" role="alert">
            <?= serviceEscape($error) ?>
        </p>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <p class="technician-success" role="status">
            <?= serviceEscape($success) ?>
        </p>
    <?php endif; ?>

    <div class="technician-two-col">

        <div>
            <section class="box">
                <h2>Reported Problem</h2>

                <p>
                    <?= nl2br(serviceEscape($claim['problem_description'])) ?>
                </p>

                <p>
                    <strong>Current Status:</strong>
                    <?= serviceEscape($claim['status']) ?>
                </p>
            </section>

            <section class="box">
                <h2>Add Service Log</h2>

                <?php if (empty($allowedNext)): ?>

                    <p>
                        This claim has reached its final status.
                        Additional status updates are not available.
                    </p>

                <?php else: ?>

                <form method="POST"
                      action="technician_service_log.php?claim_id=<?= $claimId ?>">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= serviceEscape($csrfToken) ?>"
                    >

                    <div class="form-row">
                        <label for="diagnosis">Diagnosis</label>
                        <textarea
                            id="diagnosis"
                            name="diagnosis"
                            maxlength="5000"
                            required
                        ><?= serviceEscape($_POST['diagnosis'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <label for="repair_action">Repair Action</label>
                        <textarea
                            id="repair_action"
                            name="repair_action"
                            maxlength="5000"
                            required
                        ><?= serviceEscape($_POST['repair_action'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <label for="parts_used">Parts Used</label>
                        <textarea
                            id="parts_used"
                            name="parts_used"
                            maxlength="5000"
                        ><?= serviceEscape($_POST['parts_used'] ?? '') ?></textarea>
                    </div>

                    <div class="form-row">
                        <label for="status">Update Status</label>

                        <select id="status" name="status" required>
                            <option value="">Select Status</option>

                            <?php foreach ($allowedNext as $next): ?>
                                <option value="<?= serviceEscape($next) ?>"
                                    <?= ($_POST['status'] ?? '') === $next
                                        ? 'selected' : '' ?>>
                                    <?= serviceEscape($next) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-row">
                        <label for="rejection_reason">
                            Rejection Reason (required if rejected)
                        </label>

                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            maxlength="5000"
                        ><?= serviceEscape($_POST['rejection_reason'] ?? '') ?></textarea>
                    </div>

                    <div class="technician-actions">
                        <button type="submit" class="btn">
                            Save Service Log
                        </button>

                        <a href="technician_jobs.php"
                           class="btn btn-gray">
                            Back to Jobs
                        </a>
                    </div>
                </form>

                <?php endif; ?>
            </section>
        </div>

        <div>
            <section class="box">
                <h2>Claim and Warranty Details</h2>

                <dl class="technician-info">
                    <dt>Product</dt>
                    <dd><?= serviceEscape($claim['product_name']) ?></dd>

                    <dt>Brand</dt>
                    <dd><?= serviceEscape($claim['brand']) ?></dd>

                    <dt>Model</dt>
                    <dd><?= serviceEscape($claim['model']) ?></dd>

                    <dt>Serial Number</dt>
                    <dd><?= serviceEscape($claim['serial_number']) ?></dd>

                    <dt>Customer</dt>
                    <dd><?= serviceEscape($claim['customer_name']) ?></dd>

                    <dt>Purchase Date</dt>
                    <dd><?= serviceEscape($claim['purchase_date']) ?></dd>

                    <dt>Expiry Date</dt>
                    <dd><?= serviceEscape($claim['expiry_date']) ?></dd>

                    <dt>Warranty Status</dt>
                    <dd>
                        <span class="badge <?= $warrantyClass ?>">
                            <?= $warrantyStatus ?>
                        </span>
                    </dd>

                    <dt>Claim Date</dt>
                    <dd><?= serviceEscape($claim['claim_date']) ?></dd>

                    <dt>Resolution Date</dt>
                    <dd><?= serviceEscape($claim['resolved_date'] ?: 'Not resolved') ?></dd>
                </dl>
            </section>

            <section class="box">
                <h2>Service History</h2>

                <?php if (empty($history)): ?>
                    <p>No service logs have been recorded.</p>
                <?php else: ?>

                    <ol class="technician-timeline">

                    <?php foreach ($history as $log): ?>
                        <li class="technician-timeline-item">

                            <strong>
                                <?= serviceEscape($log['created_at']) ?>
                            </strong>

                            <p>
                                Technician:
                                <?= serviceEscape($log['technician_name']) ?>
                            </p>

                            <p>
                                <strong>Diagnosis:</strong>
                                <?= nl2br(serviceEscape($log['diagnosis'])) ?>
                            </p>

                            <p>
                                <strong>Repair:</strong>
                                <?= nl2br(serviceEscape($log['repair_action'])) ?>
                            </p>

                            <p>
                                <strong>Parts:</strong>
                                <?= nl2br(serviceEscape($log['parts_used'])) ?>
                            </p>
                        </li>
                    <?php endforeach; ?>

                    </ol>
                <?php endif; ?>
            </section>
        </div>

    </div>

</main>
</div>

<footer class="footer">
    &copy; 2026 WarrantyDesk
</footer>

</body>
</html>
