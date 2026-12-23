<?php
// CustomerModel.php - MODEL. Owner: Member 4
// Only database work (SQL). No HTML and no $_POST / $_GET here.

class CustomerModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Total, active and expiring warranties
    public function warrantyStats($customerId) {
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) total,
                COALESCE(SUM(CASE WHEN expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) active,
                COALESCE(SUM(CASE WHEN expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY) THEN 1 ELSE 0 END), 0) expiring
             FROM warranties WHERE customer_id = ?'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $stats = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $stats;
    }

    // Number of claims of this customer
    public function countClaims($customerId) {
        $stmt = $this->conn->prepare('SELECT COUNT(*) total FROM claims WHERE customer_id = ?');
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $totalClaims = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();

        return $totalClaims;
    }

    // 8 warranties for the dashboard
    public function latestWarranties($customerId) {
        $stmt = $this->conn->prepare(
            'SELECT w.warranty_id, w.serial_number, w.expiry_date, p.name AS product
             FROM warranties w JOIN products p ON p.product_id = w.product_id
             WHERE w.customer_id = ? ORDER BY w.expiry_date DESC LIMIT 8'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $warranties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $warranties;
    }

    // Newest claim, or null
    public function latestClaim($customerId) {
        $stmt = $this->conn->prepare(
            'SELECT c.claim_id, c.status, p.name AS product
             FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
             JOIN products p ON p.product_id = w.product_id
             WHERE c.customer_id = ? ORDER BY c.claim_date DESC, c.claim_id DESC LIMIT 1'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $latest = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $latest;
    }

    // All warranties of this customer
    public function allWarranties($customerId) {
        $stmt = $this->conn->prepare(
            'SELECT w.warranty_id, w.serial_number, w.purchase_date, w.expiry_date, p.name AS product
             FROM warranties w JOIN products p ON p.product_id = w.product_id
             WHERE w.customer_id = ? ORDER BY w.expiry_date DESC, w.warranty_id DESC'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $warranties = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $warranties;
    }

    // Warranties that are not expired
    public function eligibleWarranties($customerId) {
        $stmt = $this->conn->prepare(
            'SELECT w.warranty_id, w.serial_number, p.name AS product
             FROM warranties w JOIN products p ON p.product_id = w.product_id
             WHERE w.customer_id = ? AND w.expiry_date >= CURDATE()
             ORDER BY w.expiry_date ASC, w.warranty_id DESC'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $eligible = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $eligible;
    }

    // All claims of this customer
    public function allClaims($customerId) {
        $stmt = $this->conn->prepare(
            'SELECT c.claim_id, c.claim_date, c.status, c.problem_description,
                    c.assigned_technician_id, c.service_note, c.resolved_date,
                    p.name AS product, w.serial_number
             FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
             JOIN products p ON p.product_id = w.product_id
             WHERE c.customer_id = ? ORDER BY c.claim_date DESC, c.claim_id DESC'
        );
        $stmt->bind_param('i', $customerId);
        $stmt->execute();
        $claims = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $claims;
    }

    // Service history of one claim
    public function serviceLogs($claimId) {
        $stmt = $this->conn->prepare(
            'SELECT s.diagnosis, s.repair_action, s.parts_used, s.created_at,
                    u.full_name AS technician
             FROM service_logs s JOIN users u ON u.user_id = s.technician_id
             WHERE s.claim_id = ? ORDER BY s.created_at ASC, s.log_id ASC'
        );
        $stmt->bind_param('i', $claimId);
        $stmt->execute();
        $logs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $logs;
    }

    // Public check: product and dates only
    public function findBySerial($serial) {
        $stmt = $this->conn->prepare(
            'SELECT p.name AS product, p.brand, p.model, w.purchase_date, w.expiry_date
             FROM warranties w JOIN products p ON p.product_id = w.product_id
             WHERE UPPER(w.serial_number) = ? LIMIT 1'
        );
        $stmt->bind_param('s', $serial);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $result;
    }

    // AJAX: search by product name or serial number
    public function searchWarranties($customerId, $query) {
        // A bound customer_id prevents reading another customer's warranties.
        // Search the joined product name and product serial number on the server.
        $sql = 'SELECT w.warranty_id, w.serial_number, w.purchase_date, w.expiry_date, p.name AS product
                FROM warranties w
                JOIN products p ON p.product_id = w.product_id
                WHERE w.customer_id = ? AND (p.name LIKE ? OR w.serial_number LIKE ?)
                ORDER BY w.expiry_date DESC, w.warranty_id DESC';
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param('iss', $customerId, $like, $like);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $rows;
    }

    // Account with this email, or null
    public function findByEmail($email) {
        $stmt = $this->conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $exists;
    }

    // Insert a new customer account
    public function createCustomer($name, $email, $hash, $role, $phone, $address) {
        $stmt = $this->conn->prepare('INSERT INTO users (full_name, email, password_hash, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('ssssss', $name, $email, $hash, $role, $phone, $address);
        $stmt->execute();
        $stmt->close();
    }

    // Save a claim. Returns the claim id, or 0 when the warranty is not eligible
    public function createClaim($warrantyId, $customerId, $issue) {
        try {
            $this->conn->begin_transaction();
            // Never trust the dropdown or query parameter alone: verify this customer owns the warranty.
            $stmt = $this->conn->prepare(
                'SELECT warranty_id FROM warranties
                 WHERE warranty_id = ? AND customer_id = ? AND expiry_date >= CURDATE()
                 LIMIT 1 FOR UPDATE'
            );
            $stmt->bind_param('ii', $warrantyId, $customerId);
            $stmt->execute();
            $owned = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$owned) {
                $this->conn->rollback();
                return 0;
            }

            $stmt = $this->conn->prepare(
                "INSERT INTO claims (warranty_id, customer_id, claim_date, problem_description, status)
                 VALUES (?, ?, CURDATE(), ?, 'Pending')"
            );
            $stmt->bind_param('iis', $warrantyId, $customerId, $issue);
            $stmt->execute();
            $claimId = (int) $this->conn->insert_id;
            $stmt->close();
            $this->conn->commit();

            return $claimId;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            throw $ex;
        }
    }
}
