<?php
require_once 'includes/auth.php';
require_role('admin');

// ---- Approve or reject an order ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $orderId = (int) ($_POST['order_id'] ?? 0);
    $action  = $_POST['action'] ?? '';

    if (in_array($action, ['approve', 'reject'], true)) {
        $status   = $action === 'approve' ? 'approved' : 'rejected';
        $dispatch = $action === 'approve' ? 'ready' : 'not_ready';

        // Only pending orders can be reviewed
        $stmt = $pdo->prepare(
            "UPDATE orders SET status = ?, dispatch_status = ?, reviewed_at = NOW()
             WHERE id = ? AND status = 'pending'"
        );
        $stmt->execute([$status, $dispatch, $orderId]);

        if ($stmt->rowCount() === 1) {
            flash(order_no($orderId) . ' has been ' . $status . '.', $status === 'approved' ? 'success' : 'error');
        } else {
            flash('That order was already reviewed.', 'error');
        }
    }
    header('Location: approvals.php?filter=' . urlencode($_GET['filter'] ?? 'pending'));
    exit;
}

$filter = $_GET['filter'] ?? 'pending';
if (!in_array($filter, ['pending', 'approved', 'rejected', 'all'], true)) {
    $filter = 'pending';
}

$sql = 'SELECT o.*, u.full_name AS employee FROM orders o JOIN users u ON u.id = o.employee_id';
if ($filter !== 'all') {
    $sql .= ' WHERE o.status = ?';
}
$sql .= ' ORDER BY o.created_at DESC, o.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($filter !== 'all' ? [$filter] : []);
$orders = $stmt->fetchAll();

$pageTitle = 'Order Approvals';
require 'includes/header.php';
?>
    <h2 class="page-title">Order Approval</h2>
    <?= show_flash() ?>

    <p class="filters">
      Show:
      <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
        <a class="btn btn-small <?= $filter === $key ? '' : 'btn-gray' ?>" href="approvals.php?filter=<?= $key ?>"><?= $label ?></a>
      <?php endforeach; ?>
    </p>

    <section class="box">
      <h3><?= e(ucfirst($filter)) ?> Orders</h3>
      <?php if (!$orders): ?>
        <p>No orders to show.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Order ID</th><th>Employee</th><th>Customer</th><th>Contact</th><th>Address</th><th>Items</th><th>Amount</th><th>Received</th><th>Payment</th><th>Receipt</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($orders as $o): ?>
              <tr>
                <td><?= order_no((int) $o['id']) ?></td>
                <td><?= e($o['employee']) ?></td>
                <td><?= e($o['customer_name']) ?></td>
                <td><?= e($o['contact']) ?><?= $o['whatsapp'] ? '<br><small>WA: ' . e($o['whatsapp']) . '</small>' : '' ?></td>
                <td><?= e($o['address']) ?></td>
                <td><?= e($o['description']) ?></td>
                <td><?= rs($o['amount']) ?></td>
                <td><?= rs($o['received']) ?></td>
                <td><?= e(payment_label($o['payment_method'])) ?></td>
                <td><?= $o['receipt_path'] ? '<a href="receipt.php?id=' . (int) $o['id'] . '" target="_blank">View</a>' : '-' ?></td>
                <td><span class="status <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                <td>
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
