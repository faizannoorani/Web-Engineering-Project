<?php
// Shared page header. Set $pageTitle (and optionally $bodyClass) before including.
$currentPage = basename($_SERVER['PHP_SELF']);
$role = current_role();
$categories = all_categories($pdo);
$activeCat = $_GET['category'] ?? '';
$searchQ = $_GET['q'] ?? '';

$staffLinks = [];
if ($role === 'admin') {
    $staffLinks = [
        'admin-dashboard.php'  => 'Dashboard',
        'approvals.php'        => 'Order Approvals',
        'admin-products.php'   => 'Products',
        'reports-dispatch.php' => 'Reports &amp; Dispatch',
    ];
} elseif ($role === 'employee') {
    $staffLinks = [
        'employee-dashboard.php' => 'Dashboard',
        'new-order.php'          => 'New Order',
        'my-orders.php'          => 'My Orders',
        'commission.php'         => 'Commission',
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Online Shopping') ?> | <?= SITE_NAME ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="<?= e($bodyClass ?? '') ?>">

  <div class="topbar">
    <div class="container topbar-inner">
      <span>🚚 Free delivery on orders over <?= rs(FREE_DELIVERY_OVER) ?></span>
      <span class="hide-sm">💵 Cash on Delivery available all over Pakistan</span>
      <span class="hide-sm">📞 Help: 0300-1234567</span>
    </div>
  </div>

  <header class="site-header">
    <div class="container header-inner">
      <a href="index.php" class="logo"><span class="logo-mark">S</span><?= SITE_NAME ?></a>

      <form action="products.php" method="get" class="search-form" role="search">
        <input type="search" name="q" value="<?= e($searchQ) ?>" placeholder="Search for shoes, shirts, perfumes..." aria-label="Search products">
        <button type="submit" aria-label="Search">🔍</button>
      </form>

      <div class="header-actions">
        <?php if (is_logged_in()): ?>
          <div class="account-menu">
            <button type="button" class="account-btn" id="account-btn">👤 <span class="hide-sm">Hi, <?= e(explode(' ', $_SESSION['name'])[0]) ?></span> ▾</button>
            <div class="account-dropdown" id="account-dropdown">
              <span class="dropdown-role"><?= e(ucfirst($role)) ?> account</span>
              <?php if ($role === 'customer'): ?>
                <a href="my-orders.php">My Orders</a>
                <a href="cart.php">My Cart</a>
              <?php else: ?>
                <a href="<?= role_home($role) ?>">My Dashboard</a>
              <?php endif; ?>
              <a href="logout.php">Logout</a>
            </div>
          </div>
        <?php else: ?>
          <a href="login.php" class="header-link">Login</a>
          <a href="signup.php" class="btn btn-small">Sign Up</a>
        <?php endif; ?>
        <a href="cart.php" class="cart-link" aria-label="Cart">🛒<?php if (cart_count()): ?><span class="cart-count"><?= cart_count() ?></span><?php endif; ?></a>
        <button type="button" class="menu-toggle" id="menu-toggle" aria-label="Menu">☰</button>
      </div>
    </div>

    <nav class="category-bar" id="category-bar">
      <div class="container category-inner">
        <a href="index.php"<?= $currentPage === 'index.php' ? ' class="active"' : '' ?>>Home</a>
        <a href="products.php"<?= $currentPage === 'products.php' && !$activeCat && !$searchQ ? ' class="active"' : '' ?>>All Products</a>
        <?php foreach ($categories as $c): ?>
          <a href="products.php?category=<?= e($c['slug']) ?>"<?= $activeCat === $c['slug'] ? ' class="active"' : '' ?>><?= e($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </nav>

    <?php if ($staffLinks): ?>
      <nav class="staff-bar">
        <div class="container category-inner">
          <span class="staff-label"><?= $role === 'admin' ? 'Admin Panel' : 'Employee Panel' ?></span>
          <?php foreach ($staffLinks as $href => $label): ?>
            <a href="<?= $href ?>"<?= $currentPage === $href ? ' class="active"' : '' ?>><?= $label ?></a>
          <?php endforeach; ?>
        </div>
      </nav>
    <?php endif; ?>
  </header>

  <main class="container page-main">
