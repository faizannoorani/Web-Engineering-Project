<?php
// ---------------------------------------------------------
// Session, access control and helpers used by every page
// ---------------------------------------------------------
session_start();

require_once __DIR__ . '/../config/db.php';

const SITE_NAME = 'ShopEase';
const FREE_DELIVERY_OVER = 3000;
const DELIVERY_FEE = 200;

/* ---------------- Users & roles ---------------- */

function current_role(): ?string
{
    return $_SESSION['role'] ?? null;
}

function is_logged_in(): bool
{
    return isset($_SESSION['user_id']);
}

/** Home page for each role after login. */
function role_home(?string $role): string
{
    return ['admin' => 'admin-dashboard.php', 'employee' => 'employee-dashboard.php'][$role] ?? 'index.php';
}

/**
 * Allow only the given role(s). Guests are sent to login and brought back afterwards.
 * @param string|string[] $roles
 */
function require_role($roles): void
{
    $roles = (array) $roles;
    if (!is_logged_in()) {
        header('Location: login.php?redirect=' . urlencode(basename($_SERVER['REQUEST_URI'])));
        exit;
    }
    if (!in_array(current_role(), $roles, true)) {
        flash('You do not have permission to open that page.', 'error');
        header('Location: ' . role_home(current_role()));
        exit;
    }
}

/** Only allow redirects to pages of this site (prevents open redirects). */
function safe_redirect(?string $target, string $fallback): string
{
    if ($target && preg_match('/^[a-z0-9\-]+\.php(\?[A-Za-z0-9=&%\-_.]*)?$/', $target)) {
        return $target;
    }
    return $fallback;
}

/* ---------------- Output helpers ---------------- */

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

function payment_label(string $method): string
{
    return ['cod' => 'Cash on Delivery', 'partial' => 'Partial Payment', 'full' => 'Full / Advance Payment'][$method] ?? $method;
}

/** Discount percentage for a product, or 0. */
function discount_percent($price, $oldPrice): int
{
    if (!$oldPrice || $oldPrice <= $price) {
        return 0;
    }
    return (int) round(100 - ($price / $oldPrice) * 100);
}

/** Star rating as HTML. */
function stars($rating): string
{
    $full = (int) round((float) $rating);
    return '<span class="stars" aria-label="' . e($rating) . ' out of 5">'
        . str_repeat('★', $full) . '<span class="stars-off">' . str_repeat('★', 5 - $full) . '</span></span>';
}

/* ---------------- Security ---------------- */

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
        exit('Invalid request. Please go back, refresh the page and try again.');
    }
}

/* ---------------- Flash messages ---------------- */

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

/* ---------------- Shopping cart (stored in the session) ---------------- */

/** @return array<int,int> product_id => quantity */
function cart(): array
{
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    return array_sum(cart());
}

function cart_set(int $productId, int $qty): void
{
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = min($qty, 99);
    }
}

/** Cart lines with product data from the database. */
function cart_items(PDO $pdo): array
{
    $cart = cart();
    if (!$cart) {
        return [];
    }
    $ids = array_keys($cart);
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM products WHERE is_active = 1 AND id IN ($in)");
    $stmt->execute($ids);

    $items = [];
    foreach ($stmt as $p) {
        $p['qty'] = $cart[$p['id']];
        $p['line_total'] = $p['qty'] * $p['price'];
        $items[] = $p;
    }
    return $items;
}

function delivery_fee(float $subtotal): float
{
    return ($subtotal == 0 || $subtotal >= FREE_DELIVERY_OVER) ? 0 : DELIVERY_FEE;
}

/* ---------------- Shared data ---------------- */

function all_categories(PDO $pdo): array
{
    static $cats = null;
    if ($cats === null) {
        $cats = $pdo->query('SELECT * FROM categories ORDER BY sort_order, name')->fetchAll();
    }
    return $cats;
}

/** Product card used on home, category and search pages. */
function product_card(array $p): string
{
    $off = discount_percent($p['price'], $p['old_price']);
    $html = '<article class="product-card">';
    $html .= '<a href="product.php?id=' . (int) $p['id'] . '" class="product-img">';
    $html .= '<img src="' . e($p['image'] ?: 'images/no-image.svg') . '" alt="' . e($p['name']) . '" loading="lazy" decoding="async">';
    if ($off) {
        $html .= '<span class="badge-off">-' . $off . '%</span>';
    }
    $html .= '</a><div class="product-info">';
    $html .= '<a href="product.php?id=' . (int) $p['id'] . '" class="product-name">' . e($p['name']) . '</a>';
    $html .= '<div class="price-row"><span class="price">' . rs($p['price']) . '</span>';
    if ($off) {
        $html .= '<span class="old-price">' . rs($p['old_price']) . '</span>';
    }
    $html .= '</div><div class="rating-row">' . stars($p['rating']) . ' <small>(' . e($p['rating']) . ')</small></div>';
    $html .= '<form method="post" action="cart.php" class="add-form">' . csrf_field()
        . '<input type="hidden" name="action" value="add"><input type="hidden" name="product_id" value="' . (int) $p['id'] . '">'
        . '<button type="submit" class="btn btn-small btn-block"' . ($p['stock'] < 1 ? ' disabled' : '') . '>'
        . ($p['stock'] < 1 ? 'Out of stock' : 'Add to Cart') . '</button></form>';
    $html .= '</div></article>';
    return $html;
}
