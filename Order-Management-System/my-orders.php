<?php
require_once 'includes/auth.php';
require_role('employee');

$stmt = $pdo->prepare('SELECT * FROM orders WHERE employee_id = ? ORDER BY created_at DESC, id DESC');
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$pageTitle = 'My Orders';
require 'includes/header.php';
?>
    <h2 class="page-title">My Orders / Order Status</h2>
    <?= show_flash() ?>

    <section class="box">
      <h3>Submitted Orders</h3>
      <?php if (!$orders): ?>
        <p>You have not submitted any orders yet. <a href="new-order.php">Add your first order</a>.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Order ID</th><th>Date</th><th>Customer</th><th>Contact</th><th>Amount</th><th>Received</th><th>Payment</th><th>Status</th><th>Dispatch</th></tr>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><?= order_no((int) $o['id']) ?></td>
                <td><?= e(date('d M Y', strtotime($o['created_at']))) ?></td>
                <td><?= e($o['customer_name']) ?></td>
                <td><?= e($o['contact']) ?></td>
                <td><?= rs($o['amount']) ?></td>
                <td><?= rs($o['received']) ?></td>
                <td><?= e(payment_label($o['payment_method'])) ?></td>
                <td><span class="status <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                <td><?= $o['tracking_number'] ? e($o['tracking_number']) : '-' ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
      <p><a class="btn" href="new-order.php">+ Add New Order</a></p>
    </section>
<?php require 'includes/footer.php'; ?>
