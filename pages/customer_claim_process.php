<?php
/** POST handler: validates ownership and coverage on the SERVER before saving a claim. */
require_once __DIR__ . '/customer_common.php';
require_login('customer');
require_once __DIR__ . '/../includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: customer_submit_claim.php');
    exit;
}

function claim_fail(string $message, array $old): void
{
    $_SESSION['customer_claim_old'] = $old;
    customer_flash_set('error', $message);
    header('Location: customer_submit_claim.php');
    exit;
}

$customerId = (int) $_SESSION['user_id'];
$warrantyId = filter_var($_POST['warranty_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$issueValue = $_POST['problem_description'] ?? '';
$issue = is_string($issueValue) ? trim($issueValue) : '';
$old = ['warranty_id' => $warrantyId ?: '', 'problem_description' => $issue];

if (!customer_valid_csrf()) claim_fail('Your form session expired. Reload and try again.', $old);
if (!$warrantyId) claim_fail('Please select an eligible warranty.', $old);
if (customer_text_length($issue) < 10 || customer_text_length($issue) > 3000) {
    claim_fail('Please describe the problem using 10–3000 characters.', $old);
}

try {
    $conn->begin_transaction();
    // Never trust the dropdown or query parameter alone: verify this customer owns the warranty.
    $stmt = $conn->prepare(
        'SELECT warranty_id FROM warranties
         WHERE warranty_id = ? AND customer_id = ? AND expiry_date >= CURDATE()
         LIMIT 1 FOR UPDATE'
    );
    $stmt->bind_param('ii', $warrantyId, $customerId);
    $stmt->execute();
    $owned = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$owned) {
        $conn->rollback();
        claim_fail('This warranty is expired, unavailable, or does not belong to your account.', $old);
    }

    $stmt = $conn->prepare(
        "INSERT INTO claims (warranty_id, customer_id, claim_date, problem_description, status)
         VALUES (?, ?, CURDATE(), ?, 'Pending')"
    );
    $stmt->bind_param('iis', $warrantyId, $customerId, $issue);
    $stmt->execute();
    $claimId = (int) $conn->insert_id;
    $stmt->close();
    $conn->commit();
} catch (mysqli_sql_exception $ex) {
    $conn->rollback();
    claim_fail('Could not submit the claim. Please try again.', $old);
}

unset($_SESSION['customer_claim_old']);
customer_flash_set('success', 'Claim CLM-' . $claimId . ' submitted successfully. Current status: Pending.');
header('Location: customer_claims.php?claim=' . $claimId . '#claim-detail');
exit;
