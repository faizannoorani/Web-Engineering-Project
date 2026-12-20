<?php
require_once 'includes/auth.php';
require_role('admin');

$formErrors = [];
$newEmp = ['full_name' => '', 'username' => ''];

// ---- Add a new employee account ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $newEmp['full_name'] = trim($_POST['full_name'] ?? '');
    $newEmp['username']  = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($newEmp['full_name'] === '') {
        $formErrors[] = 'Full name is required.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $newEmp['username'])) {
        $formErrors[] = 'Username must be 3-30 letters, numbers or underscores.';
    }
    if (strlen($password) < 6) {
        $formErrors[] = 'Password must be at least 6 characters.';
    }
    if (!$formErrors) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([$newEmp['username']]);
        if ($stmt->fetchColumn() > 0) {
            $formErrors[] = 'That username is already taken.';
        }
    }
    if (!$formErrors) {
        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, 'employee')");
        $stmt->execute([$newEmp['full_name'], $newEmp['username'], password_hash($password, PASSWORD_DEFAULT)]);
        flash('Employee account "' . $newEmp['username'] . '" created.');
        header('Location: admin-dashboard.php');
        exit;
    }
}

// ---- Statistics ----
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(status = 'pending'), 0)  AS pending,
            COALESCE(SUM(status = 'approved'), 0) AS approved,
            COALESCE(SUM(status = 'rejected'), 0) AS rejected,
            COALESCE(SUM(CASE WHEN status <> 'rejected' THEN received END), 0) AS payments,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN amount - received END), 0) AS balance,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN amount END), 0) AS approved_sales
     FROM orders"
)->fetch();

$employeeCount = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'employee'")->fetchColumn();
$totalCommission = $stats['approved_sales'] * COMMISSION_RATE;

// ---- Employee table ----
$employees = $pdo->query(
    "SELECT u.id, u.full_name, u.username,
            COUNT(o.id) AS orders,
            COALESCE(SUM(o.status = 'approved'), 0) AS approved,
            COALESCE(SUM(CASE WHEN o.status = 'approved' THEN o.amount END), 0) AS sales
     FROM users u
     LEFT JOIN orders o ON o.employee_id = u.id
     WHERE u.role = 'employee'
     GROUP BY u.id, u.full_name, u.username
     ORDER BY u.full_name"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require 'includes/header.php';
?>
    <h2 class="page-title">Admin Dashboard</h2>
    <?= show_flash() ?>

    <section class="card-container">
      <article class="card">
        <h3>Total Orders</h3>
        <p class="number"><?= (int) $stats['total'] ?></p>
      </article>
      <article class="card green">
        <h3>Payments Received</h3>
        <p class="number"><?= rs($stats['payments']) ?></p>
      </article>
      <article class="card orange">
        <h3>Pending Approvals</h3>
        <p class="number"><?= (int) $stats['pending'] ?></p>
      </article>
      <article class="card">
        <h3>Employees</h3>
        <p class="number"><?= $employeeCount ?></p>
      </article>
    </section>

    <section class="card-container">
      <article class="card green">
        <h3>Approved Orders</h3>
        <p class="number"><?= (int) $stats['approved'] ?></p>
      </article>
      <article class="card red">
        <h3>Rejected Orders</h3>
        <p class="number"><?= (int) $stats['rejected'] ?></p>
      </article>
      <article class="card orange">
        <h3>Pending Balance</h3>
        <p class="number"><?= rs($stats['balance']) ?></p>
      </article>
      <article class="card">
        <h3>Total Commission</h3>
        <p class="number"><?= rs($totalCommission) ?></p>
      </article>
    </section>

    <section class="box">
      <h3>Employee Information</h3>
      <?php if (!$employees): ?>
        <p>No employees yet. Add one below.</p>
      <?php else: ?>
        <div class="table-wrapper">
          <table>
            <tr><th>Employee ID</th><th>Name</th><th>Username</th><th>Total Orders</th><th>Approved</th><th>Approved Sales</th><th>Commission</th></tr>
            <?php foreach ($employees as $emp): ?>
              <tr>
                <td>EMP-<?= str_pad((string) $emp['id'], 2, '0', STR_PAD_LEFT) ?></td>
                <td><?= e($emp['full_name']) ?></td>
                <td><?= e($emp['username']) ?></td>
                <td><?= (int) $emp['orders'] ?></td>
                <td><?= (int) $emp['approved'] ?></td>
                <td><?= rs($emp['sales']) ?></td>
                <td><?= rs($emp['sales'] * COMMISSION_RATE) ?></td>
              </tr>
            <?php endforeach; ?>
          </table>
        </div>
      <?php endif; ?>
    </section>

    <section class="box">
      <h3>Add New Employee</h3>
      <?php if ($formErrors): ?>
        <div class="alert alert-error">
          <?php foreach ($formErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form action="admin-dashboard.php" method="post">
        <?= csrf_field() ?>
        <label for="full_name">Full Name</label>
        <input type="text" id="full_name" name="full_name" value="<?= e($newEmp['full_name']) ?>" required>

        <label for="new_username">Username</label>
        <input type="text" id="new_username" name="username" value="<?= e($newEmp['username']) ?>" pattern="[A-Za-z0-9_]{3,30}" required>

        <label for="new_password">Password (min 6 characters)</label>
        <input type="password" id="new_password" name="password" minlength="6" required>

        <button type="submit" class="btn">Create Employee</button>
      </form>
    </section>

    <section class="box">
      <p><a class="btn" href="approvals.php">Review Pending Orders</a>
      <a class="btn btn-gray" href="reports-dispatch.php">View Reports</a></p>
    </section>
<?php require 'includes/footer.php'; ?>
