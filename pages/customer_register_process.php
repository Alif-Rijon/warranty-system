<?php
/** POST handler: secure customer registration. Never stores plain passwords. */
require_once __DIR__ . '/customer_common.php';
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: customer_register.php');
    exit;
}

function registration_fail(string $message, array $old): void
{
    $_SESSION['customer_register_old'] = $old;
    customer_flash_set('error', $message);
    header('Location: customer_register.php');
    exit;
}

$old = [
    'full_name' => trim((string) ($_POST['full_name'] ?? '')),
    'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
    'phone' => trim((string) ($_POST['phone'] ?? '')),
    'address' => trim((string) ($_POST['address'] ?? '')),
];

if (!customer_valid_csrf()) registration_fail('Your form session expired. Reload and try again.', $old);
$name = $old['full_name'];
$email = $old['email'];
$phone = $old['phone'];
$address = $old['address'];
$password = $_POST['password'] ?? '';
$confirmation = $_POST['confirm_password'] ?? '';

if ($name === '' || customer_text_length($name) > 100) {
    registration_fail('Enter a full name (up to 100 characters).', $old);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
    registration_fail('Enter a valid email address.', $old);
}
if ($phone !== '' && !preg_match('/^01[3-9][0-9]{8}$/', $phone)) {
    registration_fail('Phone must be a valid 11-digit Bangladesh number, or left blank.', $old);
}
if (customer_text_length($address) > 255) {
    registration_fail('Address must be 255 characters or fewer.', $old);
}
if (!is_string($password) || !is_string($confirmation) || strlen($password) < 8 || $password !== $confirmation) {
    registration_fail('Password must be at least 8 characters and match its confirmation.', $old);
}

try {
    $stmt = $conn->prepare('SELECT user_id FROM users WHERE email = ? LIMIT 1');
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $exists = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if ($exists) registration_fail('This email is already registered. Please sign in.', $old);

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = 'customer';
    $stmt = $conn->prepare('INSERT INTO users (full_name, email, password_hash, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)');
    $stmt->bind_param('ssssss', $name, $email, $hash, $role, $phone, $address);
    $stmt->execute();
    $stmt->close();
} catch (mysqli_sql_exception $ex) {
    // The unique email constraint also protects against duplicate concurrent registration.
    registration_fail($ex->getCode() === 1062 ? 'This email is already registered.' : 'Could not create account. Please try again.', $old);
}

unset($_SESSION['customer_register_old']);
customer_flash_set('success', 'Customer account created successfully. Please sign in.');
header('Location: customer_register.php');
exit;
