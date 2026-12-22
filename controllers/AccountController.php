<?php
// AccountController.php - CONTROLLER. Owner: Member 3 (common pages for every role)
// Takes the request, asks AccountModel for data, then shows a view or redirects.
require_once __DIR__ . "/Controller.php";

class AccountController extends Controller {
    private $model;

    public function __construct($model) {
        $this->model = $model;
    }

    // index.php?page=profile
    public function profile() {
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?page=login");
            exit;
        }

        $userId = (int) $_SESSION['user_id'];

        if (empty($_SESSION['profile_csrf'])) {
            $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
        }

        $error = '';
        $success = isset($_GET['updated'])
            ? 'Your profile has been updated successfully.'
            : '';

        // Only active accounts can use this page.
        $user = $this->model->findActiveUser($userId);

        if (!$user) {
            http_response_code(404);
            exit('Account not found.');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            if (!hash_equals(
                $_SESSION['profile_csrf'],
                (string) ($_POST['csrf_token'] ?? '')
            )) {
                http_response_code(403);
                exit('Invalid form token.');
            }

            $fullName = trim((string) ($_POST['full_name'] ?? ''));
            $phone = trim((string) ($_POST['phone'] ?? ''));
            $address = trim((string) ($_POST['address'] ?? ''));

            if (
                $fullName === '' ||
                $phone === '' ||
                $address === ''
            ) {
                $error = 'All required fields must be completed.';
            } elseif (
                // Limits match users.full_name VARCHAR(100) and users.address VARCHAR(255).
                mb_strlen($fullName) > 100 ||
                mb_strlen($address) > 255
            ) {
                $error = 'A profile field exceeds the allowed length.';
            } elseif (!preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
                $error = 'Enter a valid 11-digit Bangladesh mobile number.';
            } else {

                $photoName = $user['profile_photo'];

                $upload = $_FILES['profile_photo'] ?? null;
                $hasUpload = $upload &&
                    $upload['error'] !== UPLOAD_ERR_NO_FILE;

                if ($hasUpload) {
                    if ($upload['error'] !== UPLOAD_ERR_OK) {
                        $error = 'Image upload failed.';
                    } elseif ($upload['size'] > 2 * 1024 * 1024) {
                        $error = 'Image must be 2 MB or smaller.';
                    } elseif (!is_uploaded_file($upload['tmp_name'])) {
                        $error = 'Invalid uploaded file.';
                    } else {

                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = $finfo->file($upload['tmp_name']);

                        $allowedTypes = [
                            'image/jpeg' => 'jpg',
                            'image/png' => 'png',
                            'image/webp' => 'webp'
                        ];

                        if (!isset($allowedTypes[$mime])) {
                            $error = 'Only JPG, PNG and WebP images are allowed.';
                        } else {
                            $imageInfo = @getimagesize($upload['tmp_name']);

                            if ($imageInfo === false) {
                                $error = 'The uploaded image is invalid.';
                            } else {
                                $extension = $allowedTypes[$mime];
                                $photoName = bin2hex(random_bytes(16)) . '.' . $extension;

                                $uploadDir = dirname(__DIR__) . '/uploads/';

                                if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                                    $error = 'Profile image directory is unavailable.';
                                } elseif (!move_uploaded_file(
                                    $upload['tmp_name'],
                                    $uploadDir . $photoName
                                )) {
                                    $error = 'Could not save the profile image.';
                                }
                            }
                        }
                    }
                }

                if ($error === '') {
                    try {
                        $this->model->updateProfile($fullName, $phone, $address, $photoName, $userId);

                        $_SESSION['full_name'] = $fullName;
                        $_SESSION['name'] = $fullName;

                        // Delete the photo that was just replaced.
                        $oldPhoto = (string) $user['profile_photo'];

                        if (
                            $oldPhoto !== $photoName &&
                            preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $oldPhoto) &&
                            is_file(dirname(__DIR__) . '/uploads/' . $oldPhoto)
                        ) {
                            unlink(dirname(__DIR__) . '/uploads/' . $oldPhoto);
                        }

                        header("Location: index.php?page=profile&updated=1");
                        exit;

                    } catch (PDOException $e) {
                        // Do not keep a new photo that the database never recorded.
                        if ($photoName !== $user['profile_photo']) {
                            @unlink(dirname(__DIR__) . '/uploads/' . $photoName);
                        }

                        error_log($e->getMessage());
                        $error = 'Unable to update your profile.';
                    }
                }
            }
        }

        $photoUrl = 'images/profile-default.png';

        if (
            !empty($user['profile_photo']) &&
            preg_match(
                '/^[a-f0-9]{32}\.(jpg|png|webp)$/',
                $user['profile_photo']
            ) &&
            is_file(dirname(__DIR__) . '/uploads/' . $user['profile_photo'])
        ) {
            $photoUrl = 'uploads/' . rawurlencode($user['profile_photo']);
        }

        $this->render("account/profile", compact("error", "success", "user", "photoUrl"));
    }

    // index.php?page=change_password
    public function changePassword() {
        // 1. Check login session
        if (!isset($_SESSION['user_id'])) {
            header("Location: index.php?page=login");
            exit;
        }

        $userId = (int) $_SESSION['user_id'];

        // Check the account in the database, not only in the session.
        $role = $this->model->findRole($userId);

        if ($role === false) {
            header("Location: index.php?page=login");
            exit;
        }

        // 3. Generate CSRF token
        if (empty($_SESSION['password_csrf'])) {
            $_SESSION['password_csrf'] = bin2hex(random_bytes(32));
        }

        // Form messages
        $errors = [
            'current' => '',
            'new' => '',
            'confirm' => ''
        ];

        $generalError = '';
        $success = '';

        // 4. Process password change
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {

            if (!hash_equals(
                $_SESSION['password_csrf'],
                postText('csrf_token')
            )) {
                http_response_code(403);
                exit('Invalid security token. Please refresh the page.');
            }

            $currentPassword = postText('currentPassword');
            $newPassword = postText('newPassword');
            $confirmPassword = postText('confirmPassword');

            // 5. Server-side validation

            if ($currentPassword === '') {
                $errors['current'] = 'Current password is required.';
            }

            if ($newPassword === '') {
                $errors['new'] = 'New password is required.';
            } elseif (mb_strlen($newPassword) < 8) {
                $errors['new'] =
                    'Password must contain at least 8 characters.';
            } elseif (strlen($newPassword) > 72) {
                // bcrypt only uses the first 72 bytes
                $errors['new'] =
                    'Password is too long (maximum 72 bytes; '
                    . 'non-English characters use more than one).';
            }

            if ($confirmPassword === '') {
                $errors['confirm'] =
                    'Please confirm your new password.';
            } elseif ($newPassword !== $confirmPassword) {
                $errors['confirm'] =
                    'New password and confirmation do not match.';
            }

            // 6. Check database if input validation passes
            if (!array_filter($errors)) {
                try {

                    // Read existing password hash
                    $user = $this->model->findPasswordHash($userId);

                    if (!$user) {
                        $generalError = 'Account not found.';
                    } elseif (
                        !password_verify(
                            $currentPassword,
                            $user['password_hash']
                        )
                    ) {
                        $errors['current'] =
                            'Current password is incorrect.';

                    } elseif (
                        password_verify(
                            $newPassword,
                            $user['password_hash']
                        )
                    ) {
                        $errors['new'] =
                            'New password must differ from the current password.';

                    } else {

                        // 7. Securely hash the new password
                        $newHash = password_hash(
                            $newPassword,
                            PASSWORD_DEFAULT
                        );

                        // 8. Update password in MySQL
                        // The old-hash condition prevents overwriting
                        // another password update made at the same time.
                        $changed = $this->model->updatePassword($newHash, $userId, $user['password_hash']);

                        if ($changed === 1) {

                            // 9. Regenerate session ID
                            session_regenerate_id(true);

                            // Rotate CSRF token after success
                            $_SESSION['password_csrf'] =
                                bin2hex(random_bytes(32));

                            $success =
                                'Your password has been changed successfully.';

                        } else {
                            $generalError =
                                'Password could not be updated. Please try again.';
                        }
                    }

                } catch (PDOException $e) {
                    // Do not expose database errors to users
                    error_log($e->getMessage());

                    $generalError =
                        'A database error occurred. Please try again.';
                }
            }
        }

        $this->render("account/change_password", compact("role", "errors", "generalError", "success"));
    }
}
