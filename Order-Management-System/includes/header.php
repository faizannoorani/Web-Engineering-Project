<?php
// Shared page header. Set $pageTitle before including this file.
$currentPage = basename($_SERVER['PHP_SELF']);
$role = $_SESSION['role'] ?? null;

if ($role === 'admin') {
    $links = [
        'admin-dashboard.php'  => 'Dashboard',
        'approvals.php'        => 'Order Approvals',
        'reports-dispatch.php' => 'Reports &amp; Dispatch',
    ];
} elseif ($role === 'employee') {
    $links = [
        'employee-dashboard.php' => 'Dashboard',
        'new-order.php'          => 'New Order',
        'my-orders.php'          => 'My Orders',
        'commission.php'         => 'Commission',
    ];
} else {
    $links = [
        'index.php' => 'Home',
        'login.php' => 'Login',
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle ?? 'Order Management System') ?> | Order Management System</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>

  <header>
    <h1><a href="index.php">Order Management System</a></h1>
    <nav id="main-nav">
      <ul>
        <?php foreach ($links as $href => $label): ?>
          <li><a href="<?= $href ?>"<?= $currentPage === $href ? ' class="active"' : '' ?>><?= $label ?></a></li>
        <?php endforeach; ?>
        <li><a href="#" id="theme-toggle">🌙 Dark Mode</a></li>
        <?php if ($role): ?>
          <li><a href="logout.php">Logout (<?= e($_SESSION['name']) ?>)</a></li>
        <?php endif; ?>
      </ul>
    </nav>
  </header>

  <main>
