<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assigned Jobs - WarrantyDesk</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/status.css">
    <link rel="stylesheet" href="css/technician.css">
</head>

<body class="technician-page">

<header class="header">
    <div class="brand">WarrantyDesk</div>
    <div class="user">
        <?= jobsEscape($_SESSION['full_name'] ?? 'Service Technician') ?>
    </div>
</header>

<div class="wrapper">

<nav class="sidebar" aria-label="Technician navigation">
    <div class="menu-title">Technician</div>
    <a href="index.php?page=technician_dashboard">Dashboard</a>
    <a href="index.php?page=technician_jobs" class="active" aria-current="page">Assigned Jobs</a>
    <a href="index.php?page=profile">Profile</a>
    <a href="index.php?page=change_password">Change Password</a>
    <a href="index.php?page=logout">Logout</a>
</nav>

<main class="main">

    <div class="page-title">
        <h1>Assigned Service Jobs</h1>
        <a class="btn" href="index.php?page=technician_dashboard">
            Dashboard
        </a>
    </div>

    <section class="box">
        <h2>Search and Filter Jobs</h2>

        <form method="GET" action="index.php">
            <input type="hidden" name="page" value="technician_jobs">

            <div class="technician-filter">

                <div class="form-row">
                    <label for="search">Search Jobs</label>
                    <input
                        type="search"
                        id="search"
                        name="search"
                        value="<?= jobsEscape($search) ?>"
                        placeholder="Claim, product, serial, customer"
                        autocomplete="off"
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

            <div class="technician-actions">
                <button type="submit" class="btn">Search</button>
                <a href="index.php?page=technician_jobs" class="btn btn-gray">
                    Reset
                </a>
            </div>
        </form>
    </section>

    <section class="box">
        <h2>My Assigned Claims (<?= count($jobs) ?>)</h2>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th scope="col">Claim No.</th>
                        <th scope="col">Product</th>
                        <th scope="col">Serial Number</th>
                        <th scope="col">Customer</th>
                        <th scope="col">Claim Date</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if (empty($jobs)): ?>
                    <tr>
                        <td colspan="7" class="technician-empty">
                            <?= $totalJobs > 0
                                ? 'No claims match your search or filter.'
                                : 'No assigned claims found.' ?>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($jobs as $job): ?>
                    <tr>
                        <td>CLM-<?= (int) $job['claim_id'] ?></td>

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
                            <span class="technician-status technician-status-<?= jobsEscape(str_replace(' ', '-', strtolower($job['status']))) ?>">
                                <?= jobsEscape($job['status']) ?>
                            </span>
                        </td>

                        <td>
                            <a
                                class="btn btn-small technician-table-link"
                                href="index.php?page=technician_service_log&claim_id=<?= (int) $job['claim_id'] ?>"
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
