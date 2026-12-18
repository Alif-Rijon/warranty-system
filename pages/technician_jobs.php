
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

function jobsEscape($value) {
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Allowed search and status filters
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$allowedStatuses = [
    'Pending',
    'In Service',
    'Repaired',
    'Replaced',
    'Rejected',
    'Delivered'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

$sql = "
    SELECT
        c.claim_id,
        c.claim_date,
        c.problem_description,
        c.status,
        p.name AS product_name,
        w.serial_number,
        u.full_name AS customer_name
    FROM claims c
    JOIN warranties w ON c.warranty_id = w.warranty_id
    JOIN products p ON w.product_id = p.product_id
    JOIN users u ON c.customer_id = u.user_id
    WHERE c.assigned_technician_id = :technician_id
";

$params = [
    'technician_id' => $technicianId
];

if ($search !== '') {
    $sql .= "
        AND (
            CAST(c.claim_id AS CHAR) LIKE :search_claim
            OR p.name LIKE :search_product
            OR w.serial_number LIKE :search_serial
            OR u.full_name LIKE :search_customer
        )
    ";

    $term = '%' . $search . '%';
    $params['search_claim'] = $term;
    $params['search_product'] = $term;
    $params['search_serial'] = $term;
    $params['search_customer'] = $term;
}

if ($status !== '') {
    $sql .= " AND c.status = :status ";
    $params['status'] = $status;
}

$sql .= " ORDER BY c.claim_date DESC, c.claim_id DESC ";

/** @var PDO $pdo */
$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Jobs - WarrantyDesk</title>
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
        <h1>Assigned Service Jobs</h1>
        <a class="btn" href="technician_dashboard.php">
            Dashboard
        </a>
    </div>

    <section class="box">
        <h2>Search and Filter Jobs</h2>

        <form method="GET" action="technician_jobs.php">

            <div class="technician-two-col">

                <div class="form-row">
                    <label for="search">Search Jobs</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= jobsEscape($search) ?>"
                        placeholder="Claim, product, serial, customer"
                    >
                </div>

                <div class="form-row">
                    <label for="status">Claim Status</label>
                    <select id="status" name="status">
                        <option value="">All Statuses</option>

                        <?php foreach ($allowedStatuses as $item): ?>
                            <option
                                value="<?= jobsEscape($item) ?>"
                                <?= $status === $item ? 'selected' : '' ?>
                            >
                                <?= jobsEscape($item) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <button type="submit" class="btn">Search</button>
            <a href="technician_jobs.php" class="btn btn-gray">
                Reset
            </a>
        </form>
    </section>

    <section class="box">
        <h2>My Assigned Claims (<?= count($jobs) ?>)</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Claim ID</th>
                        <th>Product</th>
                        <th>Serial Number</th>
                        <th>Customer</th>
                        <th>Claim Date</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="7">
                            No assigned claims found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td><?= (int) $job['claim_id'] ?></td>

                        <td>
                            <?= jobsEscape($job['product_name']) ?>
                        </td>

                        <td>
                            <?= jobsEscape($job['serial_number']) ?>
                        </td>

                        <td>
                            <?= jobsEscape($job['customer_name']) ?>
                        </td>

                        <td>
                            <?= jobsEscape($job['claim_date']) ?>
                        </td>

                        <td>
                            <?= jobsEscape($job['status']) ?>
                        </td>

                        <td>
                            <a
                                class="btn btn-small"
                                href="technician_service_log.php?claim_id=<?= (int) $job['claim_id'] ?>"
                            >
                                View Details
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>
</div>

<footer class="footer">
    &copy; 2026 WarrantyDesk
</footer>

</body>
</html>
