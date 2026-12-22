<?php
// OfficerModel.php - MODEL. Owner: Member 2
// Only database work (SQL). No HTML and no $_POST / $_GET here.

class OfficerModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // Total number of customers
    public function countCustomers() {
        return $this->conn->query("SELECT COUNT(*) AS n FROM users WHERE role = 'customer'")->fetch_assoc()["n"];
    }

    // Active, expiring and expired warranties
    public function countWarranties() {
        $sql = "SELECT
                    SUM(expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS active,
                    SUM(expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS expiring,
                    SUM(expiry_date < CURDATE()) AS expired
                FROM warranties";
        return $this->conn->query($sql)->fetch_assoc();
    }

    // All customers and their number of warranties
    public function customerList() {
        $sql = "SELECT user_id AS id, full_name AS name, phone, email, address,
                       (SELECT COUNT(*) FROM warranties WHERE customer_id = users.user_id) AS total
                FROM users WHERE role = 'customer' ORDER BY user_id";
        return $this->conn->query($sql);
    }

    // Warranties of one card: active, expiring or expired
    public function warrantyList($list) {
        // fixed text chosen by us, nothing from the visitor goes into the SQL
        if ($list === "active") {
            $where = "warranties.expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        } elseif ($list === "expiring") {
            $where = "warranties.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
        } else {
            $where = "warranties.expiry_date < CURDATE()";
        }
        $sql = "SELECT users.user_id AS id, users.full_name AS name, users.phone, products.name AS product, warranties.serial_number AS serial_no,
                       warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
                FROM warranties
                JOIN users ON users.user_id = warranties.customer_id
                JOIN products ON products.product_id = warranties.product_id
                WHERE $where
                ORDER BY warranties.expiry_date";
        return $this->conn->query($sql);
    }

    // The 3 newest warranties
    public function recentWarranties() {
        $sql = "SELECT users.full_name AS customer, products.name AS product, warranties.serial_number AS serial_no,
                       warranties.purchase_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
                FROM warranties
                JOIN users ON users.user_id = warranties.customer_id
                JOIN products ON products.product_id = warranties.product_id
                ORDER BY warranties.warranty_id DESC
                LIMIT 3";
        return $this->conn->query($sql);
    }

    // First 10 customers for the table
    public function firstCustomers() {
        $sql = "SELECT users.user_id AS id, users.full_name AS name, users.phone, users.email, users.address,
                       (SELECT COUNT(*) FROM warranties WHERE customer_id = users.user_id) AS total
                FROM users WHERE role = 'customer' ORDER BY user_id LIMIT 10";
        return $this->conn->query($sql);
    }

    // AJAX: customers and their warranties
    public function searchCustomers($q) {
        $data = array();

        $like = "%" . $q . "%";
        $sql = "SELECT user_id, full_name, phone, email, address FROM users
                WHERE role = 'customer'
                  AND (CONCAT('C-', LPAD(user_id, 3, '0')) LIKE ? OR full_name LIKE ? OR phone LIKE ? OR email LIKE ?)
                ORDER BY user_id LIMIT 5";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("ssss", $like, $like, $like, $like);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            // warranties of this customer
            $sql2 = "SELECT warranties.serial_number, products.name AS product, warranties.purchase_date,
                            warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left
                     FROM warranties JOIN products ON products.product_id = warranties.product_id
                     WHERE warranties.customer_id = ? ORDER BY warranties.expiry_date";
            $stmt2 = $this->conn->prepare($sql2);
            $stmt2->bind_param("i", $row["user_id"]);
            $stmt2->execute();
            $result2 = $stmt2->get_result();

            $warranties = array();
            while ($w = $result2->fetch_assoc()) {
                $warranties[] = array(
                    "serial"        => $w["serial_number"],
                    "product"       => $w["product"],
                    "purchase_date" => $w["purchase_date"],
                    "expiry_date"   => $w["expiry_date"],
                    "days_left"     => (int)$w["days_left"]
                );
            }
            $stmt2->close();

            $data[] = array(
                "code"       => customerCode($row["user_id"]),
                "name"       => $row["full_name"],
                "phone"      => (string)$row["phone"],
                "email"      => $row["email"],
                "address"    => (string)$row["address"],
                "warranties" => $warranties
            );
        }
        $stmt->close();

        return $data;
    }

    // Customers for the drop-down
    public function customerOptions() {
        return $this->conn->query("SELECT user_id AS id, full_name AS name FROM users WHERE role = 'customer' ORDER BY user_id");
    }

    // Products for the drop-down
    public function productOptions() {
        return $this->conn->query("SELECT product_id AS id, name, default_warranty_months AS warranty_months FROM products ORDER BY product_id");
    }

    // Does this customer exist?
    public function customerExists($customerId) {
        $stmt = $this->conn->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'customer'");
        $stmt->bind_param("i", $customerId);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $found;
    }

    // Does this product exist?
    public function productExists($productId) {
        $stmt = $this->conn->prepare("SELECT product_id FROM products WHERE product_id = ?");
        $stmt->bind_param("i", $productId);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $found;
    }

    // Is this serial number already registered?
    public function serialExists($serialNo) {
        $stmt = $this->conn->prepare("SELECT warranty_id FROM warranties WHERE serial_number = ?");
        $stmt->bind_param("s", $serialNo);
        $stmt->execute();
        $found = $stmt->get_result()->num_rows > 0;
        $stmt->close();

        return $found;
    }

    // Save a new warranty (expiry date = purchase date + months)
    public function createWarranty($serialNo, $productId, $customerId, $invoiceNo, $purchaseDate, $months, $officerId) {
        $sql = "INSERT INTO warranties
                    (serial_number, product_id, customer_id, invoice_no, purchase_date, warranty_months, expiry_date, created_by)
                VALUES (?, ?, ?, ?, ?, ?, DATE_ADD(?, INTERVAL ? MONTH), ?)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("siissisii", $serialNo, $productId, $customerId, $invoiceNo, $purchaseDate,
                          $months, $purchaseDate, $months, $officerId);
        $stmt->execute();
        $stmt->close();
    }

    // One warranty by serial number, or null
    public function findWarranty($serial) {
        $sql = "SELECT warranties.serial_number AS serial_no, warranties.invoice_no, warranties.purchase_date, warranties.warranty_months,
                       warranties.expiry_date, DATEDIFF(warranties.expiry_date, CURDATE()) AS days_left,
                       products.name AS product, users.user_id AS customer_id, users.full_name AS customer, users.phone
                FROM warranties
                JOIN products ON products.product_id = warranties.product_id
                JOIN users ON users.user_id = warranties.customer_id
                WHERE warranties.serial_number = ?";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $serial);
        $stmt->execute();
        $w = $stmt->get_result()->fetch_assoc();   // null if not found
        $stmt->close();

        return $w;
    }

    // Warranties of each product
    public function warrantiesByProduct() {
        $sql = "SELECT products.name,
                       COUNT(warranties.warranty_id) AS total,
                       COALESCE(SUM(warranties.expiry_date > DATE_ADD(CURDATE(), INTERVAL 30 DAY)), 0) AS active,
                       COALESCE(SUM(warranties.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)), 0) AS expiring,
                       COALESCE(SUM(warranties.expiry_date < CURDATE()), 0) AS expired
                FROM products
                LEFT JOIN warranties ON warranties.product_id = products.product_id
                GROUP BY products.product_id, products.name
                ORDER BY products.product_id";
        return $this->conn->query($sql);
    }

    // Names of all products
    public function productNames() {
        $productNames = array();
        $result = $this->conn->query("SELECT name FROM products ORDER BY product_id");
        while ($row = $result->fetch_assoc()) {
            $productNames[] = $row["name"];
        }

        return $productNames;
    }

    // Registrations of each product in one month (2026-12)
    public function countByMonth($month, $productNames) {
        $counts = array();
        foreach ($productNames as $name) {
            $counts[$name] = 0;
        }

        $stmt = $this->conn->prepare("SELECT products.name, COUNT(*) AS n
                                FROM warranties JOIN products ON products.product_id = warranties.product_id
                                WHERE DATE_FORMAT(warranties.purchase_date, '%Y-%m') = ?
                                GROUP BY products.name");
        $stmt->bind_param("s", $month);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $counts[$row["name"]] = $row["n"];
        }
        $stmt->close();

        return $counts;
    }

    // One active officer account by email, or null
    public function findOfficer($email) {
        $stmt = $this->conn->prepare("SELECT user_id, full_name, password_hash FROM users
                                WHERE email = ? AND role = 'officer' AND account_status = 'active'");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();   // null if no such officer
        $stmt->close();

        return $user;
    }
}
