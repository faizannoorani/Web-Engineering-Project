<?php
require_once 'includes/auth.php';
require_role('employee');

$uid = $_SESSION['user_id'];

$stmt = $pdo->prepare(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'pending'), 0)  AS pending,
            COALESCE(SUM(status = 'approved'), 0) AS approved,
            COALESCE(SUM(status = 'rejected'), 0) AS rejected
     FROM orders WHERE employee_id = ?"
);
$stmt->execute([$uid]);
$stats = $stmt->fetch();

// Commission for the current month (approved orders only)
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0) FROM orders
     WHERE employee_id = ? AND status = 'approved'
       AND YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE())"
);
$stmt->execute([$uid]);
$monthCommission = (float) $stmt->fetchColumn() * COMMISSION_RATE;

$stmt = $pdo->prepare('SELECT * FROM orders WHERE employee_id = ? ORDER BY created_at DESC, id DESC LIMIT 5');
$stmt->execute([$uid]);
$recent = $stmt->fetchAll();

$pageTitle = 'Employee Dashboard';
require 'includes/header.php';
?>
    <h1 class="page-heading">Welcome, <?= e($_SESSION['name']) ?></h1>
    <?= show_flash() ?>

    <section class="card-container">
      <article class="card">
        <h3>Total Orders</h3>
        <p class="number"><?= (int) $stats['total'] ?></p>
      </article>
      <article class="card orange">
        <h3>Pending Orders</h3>
        <p class="number"><?= (int) $stats['pending'] ?></p>
      </article>
      <article class="card green">
        <h3>Approved Orders</h3>
        <p class="number"><?= (int) $stats['approved'] ?></p>
      </article>
      <article class="card">
        <h3>Commission (<?= date('M Y') ?>)</h3>
        <p class="number"><?= rs($monthCommission) ?></p>
      </article>
    </section>

    <section class="box">
      <h3>Workflow</h3>
      <p class="workflow">Login &rarr; Dashboard &rarr; Submit Order &rarr; Pending &rarr; Admin Review &rarr; Approved / Rejected &rarr; Dispatch</p>
    </section>

    <section class="box">
      <h3>Recent Orders</h3>
      <?php if (!$recent): ?>
        <p>No orders yet.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Order ID</th><th>Customer</th><th>Amount</th><th>Status</th></tr>
            <?php foreach ($recent as $o): ?>
              <tr>
                <td><?= order_no((int) $o['id']) ?></td>
                <td><?= e($o['customer_name']) ?></td>
                <td><?= rs($o['amount']) ?></td>
                <td><span class="status <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
      <p><a class="btn" href="new-order.php">+ Add New Order</a> <a class="btn btn-gray" href="my-orders.php">View All Orders</a></p>
    </section>
<?php require 'includes/footer.php'; ?>
