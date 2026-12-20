<?php
require_once 'includes/auth.php';
$pageTitle = 'Home';
require 'includes/header.php';
?>
    <section class="hero">
      <h2>Manage Customer Orders Easily</h2>
      <p>
        Order Management System is a simple web application for businesses.
        Employees can submit customer orders with payment details, and the
        administrator can review, approve or reject them, check payments,
        track balances and prepare dispatch reports - all in one place.
      </p>
      <p>
        <?php if (($_SESSION['role'] ?? '') === 'admin'): ?>
          <a class="btn" href="admin-dashboard.php">Go to Admin Dashboard</a>
        <?php elseif (($_SESSION['role'] ?? '') === 'employee'): ?>
          <a class="btn" href="employee-dashboard.php">Go to My Dashboard</a>
        <?php else: ?>
          <a class="btn" href="login.php">Login</a>
        <?php endif; ?>
      </p>
    </section>

    <h2 class="page-title">Main Features</h2>
    <section class="card-container">
      <article class="card">
        <h3>Order Entry</h3>
        <p>Employees add customer and payment details quickly.</p>
      </article>
      <article class="card green">
        <h3>Order Approval</h3>
        <p>Admin reviews and approves or rejects orders.</p>
      </article>
      <article class="card orange">
        <h3>Commission</h3>
        <p>Employees can see their monthly commission.</p>
      </article>
      <article class="card red">
        <h3>Reports &amp; Dispatch</h3>
        <p>Admin views reports and dispatch information.</p>
      </article>
    </section>

    <section class="box">
      <h3>How It Works</h3>
      <p class="workflow">Login &rarr; Submit Order &rarr; Pending &rarr; Admin Review &rarr; Approved / Rejected &rarr; Dispatch</p>
    </section>
<?php require 'includes/footer.php'; ?>
