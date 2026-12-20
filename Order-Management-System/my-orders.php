<?php
// Customers see the orders they placed online; employees see the orders they entered.
require_once 'includes/auth.php';
require_role(['customer', 'employee']);

$isCustomer = current_role() === 'customer';
$column = $isCustomer ? 'customer_id' : 'employee_id';

$stmt = $pdo->prepare("SELECT * FROM orders WHERE $column = ? ORDER BY created_at DESC, id DESC");
$stmt->execute([$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

// Items for customer orders
$itemsByOrder = [];
if ($isCustomer && $orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare(
        "SELECT oi.*, p.image FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id IN ($in)"
    );
    $stmt->execute($ids);
    foreach ($stmt as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

/** Customer-friendly order status. */
function order_stage(array $o): array
{
    if ($o['status'] === 'rejected') {
        return ['Cancelled', 'rejected'];
    }
    if ($o['status'] === 'pending') {
        return ['Waiting for confirmation', 'pending'];
    }
    return [
        'ready' => ['Confirmed - packing', 'approved'],
        'dispatched' => ['Shipped', 'approved'],
        'returned' => ['Returned', 'rejected'],
    ][$o['dispatch_status']] ?? ['Confirmed', 'approved'];
}

$pageTitle = 'My Orders';
require 'includes/header.php';
?>
    <h1 class="page-heading">My Orders</h1>
    <?= show_flash() ?>

    <?php if (!$orders): ?>
      <div class="empty-state">
        <div class="empty-icon">📦</div>
        <h3>No orders yet</h3>
        <?php if ($isCustomer): ?>
          <p>When you place an order it will show up here.</p>
          <a href="products.php" class="btn">Start Shopping</a>
        <?php else: ?>
          <a href="new-order.php" class="btn">Add your first order</a>
        <?php endif; ?>
      </div>

    <?php elseif ($isCustomer): ?>
      <?php foreach ($orders as $o): ?>
        <?php [$stageText, $stageClass] = order_stage($o); ?>
        <section class="order-card">
          <div class="order-card-head">
            <div>
              <strong><?= order_no((int) $o['id']) ?></strong>
              <small>Placed on <?= e(date('d M Y, h:i A', strtotime($o['created_at']))) ?></small>
            </div>
            <span class="status <?= $stageClass ?>"><?= e($stageText) ?></span>
          </div>
          <?php foreach ($itemsByOrder[$o['id']] ?? [] as $it): ?>
            <div class="order-line">
              <img src="<?= e($it['image'] ?: 'images/no-image.svg') ?>" alt="">
              <span><?= e($it['product_name']) ?> <small>&times; <?= (int) $it['quantity'] ?></small></span>
              <strong><?= rs($it['price'] * $it['quantity']) ?></strong>
            </div>
          <?php endforeach; ?>
          <div class="order-card-foot">
            <span><?= e(payment_label($o['payment_method'])) ?></span>
            <?php if ($o['tracking_number']): ?><span>Tracking: <strong><?= e($o['tracking_number']) ?></strong></span><?php endif; ?>
            <span>Total: <strong><?= rs($o['amount']) ?></strong></span>
          </div>
        </section>
      <?php endforeach; ?>

    <?php else: ?>
      <section class="box">
        <div class="table-wrapper">
          <table>
            <tr><th>Order ID</th><th>Date</th><th>Customer</th><th>Contact</th><th>Amount</th><th>Received</th><th>Payment</th><th>Status</th><th>Tracking</th></tr>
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
        <p><a class="btn" href="new-order.php">+ Add New Order</a></p>
      </section>
    <?php endif; ?>
<?php require 'includes/footer.php'; ?>
