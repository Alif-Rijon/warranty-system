<?php
session_start();

if (
    !isset($_SESSION['user_id']) ||
    ($_SESSION['role'] ?? '') !== 'technician'
) {
    header("Location: login.php");
    exit;
}

require_once dirname(__DIR__) . '/includes/db.php';

if (!isset($pdo) || !($pdo instanceof PDO)) {
    http_response_code(500);
    exit('Database connection unavailable.');
}

$technicianId = (int) $_SESSION['user_id'];

function dashboardEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Check the account in the database, not only in the session.
$stmt = $pdo->prepare("
    SELECT user_id
    FROM users
    WHERE user_id = ?
      AND role = 'technician'
      AND account_status = 'active'
    LIMIT 1
");
$stmt->execute([$technicianId]);

if (!$stmt->fetchColumn()) {
    header("Location: login.php");
    exit;
}

// Summary counts for this technician only
$stmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_jobs,
        COALESCE(SUM(status = 'Pending'), 0) AS pending_jobs,
        COALESCE(SUM(status = 'In Service'), 0) AS in_service,
        COALESCE(SUM(status = 'Repaired'), 0) AS repaired_jobs
    FROM claims
    WHERE assigned_technician_id = ?
");
$stmt->execute([$technicianId]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

// Recent assigned jobs
$stmt = $pdo->prepare("
    SELECT
        c.claim_id,
        c.status,
        c.claim_date,
        p.name AS product_name,
        u.full_name AS customer_name
    FROM claims c
    JOIN warranties w ON c.warranty_id = w.warranty_id
    JOIN products p ON w.product_id = p.product_id
    JOIN users u ON c.customer_id = u.user_id
    WHERE c.assigned_technician_id = ?
    ORDER BY c.claim_date DESC, c.claim_id DESC
    LIMIT 5
");
$stmt->execute([$technicianId]);
$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent service activity
$stmt = $pdo->prepare("
    SELECT
        s.created_at,
        s.diagnosis,
        s.repair_action,
        s.claim_id
    FROM service_logs s
    JOIN claims c ON s.claim_id = c.claim_id
    WHERE c.assigned_technician_id = ?
    ORDER BY s.created_at DESC, s.log_id DESC
    LIMIT 5
");
$stmt->execute([$technicianId]);
$updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Dashboard - WarrantyDesk</title>
    <link rel="stylesheet" href="../css/style.css">
    <link rel="stylesheet" href="../css/layout.css">
    <link rel="stylesheet" href="../css/status.css">
    <link rel="stylesheet" href="../css/index.css">
    <link rel="stylesheet" href="../css/technician.css">
</head>

<body class="technician-page">

<header class="header">
    <div class="brand">WarrantyDesk</div>
    <div class="user">
        <?= dashboardEscape($_SESSION['full_name'] ?? 'Service Technician') ?>
    </div>
</header>

<div class="wrapper">

<nav class="sidebar" aria-label="Technician navigation">
    <div class="menu-title">Technician</div>

    <a href="technician_dashboard.php" class="active" aria-current="page">Dashboard</a>
    <a href="technician_jobs.php">Assigned Jobs</a>
    <a href="profile.php">Profile</a>
    <a href="change_password.php">Change Password</a>
    <a href="logout.php">Logout</a>
</nav>

<main class="main">

    <div class="page-title">
        <h1>Technician Dashboard</h1>
        <a class="btn" href="technician_jobs.php">
            View Assigned Jobs
        </a>
    </div>

    <section class="grid-4" aria-label="Job summary">

        <div class="box">
            <h2>Assigned Jobs</h2>
            <div class="technician-stat-value">
                <?= (int) $stats['total_jobs'] ?>
            </div>
        </div>

        <div class="box">
            <h2>In Service</h2>
            <div class="technician-stat-value">
                <?= (int) $stats['in_service'] ?>
            </div>
        </div>

        <div class="box">
            <h2>Repaired</h2>
            <div class="technician-stat-value">
                <?= (int) $stats['repaired_jobs'] ?>
            </div>
        </div>

        <div class="box">
            <h2>Pending Acceptance</h2>
            <div class="technician-stat-value">
                <?= (int) $stats['pending_jobs'] ?>
            </div>
        </div>

    </section>

    <section class="box">
        <h2>My Assigned Jobs</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Claim No.</th>
                        <th scope="col">Product</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="5" class="technician-empty">
                            No assigned jobs available.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td>CLM-<?= (int) $job['claim_id'] ?></td>
                        <td><?= dashboardEscape($job['product_name']) ?></td>
                        <td><?= dashboardEscape($job['customer_name']) ?></td>
                        <td>
                            <span class="technician-status technician-status-<?= dashboardEscape(str_replace(' ', '-', strtolower($job['status']))) ?>">
                                <?= dashboardEscape($job['status']) ?>
                            </span>
                        </td>
                        <td>
                            <a class="btn btn-small technician-table-link"
                               href="technician_service_log.php?claim_id=<?= (int) $job['claim_id'] ?>">
                                View
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="box">
        <h2>Recent Service Updates</h2>

        <?php if (empty($updates)): ?>
            <p>No service activity recorded yet.</p>
        <?php else: ?>
            <ol class="technician-timeline">
                <?php foreach ($updates as $update): ?>
                    <li class="technician-timeline-item">
                        <span class="technician-timeline-date">
                            <?= dashboardEscape($update['created_at']) ?>
                        </span>
                        <strong>
                            Claim CLM-<?= (int) $update['claim_id'] ?>
                        </strong>
                        <p><?= dashboardEscape($update['diagnosis']) ?></p>
                        <?php if (trim((string) $update['repair_action']) !== ''): ?>
                            <p><?= dashboardEscape($update['repair_action']) ?></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>

    </section>

</main>
</div>

<footer class="footer">
    &copy; 2026 WarrantyDesk
</footer>

</body>
</html>