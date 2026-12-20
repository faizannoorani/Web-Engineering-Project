<?php
require_once 'includes/auth.php';
require_role('admin');

// ---- Update dispatch status / tracking number ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $orderId  = (int) ($_POST['order_id'] ?? 0);
    $action   = $_POST['action'] ?? '';
    $tracking = trim($_POST['tracking_number'] ?? '');

    if ($action === 'dispatch') {
        if ($tracking === '') {
            flash('Please enter a tracking number before marking the order as dispatched.', 'error');
        } else {
            $stmt = $pdo->prepare(
                "UPDATE orders SET dispatch_status = 'dispatched', tracking_number = ?
                 WHERE id = ? AND status = 'approved' AND dispatch_status = 'ready'"
            );
            $stmt->execute([$tracking, $orderId]);
            flash(order_no($orderId) . ' marked as dispatched.');
        }
    } elseif ($action === 'return') {
        $stmt = $pdo->prepare(
            "UPDATE orders SET dispatch_status = 'returned'
             WHERE id = ? AND dispatch_status = 'dispatched'"
        );
        $stmt->execute([$orderId]);
        flash(order_no($orderId) . ' marked as returned.', 'error');
    }
    header('Location: reports-dispatch.php');
    exit;
}

// ---- Summary numbers ----
$summary = $pdo->query(
    "SELECT COALESCE(SUM(dispatch_status = 'dispatched'), 0) AS dispatched,
            COALESCE(SUM(dispatch_status = 'ready'), 0)      AS ready,
            COALESCE(SUM(dispatch_status = 'returned'), 0)   AS returned,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN amount END), 0) AS sales
     FROM orders"
)->fetch();

$orders = $pdo->query(
    "SELECT o.*, u.full_name AS employee
     FROM orders o JOIN users u ON u.id = o.employee_id
     WHERE o.status = 'approved'
     ORDER BY FIELD(o.dispatch_status, 'ready', 'dispatched', 'returned'), o.created_at DESC"
)->fetchAll();

$pageTitle = 'Reports & Dispatch';
require 'includes/header.php';
?>
    <h1 class="page-heading">Reports &amp; Dispatch</h1>
    <?= show_flash() ?>

    <section class="card-container">
      <article class="card green">
        <h3>Orders Dispatched</h3>
        <p class="number"><?= (int) $summary['dispatched'] ?></p>
      </article>
      <article class="card orange">
        <h3>Ready to Dispatch</h3>
        <p class="number"><?= (int) $summary['ready'] ?></p>
      </article>
      <article class="card">
        <h3>Approved Sales</h3>
        <p class="number"><?= rs($summary['sales']) ?></p>
      </article>
      <article class="card red">
        <h3>Returned</h3>
        <p class="number"><?= (int) $summary['returned'] ?></p>
      </article>
    </section>

    <section class="box">
      <h3>Dispatch Report</h3>
      <?php if (!$orders): ?>
        <p>No approved orders yet.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Order ID</th><th>Customer Name</th><th>Address</th><th>Order Amount</th><th>Payment Status</th><th>Balance (COD)</th><th>Dispatch</th><th>Tracking Number</th></tr>
            <?php foreach ($orders as $o): ?>
              <?php $balance = $o['amount'] - $o['received']; ?>
              <tr>
                <td><?= order_no((int) $o['id']) ?></td>
                <td><?= e($o['customer_name']) ?><br><small><?= e($o['contact']) ?></small></td>
                <td><?= e($o['address']) ?></td>
                <td><?= rs($o['amount']) ?></td>
                <td><?= $balance <= 0 ? 'Paid' : ($o['received'] > 0 ? 'Partially Paid' : 'COD') ?></td>
                <td><?= rs($balance) ?></td>
                <td><span class="status <?= $o['dispatch_status'] === 'dispatched' ? 'approved' : ($o['dispatch_status'] === 'returned' ? 'rejected' : 'pending') ?>"><?= e(ucfirst($o['dispatch_status'])) ?></span></td>
                <td>
                  <?php if ($o['dispatch_status'] === 'ready'): ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                      <input type="text" name="tracking_number" placeholder="TRK-..." class="small-input" required>
                      <button type="submit" name="action" value="dispatch" class="btn btn-green btn-small">Dispatch</button>
                    </form>
                  <?php elseif ($o['dispatch_status'] === 'dispatched'): ?>
                    <?= e($o['tracking_number']) ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?>
                      <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>">
                      <button type="submit" name="action" value="return" class="btn btn-red btn-small" data-confirm="Mark this order as returned?">Returned</button>
                    </form>
                  <?php else: ?>
                    <?= e($o['tracking_number'] ?? '-') ?>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
    </section>
<?php require 'includes/footer.php'; ?>
