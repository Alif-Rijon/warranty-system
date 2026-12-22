<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Technician Dashboard - WarrantyDesk</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/status.css">
    <link rel="stylesheet" href="css/index.css">
    <link rel="stylesheet" href="css/technician.css">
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

    <a href="index.php?page=technician_dashboard" class="active" aria-current="page">Dashboard</a>
    <a href="index.php?page=technician_jobs">Assigned Jobs</a>
    <a href="index.php?page=profile">Profile</a>
    <a href="index.php?page=change_password">Change Password</a>
    <a href="index.php?page=logout">Logout</a>
</nav>

<main class="main">

    <div class="page-title">
        <h1>Technician Dashboard</h1>
        <a class="btn" href="index.php?page=technician_jobs">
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
                               href="index.php?page=technician_service_log&claim_id=<?= (int) $job['claim_id'] ?>">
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
