<?php
/** Member 4 helpers for the customer-facing PHP pages.
 *  Reuses the team's auth.php, functions.php, style.css and layout.css.
 *  Kept separate from shared files for safe integration/MVC conversion.
 */
declare(strict_types=1);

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
