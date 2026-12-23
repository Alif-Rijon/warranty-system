<?php
// NEW: AdminModel.php - the SQL of the old pages/admin_*.php files. Only the SQL is here.

class AdminModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // NEW: called from AdminController -> dashboard()
    public function countUsers() {
        return $this->conn->query(
            "SELECT COUNT(*) AS total FROM users"
        )->fetch_assoc()["total"];
    }

    // NEW: called from AdminController -> dashboard()
    public function countRoles() {
        return $this->conn->query(
            "SELECT COUNT(DISTINCT role) AS total FROM users"
        )->fetch_assoc()["total"];
    }

    // NEW: called from AdminController -> dashboard()
    public function countActiveWarranties() {
        return $this->conn->query(
            "SELECT COUNT(*) AS total FROM warranties WHERE expiry_date > CURDATE() + INTERVAL 30 DAY"
        )->fetch_assoc()["total"];
    }

    // NEW: called from AdminController -> dashboard()
    public function countExpiringWarranties() {
        return $this->conn->query(
            "SELECT COUNT(*) AS total FROM warranties WHERE expiry_date BETWEEN CURDATE() AND CURDATE() + INTERVAL 30 DAY"
        )->fetch_assoc()["total"];
    }

    // NEW: called from AdminController -> dashboard()
    public function countOpenClaims() {
        return $this->conn->query(
            "SELECT COUNT(*) AS total FROM claims WHERE status IN ('Pending', 'In Service')"
        )->fetch_assoc()["total"];
    }

    // NEW: called from AdminController -> dashboard(), reports()
    public function claimsByStatus() {
        return $this->conn->query(
            "SELECT status, COUNT(*) AS total FROM claims GROUP BY status"
        );
    }

    // NEW: called from AdminController -> dashboard(), reports()
    public function technicianWorkload() {
        return $this->conn->query(
            "SELECT u.full_name,
                   SUM(c.status IN ('Pending', 'In Service')) AS assigned,
                   SUM(c.status IN ('Repaired', 'Replaced', 'Rejected', 'Delivered')) AS done
            FROM users u
            LEFT JOIN claims c ON c.assigned_technician_id = u.user_id
            WHERE u.role = 'technician'
            GROUP BY u.user_id, u.full_name
            ORDER BY u.full_name"
        );
    }

    // NEW: called from AdminController -> users()
    public function findStaff($user_id) {
        $stmt = $this->conn->prepare("SELECT user_id, full_name, email, phone, role FROM users WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row;
    }

    // NEW: called from AdminController -> users()
    public function allStaff() {
        return $this->conn->query("SELECT user_id, full_name, email, phone, role, account_status FROM users WHERE role IN ('officer', 'technician') ORDER BY user_id");
    }

    // NEW: called from AdminController -> usersProcess()
    public function toggleStatus($user_id) {
        $stmt = $this->conn->prepare(
            "UPDATE users SET account_status = IF(account_status = 'active', 'deactivated', 'active')
             WHERE user_id = ? AND role IN ('officer', 'technician')"
        );
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> usersProcess()
    public function resetPassword($hash, $user_id) {
        $stmt = $this->conn->prepare("UPDATE users SET password_hash = ? WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("si", $hash, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> usersProcess(), checkEmail()
    public function emailTaken($email, $check_id) {
        $stmt = $this->conn->prepare("SELECT user_id FROM users WHERE email = ? AND user_id <> ?");
        $stmt->bind_param("si", $email, $check_id);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $found;
    }

    // NEW: called from AdminController -> usersProcess()
    public function createStaff($name, $email, $hash, $role, $phone) {
        $stmt = $this->conn->prepare("INSERT INTO users (full_name, email, password_hash, role, phone) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $name, $email, $hash, $role, $phone);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> usersProcess()
    public function updateStaff($name, $email, $phone, $role, $user_id) {
        $stmt = $this->conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ? WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("ssssi", $name, $email, $phone, $role, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> usersProcess()
    public function updateStaffWithPassword($name, $email, $phone, $role, $hash, $user_id) {
        $stmt = $this->conn->prepare("UPDATE users SET full_name = ?, email = ?, phone = ?, role = ?, password_hash = ? WHERE user_id = ? AND role IN ('officer', 'technician')");
        $stmt->bind_param("sssssi", $name, $email, $phone, $role, $hash, $user_id);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> products()
    public function findProduct($product_id) {
        $stmt = $this->conn->prepare("SELECT * FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $row;
    }

    // NEW: called from AdminController -> products()
    public function allProducts() {
        return $this->conn->query(
            "SELECT p.*, COUNT(w.warranty_id) AS used
             FROM products p
             LEFT JOIN warranties w ON w.product_id = p.product_id
             GROUP BY p.product_id
             ORDER BY p.product_id"
        );
    }

    // NEW: called from AdminController -> productsProcess()
    public function countProductWarranties($product_id) {
        $stmt = $this->conn->prepare("SELECT COUNT(*) AS total FROM warranties WHERE product_id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $used = $stmt->get_result()->fetch_assoc()["total"];
        $stmt->close();

        return $used;
    }

    // NEW: called from AdminController -> productsProcess()
    public function deleteProduct($product_id) {
        $stmt = $this->conn->prepare("DELETE FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> productsProcess()
    public function modelTaken($model, $check_id) {
        $stmt = $this->conn->prepare("SELECT product_id FROM products WHERE model = ? AND product_id <> ?");
        $stmt->bind_param("si", $model, $check_id);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;

        $stmt->close();

        return $found;
    }

    // NEW: called from AdminController -> productsProcess()
    public function createProduct($name, $brand, $model, $category, $price, $months) {
        $stmt = $this->conn->prepare("INSERT INTO products (name, brand, model, category, price, default_warranty_months) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssdi", $name, $brand, $model, $category, $price, $months);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> productsProcess()
    public function updateProduct($name, $brand, $model, $category, $price, $months, $product_id) {
        $stmt = $this->conn->prepare("UPDATE products SET name = ?, brand = ?, model = ?, category = ?, price = ?, default_warranty_months = ? WHERE product_id = ?");
        $stmt->bind_param("ssssdii", $name, $brand, $model, $category, $price, $months, $product_id);
        $stmt->execute();
        $stmt->close();
    }

    // NEW: called from AdminController -> claimsQueue()
    public function allClaims() {
        return $this->conn->query(
            "SELECT c.claim_id, c.claim_date, c.problem_description, c.status, c.assigned_technician_id,
                    cu.full_name AS customer_name,
                    p.name AS product_name,
                    w.serial_number,
                    t.full_name AS technician_name
             FROM claims c
             JOIN warranties w ON w.warranty_id = c.warranty_id
             JOIN products p ON p.product_id = w.product_id
             JOIN users cu ON cu.user_id = c.customer_id
             LEFT JOIN users t ON t.user_id = c.assigned_technician_id
             ORDER BY c.claim_id DESC"
        )->fetch_all(MYSQLI_ASSOC);
    }

    // NEW: called from AdminController -> claimsQueue()
    public function activeTechnicians() {
        return $this->conn->query(
            "SELECT user_id, full_name FROM users
             WHERE role = 'technician' AND account_status = 'active'
             ORDER BY full_name"
        )->fetch_all(MYSQLI_ASSOC);
    }

    // NEW: called from AdminController -> claimsProcess()
    public function findActiveTechnician($technician_id) {
        $stmt = $this->conn->prepare(
            "SELECT full_name FROM users
             WHERE user_id = ? AND role = 'technician' AND account_status = 'active'"
        );
        $stmt->bind_param("i", $technician_id);
        $stmt->execute();
        $tech = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $tech;
    }

    // NEW: called from AdminController -> claimsProcess()
    public function assignTechnician($technician_id, $claim_id) {
        $stmt = $this->conn->prepare(
            "UPDATE claims
             SET assigned_technician_id = ?
             WHERE claim_id = ? AND status = 'Pending'"
        );
        $stmt->bind_param("ii", $technician_id, $claim_id);
        $stmt->execute();

        $changed = $stmt->affected_rows;
        $stmt->close();

        return $changed;
    }

    // NEW: called from AdminController -> reports()
    public function allWarranties() {
        return $this->conn->query(
            "SELECT w.serial_number, w.purchase_date, w.warranty_months, w.expiry_date,
                    u.full_name AS customer_name, p.name AS product_name
             FROM warranties w
             JOIN users u ON u.user_id = w.customer_id
             JOIN products p ON p.product_id = w.product_id
             ORDER BY w.expiry_date"
        )->fetch_all(MYSQLI_ASSOC);
    }

    // NEW: called from AdminController -> reports()
    public function productStatistics() {
        return $this->conn->query(
            "SELECT p.name,
                    COUNT(DISTINCT w.warranty_id) AS warranties,
                    COUNT(c.claim_id) AS claims,
                    SUM(c.status = 'Repaired') AS repaired,
                    SUM(c.status = 'Replaced') AS replaced,
                    SUM(c.status = 'Rejected') AS rejected
             FROM products p
             LEFT JOIN warranties w ON w.product_id = p.product_id
             LEFT JOIN claims c ON c.warranty_id = w.warranty_id
             GROUP BY p.product_id, p.name
             ORDER BY p.name"
        );
    }

    // NEW: called from AdminController -> searchSuggest()
    public function searchSuggestions($type, $like) {
        // Allowed search queries
        $queries = [
            "users" =>
                "SELECT full_name AS suggestion FROM users WHERE role IN ('officer', 'technician') AND full_name LIKE ?
                 UNION SELECT email FROM users WHERE role IN ('officer', 'technician') AND SUBSTRING_INDEX(email, '@', 1) LIKE ?
                 UNION SELECT phone FROM users WHERE role IN ('officer', 'technician') AND phone LIKE ?",

            "products" =>
                "SELECT name AS suggestion FROM products WHERE name LIKE ?
                 UNION SELECT brand FROM products WHERE brand LIKE ?
                 UNION SELECT model FROM products WHERE model LIKE ?",

            "claims" =>
                "SELECT u.full_name AS suggestion FROM claims c JOIN users u ON u.user_id = c.customer_id WHERE u.full_name LIKE ?
                 UNION SELECT p.name FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
                       JOIN products p ON p.product_id = w.product_id WHERE p.name LIKE ?
                 UNION SELECT w.serial_number FROM claims c JOIN warranties w ON w.warranty_id = c.warranty_id
                       WHERE w.serial_number LIKE ?",

            "warranties" =>
                "SELECT serial_number AS suggestion FROM warranties WHERE serial_number LIKE ?
                 UNION SELECT u.full_name FROM warranties w JOIN users u ON u.user_id = w.customer_id WHERE u.full_name LIKE ?
                 UNION SELECT p.name FROM warranties w JOIN products p ON p.product_id = w.product_id WHERE p.name LIKE ?"
        ];

        // Validate search type
        if (!array_key_exists($type, $queries)) {
            return [];
        }

        $stmt = $this->conn->prepare($queries[$type] . " ORDER BY suggestion LIMIT 8");
        $stmt->bind_param("sss", $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();

        $suggestions = [];
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row["suggestion"];
        }

        $stmt->close();

        return $suggestions;
    }
}
