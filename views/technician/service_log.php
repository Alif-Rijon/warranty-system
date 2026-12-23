<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Claim Details - WarrantyDesk</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/layout.css">
    <link rel="stylesheet" href="css/status.css">
    <link rel="stylesheet" href="css/technician.css">
</head>

<body class="technician-page">

<header class="header">
    <div class="brand">WarrantyDesk</div>
    <div class="user">Service Technician</div>
</header>

<div class="wrapper">

<nav class="sidebar" aria-label="Technician navigation">
    <div class="menu-title">Technician</div>
    <a href="index.php?page=technician_dashboard">Dashboard</a>
    <a href="index.php?page=technician_jobs" class="active">Assigned Jobs</a>
    <a href="index.php?page=profile">Profile</a>
    <a href="index.php?page=change_password">Change Password</a>
    <a href="index.php?page=logout">Logout</a>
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
                      action="index.php?page=technician_service_log&claim_id=<?= $claimId ?>">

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

                        <a href="index.php?page=technician_jobs"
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
