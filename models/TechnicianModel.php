<?php
// TechnicianModel.php - MODEL. Owner: Member 3
// Only database work (SQL). No HTML and no $_POST / $_GET here.

class TechnicianModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Check the account in the database, not only in the session
    public function isActiveTechnician($technicianId) {
        $stmt = $this->pdo->prepare("
            SELECT user_id
            FROM users
            WHERE user_id = ?
              AND role = 'technician'
              AND account_status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$technicianId]);

        return $stmt->fetchColumn();
    }

    // Summary counts for this technician only
    public function jobStats($technicianId) {
        $stmt = $this->pdo->prepare("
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

        return $stats;
    }

    // 5 newest assigned jobs
    public function recentJobs($technicianId) {
        $stmt = $this->pdo->prepare("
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

        return $jobs;
    }

    // 5 newest service logs
    public function recentUpdates($technicianId) {
        $stmt = $this->pdo->prepare("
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

        return $updates;
    }

    // Assigned claims, with search and status filter
    public function searchJobs($technicianId, $search, $status) {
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

            // Claims are shown as CLM-1049, so "CLM-1049" and "#1049" find claim 1049.
            $claimTerm = preg_replace('/^(clm-?)/i', '', ltrim($search, '#'));

            if ($claimTerm === '') {
                $claimTerm = $search;
            }

            // Treat % and _ typed by the user as normal characters.
            $escape = fn($text) => '%' . addcslashes($text, '\\%_') . '%';

            $params['search_claim'] = $escape($claimTerm);
            $params['search_product'] = $escape($search);
            $params['search_serial'] = $escape($search);
            $params['search_customer'] = $escape($search);
        }

        if ($status !== '') {
            $sql .= " AND c.status = :status ";
            $params['status'] = $status;
        }

        $sql .= " ORDER BY c.claim_date DESC, c.claim_id DESC ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $jobs;
    }

    // All claims assigned to this technician
    public function countJobs($technicianId) {
        $stmt = $this->pdo->prepare("
            SELECT COUNT(*)
            FROM claims
            WHERE assigned_technician_id = ?
        ");
        $stmt->execute([$technicianId]);
        $totalJobs = (int) $stmt->fetchColumn();

        return $totalJobs;
    }

    // One claim that is assigned to this technician
    public function loadAssignedClaim($claimId, $technicianId, $lock = false) {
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

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([$claimId, $technicianId]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Save the service log and the new claim status together (transaction)
    public function saveServiceLog($claimId, $technicianId, $diagnosis, $repairAction, $partsUsed, $newStatus, $rejectionReason, $transitions) {
        try {
            $this->pdo->beginTransaction();

            // Lock claim and verify ownership again before updating.
            $current = $this->loadAssignedClaim($claimId,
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
            $stmt = $this->pdo->prepare("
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
                $stmt = $this->pdo->prepare("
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
                $stmt = $this->pdo->prepare("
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

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    // Service history of one claim
    public function serviceHistory($claimId) {
        $stmt = $this->pdo->prepare("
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

        return $history;
    }
}
