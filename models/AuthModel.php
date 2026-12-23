<?php
// NEW: AuthModel.php - the SQL of the old pages/login_process.php files. Only the SQL is here.

class AuthModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // NEW: called from AuthController -> loginProcess()
    public function findByEmail($email) {
        $stmt = $this->conn->prepare("SELECT user_id, full_name, password_hash, role, account_status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();   
        $stmt->close();

        return $user;
    }
}
