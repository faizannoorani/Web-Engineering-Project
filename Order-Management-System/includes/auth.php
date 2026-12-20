<?php
// ---------------------------------------------------------
// Session, access control and small helpers used by every page
// ---------------------------------------------------------
session_start();

require_once __DIR__ . '/../config/db.php';

/** Redirect to the login page unless the user is logged in with the given role. */
function require_role(string $role): void
{
    if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== $role) {
        header('Location: login.php');
        exit;
    }
}

/** Escape text before printing it into HTML (prevents XSS). */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Format a number as rupees. */
function rs($amount): string
{
    return 'Rs. ' . number_format((float) $amount);
}

/** Order number shown to users, e.g. ORD-101. */
function order_no(int $id): string
{
    return 'ORD-' . (100 + $id);
}

/** Readable payment method. */
function payment_label(string $method): string
{
    return ['cod' => 'Cash on Delivery', 'partial' => 'Partial Payment', 'full' => 'Full Payment'][$method] ?? $method;
}

/** CSRF token: every POST form includes it, every POST handler checks it. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid request. Please go back and try again.');
    }
}

/** One-time message shown after a redirect. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function show_flash(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert alert-' . e($f['type']) . '">' . e($f['message']) . '</div>';
}
