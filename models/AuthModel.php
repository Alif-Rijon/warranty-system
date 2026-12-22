<?php
// AuthModel.php - MODEL. Owner: Member 1 (login, logout), Member 3 (forgot password)
// Only database work (SQL). No HTML and no $_POST / $_GET here.

class AuthModel {
    private $conn;

    public function __construct($conn) {
        $this->conn = $conn;
    }

    // One account by email, or null
    public function findByEmail($email) {
        $stmt = $this->conn->prepare("SELECT user_id, full_name, password_hash, role, account_status FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();   
        $stmt->close();

        return $user;
    }
}
