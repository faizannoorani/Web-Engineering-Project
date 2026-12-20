<?php
require_once 'includes/auth.php';
require_role('employee');

// Monthly summary of approved orders and commission earned
$stmt = $pdo->prepare(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym,
            COUNT(*) AS orders,
            SUM(amount) AS sales
     FROM orders
     WHERE employee_id = ? AND status = 'approved'
     GROUP BY ym
     ORDER BY ym DESC"
);
$stmt->execute([$_SESSION['user_id']]);
$months = $stmt->fetchAll();

$thisMonth = date('Y-m');
$current = ['orders' => 0, 'sales' => 0];
$totalCommission = 0;
foreach ($months as $m) {
    $totalCommission += $m['sales'] * COMMISSION_RATE;
    if ($m['ym'] === $thisMonth) {
        $current = $m;
    }
}

$pageTitle = 'My Commission';
require 'includes/header.php';
?>
    <h1 class="page-heading">My Commission</h1>

    <section class="card-container">
      <article class="card">
        <h3>Month</h3>
        <p class="number"><?= date('F Y') ?></p>
      </article>
      <article class="card green">
        <h3>Approved Orders</h3>
        <p class="number"><?= (int) $current['orders'] ?></p>
      </article>
      <article class="card">
        <h3>Sales This Month</h3>
        <p class="number"><?= rs($current['sales']) ?></p>
      </article>
      <article class="card orange">
        <h3>Commission This Month</h3>
        <p class="number"><?= rs($current['sales'] * COMMISSION_RATE) ?></p>
      </article>
    </section>

    <section class="box">
      <h3>Monthly Commission Summary</h3>
      <p>Commission is <?= COMMISSION_RATE * 100 ?>% of the amount of your approved orders.
         Total commission earned so far: <strong><?= rs($totalCommission) ?></strong></p>
      <?php if (!$months): ?>
        <p>No approved orders yet.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Month</th><th>Approved Orders</th><th>Total Sales</th><th>Commission Rate</th><th>Commission</th></tr>
            <?php foreach ($months as $m): ?>
              <tr>
                <td><?= e(date('F Y', strtotime($m['ym'] . '-01'))) ?></td>
                <td><?= (int) $m['orders'] ?></td>
                <td><?= rs($m['sales']) ?></td>
                <td><?= COMMISSION_RATE * 100 ?>%</td>
                <td><?= rs($m['sales'] * COMMISSION_RATE) ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
    </section>
<?php require 'includes/footer.php'; ?>
