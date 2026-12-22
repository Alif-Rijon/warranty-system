<?php
// AccountModel.php - MODEL. Owner: Member 3 (common pages for every role)
// Only database work (SQL). No HTML and no $_POST / $_GET here.

class AccountModel {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    // Account of the logged-in user
    public function findActiveUser($userId) {
        $stmt = $this->pdo->prepare("
            SELECT user_id, full_name, email, role,
                   phone, address, profile_photo
            FROM users
            WHERE user_id = ?
              AND account_status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user;
    }

    // Save the profile form
    public function updateProfile($fullName, $phone, $address, $photoName, $userId) {
        $stmt = $this->pdo->prepare("
            UPDATE users
            SET full_name = ?,
                phone = ?,
                address = ?,
                profile_photo = ?
            WHERE user_id = ?
        ");

        $stmt->execute([
            $fullName,
            $phone,
            $address,
            $photoName,
            $userId
        ]);
    }

    // Role of an active account
    public function findRole($userId) {
        $stmt = $this->pdo->prepare("
            SELECT role
            FROM users
            WHERE user_id = ?
              AND account_status = 'active'
            LIMIT 1
        ");
        $stmt->execute([$userId]);
        $role = $stmt->fetchColumn();

        return $role;
    }

    // Existing password hash
    public function findPasswordHash($userId) {
        $stmt = $this->pdo->prepare("
            SELECT password_hash
            FROM users
            WHERE user_id = ?
            LIMIT 1
        ");

        $stmt->execute([$userId]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user;
    }

    // Save the new password hash
    public function updatePassword($newHash, $userId, $oldHash) {
        $update = $this->pdo->prepare("
            UPDATE users
            SET password_hash = ?
            WHERE user_id = ?
            AND password_hash = ?
        ");

        $update->execute([
            $newHash,
            $userId,
            $oldHash
        ]);

        return $update->rowCount();
    }
}
