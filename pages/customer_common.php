<?php
/** Member 4 helpers for the customer-facing PHP pages.
 *  Reuses the team's auth.php, functions.php, style.css and layout.css.
 *  Kept separate from shared files for safe integration/MVC conversion.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

function customer_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function customer_text_length(string $text): int
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

function customer_lowercase(string $text): string
{
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}

function customer_csrf_token(): string
{
    if (empty($_SESSION['customer_csrf_token'])) {
        $_SESSION['customer_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['customer_csrf_token'];
}

function customer_valid_csrf(): bool
{
    $given = $_POST['csrf_token'] ?? '';
    return is_string($given) && hash_equals(customer_csrf_token(), $given);
}

function customer_flash_set(string $type, string $message): void
{
    $_SESSION['customer_flash'] = ['type' => $type, 'message' => $message];
}

function customer_flash_take(): ?array
{
    $flash = $_SESSION['customer_flash'] ?? null;
    unset($_SESSION['customer_flash']);
    return is_array($flash) ? $flash : null;
}

function customer_flash_display(?array $flash): void
{
    if (!$flash) return;
    $type = ($flash['type'] ?? '') === 'success' ? 'customer-alert-success' : 'customer-alert-error';
    echo '<div class="customer-alert ' . $type . '" role="status">'
       . customer_e($flash['message'] ?? '') . '</div>';
}

function customer_status_badge(string $status): string
{
    $map = [
        'Active' => 'badge-active',
        'Expiring Soon' => 'badge-expiring',
        'Expired' => 'badge-expired',
        'Pending' => 'badge-expiring',
        'In Service' => 'customer-badge-service',
        'Repaired' => 'badge-active',
        'Replaced' => 'badge-active',
        'Rejected' => 'badge-expired',
        'Delivered' => 'customer-badge-delivered',
    ];
    $class = $map[$status] ?? 'customer-badge-service';
    return '<span class="badge ' . $class . '">' . customer_e($status) . '</span>';
}

function customer_readable_date(?string $date): string
{
    return $date ? customer_e(show_date($date)) : '—';
}

/** Outputs the shared header and customer sidebar (or the public layout). */
function customer_page_start(string $title, ?string $active = null): void
{
    $public = $active === null;
    $menu = [
        'dashboard' => ['Dashboard', 'customer_dashboard.php'],
        'warranties' => ['My Warranties', 'customer_warranties.php'],
        'submit' => ['Submit Claim', 'customer_submit_claim.php'],
        'claims' => ['My Claims', 'customer_claims.php'],
    ];
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= customer_e($title) ?> | WarrantyDesk</title>
  <link rel="stylesheet" href="../css/style.css">
  <link rel="stylesheet" href="../css/layout.css">
  <link rel="stylesheet" href="../css/status.css">
  <link rel="stylesheet" href="../css/customer.css">
  <link rel="stylesheet" href="../css/customer_php.css">
  <script src="../js/customer_php.js" defer></script>
</head>
<body>
  <header class="header">
    <a class="brand customer-brand" href="../index.html">WarrantyDesk</a>
    <nav class="customer-top-links" aria-label="Quick links">
      <a href="public_check.php">Check Warranty</a>
      <?php if ($public): ?>
        <a href="customer_register.php">Register</a>
        <a href="login.php?role=customer">Sign in</a>
      <?php else: ?>
        <a href="logout.php">Logout</a>
      <?php endif; ?>
    </nav>
  </header>
  <?php if ($public): ?>
    <main class="customer-public-wrap">
  <?php else: ?>
    <div class="wrapper">
      <aside class="sidebar" aria-label="Customer navigation">
        <div class="menu-title">Customer</div>
        <?php foreach ($menu as $key => $item): ?>
          <a href="<?= customer_e($item[1]) ?>"<?= $active === $key ? ' class="active" aria-current="page"' : '' ?>><?= customer_e($item[0]) ?></a>
        <?php endforeach; ?>
        <div class="menu-title">Other</div>
        <a href="public_check.php">Public Warranty Check</a>
        <a href="profile.php">Profile</a>
        <a href="change_password.php">Change Password</a>
      </aside>
      <main class="main">
  <?php endif;
}

function customer_page_end(?string $active = null): void
{
    if ($active === null) {
        echo '</main>';
    } else {
        echo '</main></div>';
    }
    ?>
    <footer class="footer">&copy; <?= date('Y') ?> WarrantyDesk &middot; Warranty and Service Management System</footer>
</body>
</html>
    <?php
}
