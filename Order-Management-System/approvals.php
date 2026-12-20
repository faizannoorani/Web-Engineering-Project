<?php
require_once 'includes/auth.php';
require_role('admin');

$filter = $_GET['filter'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

// ---- Approve or reject an order ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    if (in_array($action, ['approve', 'reject'], true)) {
        $status   = $action === 'approve' ? 'approved' : 'rejected';
        $dispatch = $action === 'approve' ? 'ready' : 'not_ready';

        $pdo->beginTransaction();
        // Only pending orders can be reviewed
        $stmt = $pdo->prepare(
            "UPDATE orders SET status = ?, dispatch_status = ?, reviewed_at = NOW()
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$status, $dispatch, $orderId]);
        $changed = $stmt->rowCount() === 1;

        // A rejected online order puts its items back in stock
        if ($changed && $status === 'rejected') {
            $pdo->prepare(
                'UPDATE products p JOIN order_items oi ON oi.product_id = p.id
                 SET p.stock = p.stock + oi.quantity WHERE oi.order_id = ?'
            )->execute([$orderId]);
        }
        $pdo->commit();

        if ($changed) {
            flash(order_no($orderId) . ' has been ' . $status . '.', $status === 'approved' ? 'success' : 'error');
        } else {
            flash('That order was already reviewed.', 'error');
        }
    }
    header('Location: approvals.php?filter=' . urlencode($filter));
    exit;
}

$sql = "SELECT o.*, e.full_name AS employee, c.username AS customer_user
        FROM orders o
        LEFT JOIN users e ON e.id = o.employee_id
        LEFT JOIN users c ON c.id = o.customer_id";
if ($filter !== 'all') {
    $sql .= ' WHERE o.status = ?';
}
$sql .= ' ORDER BY o.created_at DESC, o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($filter !== 'all' ? [$filter] : []);
$orders = $stmt->fetchAll();

// Items of online orders
$itemsByOrder = [];
if ($orders) {
    $ids = array_column($orders, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM order_items WHERE order_id IN ($in)");
    $stmt->execute($ids);
    foreach ($stmt as $row) {
        $itemsByOrder[$row['order_id']][] = $row;
    }
}

$counts = $pdo->query(
    "SELECT COUNT(*) AS all_, COALESCE(SUM(status='pending'),0) AS pending,
            COALESCE(SUM(status='approved'),0) AS approved, COALESCE(SUM(status='rejected'),0) AS rejected FROM orders"
)->fetch();

$pageTitle = 'Order Approvals';
require 'includes/header.php';
?>
    <h1 class="page-heading">Order Approvals</h1>
    <?= show_flash() ?>

    <div class="tabs">
      <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
        <a href="approvals.php?filter=<?= $key ?>" class="tab<?= $filter === $key ? ' active' : '' ?>"><?= $label ?> <span><?= (int) $counts[$key === 'all' ? 'all_' : $key] ?></span></a>
      <?php endforeach; ?>
    </div>

    <section class="box">
      <?php if (!$orders): ?>
        <p>No <?= $filter === 'all' ? '' : e($filter) ?> orders to show.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Order</th><th>Source</th><th>Customer</th><th>Address</th><th>Items</th><th>Amount</th><th>Payment</th><th>Receipt</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><strong><?= order_no((int) $o['id']) ?></strong><br><small><?= e(date('d M, h:i A', strtotime($o['created_at']))) ?></small></td>
                <td><?= $o['source'] === 'online' ? '🌐 Online<br><small>@' . e($o['customer_user']) . '</small>' : '👤 ' . e($o['employee']) ?></td>
                <td><?= e($o['customer_name']) ?><br><small><?= e($o['contact']) ?><?= $o['whatsapp'] ? ' · WA ' . e($o['whatsapp']) : '' ?></small></td>
                <td class="cell-wide"><?= e($o['address']) ?></td>
                <td class="cell-wide">
                  <?php if (!empty($itemsByOrder[$o['id']])): ?>
                    <?php foreach ($itemsByOrder[$o['id']] as $it): ?><div><?= (int) $it['quantity'] ?> × <?= e($it['product_name']) ?></div><?php endforeach; ?>
                  <?php else: ?>
                    <?= e($o['description']) ?>
                  <?php endif; ?>
                </td>
                <td><?= rs($o['amount']) ?><br><small>Recv: <?= rs($o['received']) ?></small></td>
                <td><?= e(payment_label($o['payment_method'])) ?></td>
                <td><?= $o['receipt_path'] ? '<a href="receipt.php?id=' . (int) $o['id'] . '" target="_blank">View</a>' : '-' ?></td>
                <td><span class="status <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                <td class="nowrap">
                  <?php if ($o['status'] === 'pending'): ?>
                    <form method="post" action="approvals.php?filter=<?= e($filter) ?>" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                      <button type="submit" name="action" value="approve" class="btn btn-green btn-small">Approve</button>
                      <button type="submit" name="action" value="reject" class="btn btn-red btn-small" data-confirm="Reject this order?">Reject</button>
                    </form>
                  <?php else: ?>
                    <small>Reviewed<?= $o['reviewed_at'] ? ' ' . e(date('d M', strtotime($o['reviewed_at']))) : '' ?></small>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
    </section>
<?php require 'includes/footer.php'; ?>
