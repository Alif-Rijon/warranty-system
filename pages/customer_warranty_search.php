<?php
/** Member 4: authenticated AJAX/JSON warranty search. */
declare(strict_types=1);

require_once __DIR__ . '/customer_common.php';
require_login('customer');
require_once __DIR__ . '/../includes/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    header('Allow: GET');
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$customerId = (int) $_SESSION['user_id'];
$query = trim((string) ($_GET['q'] ?? ''));
if (customer_text_length($query) > 100) {
    http_response_code(400);
    echo json_encode(['error' => 'Search is too long']);
    exit;
}

// A bound customer_id prevents reading another customer's warranties.
// Search the joined product name and product serial number on the server.
$sql = 'SELECT w.warranty_id, w.serial_number, w.purchase_date, w.expiry_date, p.name AS product
        FROM warranties w
        JOIN products p ON p.product_id = w.product_id
        WHERE w.customer_id = ? AND (p.name LIKE ? OR w.serial_number LIKE ?)
        ORDER BY w.expiry_date DESC, w.warranty_id DESC';
$like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query) . '%';
$stmt = $conn->prepare($sql);
$stmt->bind_param('iss', $customerId, $like, $like);
$stmt->execute();
$result = $stmt->get_result();
$warranties = [];
while ($row = $result->fetch_assoc()) {
    $status = warranty_status($row['expiry_date']);
    $warranties[] = [
        'warranty_id' => (int) $row['warranty_id'],
        'product' => $row['product'],
        'serial_number' => $row['serial_number'],
        'purchased' => show_date($row['purchase_date']),
        'expires' => show_date($row['expiry_date']),
        'status' => $status,
        'eligible' => $status !== 'Expired',
    ];
}
$stmt->close();

echo json_encode(['warranties' => $warranties], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
