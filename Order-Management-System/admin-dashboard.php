<?php
require_once 'includes/auth.php';
require_role('admin');

$formErrors = [];
$newUser = ['full_name' => '', 'username' => '', 'role' => 'employee'];

// ---- Add a new staff account (employee or admin) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $newUser['full_name'] = trim($_POST['full_name'] ?? '');
    $newUser['username']  = trim($_POST['username'] ?? '');
    $newUser['role']      = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'employee';
    $password = $_POST['password'] ?? '';

    if ($newUser['full_name'] === '') {
        $formErrors[] = 'Full name is required.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $newUser['username'])) {
        $formErrors[] = 'Username must be 3-30 letters, numbers or underscores.';
    }
    if (strlen($password) < 6) {
        $formErrors[] = 'Password must be at least 6 characters.';
    }
    if (!$formErrors) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE username = ?');
        $stmt->execute([$newUser['username']]);
        if ($stmt->fetchColumn() > 0) {
            $formErrors[] = 'That username is already taken.';
        }
    }
    if (!$formErrors) {
        $stmt = $pdo->prepare('INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)');
        $stmt->execute([$newUser['full_name'], $newUser['username'], password_hash($password, PASSWORD_DEFAULT), $newUser['role']]);
        flash(ucfirst($newUser['role']) . ' account "' . $newUser['username'] . '" created.');
        header('Location: admin-dashboard.php');
        exit;
    }
}

// ---- Statistics ----
$stats = $pdo->query(
    "SELECT COUNT(*) AS total,
            COALESCE(SUM(source = 'online'), 0)   AS online,
            COALESCE(SUM(status = 'pending'), 0)  AS pending,
            COALESCE(SUM(status = 'approved'), 0) AS approved,
            COALESCE(SUM(status = 'rejected'), 0) AS rejected,
            COALESCE(SUM(CASE WHEN status <> 'rejected' THEN received END), 0) AS payments,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN amount - received END), 0) AS balance,
            COALESCE(SUM(CASE WHEN status = 'approved' THEN amount END), 0) AS revenue,
            COALESCE(SUM(CASE WHEN status = 'approved' AND employee_id IS NOT NULL THEN amount END), 0) AS employee_sales
     FROM orders"
)->fetch();

$counts = $pdo->query(
    "SELECT COALESCE(SUM(role = 'customer'), 0) AS customers,
            COALESCE(SUM(role = 'employee'), 0) AS employees,
            COALESCE(SUM(role = 'admin'), 0)    AS admins
     FROM users"
)->fetch();
$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();
$totalCommission = $stats['employee_sales'] * COMMISSION_RATE;

$recent = $pdo->query(
    "SELECT o.*, COALESCE(c.full_name, e.full_name) AS by_name
     FROM orders o
     LEFT JOIN users c ON c.id = o.customer_id
     LEFT JOIN users e ON e.id = o.employee_id
     ORDER BY o.created_at DESC, o.id DESC LIMIT 6"
)->fetchAll();

$lowStock = $pdo->query('SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= 10 ORDER BY stock LIMIT 6')->fetchAll();

$staff = $pdo->query(
    "SELECT u.id, u.full_name, u.username, u.role,
            COUNT(o.id) AS orders,
            COALESCE(SUM(o.status = 'approved'), 0) AS approved,
            COALESCE(SUM(CASE WHEN o.status = 'approved' THEN o.amount END), 0) AS sales
     FROM users u
     LEFT JOIN orders o ON o.employee_id = u.id
     WHERE u.role IN ('admin', 'employee')
     GROUP BY u.id, u.full_name, u.username, u.role
     ORDER BY u.role, u.full_name"
)->fetchAll();

$pageTitle = 'Admin Dashboard';
require 'includes/header.php';
?>
    <h1 class="page-heading">Welcome, <?= e($_SESSION['name']) ?> <small>Admin Dashboard</small></h1>
    <?= show_flash() ?>

    <section class="stat-grid">
      <div class="stat-card"><span class="stat-icon">🧾</span><div><small>Total Orders</small><strong><?= (int) $stats['total'] ?></strong><em><?= (int) $stats['online'] ?> online</em></div></div>
      <div class="stat-card orange"><span class="stat-icon">⏳</span><div><small>Pending Approvals</small><strong><?= (int) $stats['pending'] ?></strong><a href="approvals.php">Review &rarr;</a></div></div>
      <div class="stat-card green"><span class="stat-icon">💰</span><div><small>Revenue (approved)</small><strong><?= rs($stats['revenue']) ?></strong><em>Received <?= rs($stats['payments']) ?></em></div></div>
      <div class="stat-card red"><span class="stat-icon">📉</span><div><small>Pending Balance (COD)</small><strong><?= rs($stats['balance']) ?></strong><em><?= (int) $stats['rejected'] ?> rejected orders</em></div></div>
      <div class="stat-card"><span class="stat-icon">👥</span><div><small>Customers</small><strong><?= (int) $counts['customers'] ?></strong><em><?= (int) $counts['employees'] ?> employees, <?= (int) $counts['admins'] ?> admins</em></div></div>
      <div class="stat-card"><span class="stat-icon">📦</span><div><small>Active Products</small><strong><?= $productCount ?></strong><a href="admin-products.php">Manage &rarr;</a></div></div>
      <div class="stat-card green"><span class="stat-icon">✅</span><div><small>Approved Orders</small><strong><?= (int) $stats['approved'] ?></strong><a href="reports-dispatch.php">Dispatch &rarr;</a></div></div>
      <div class="stat-card orange"><span class="stat-icon">🏅</span><div><small>Employee Commission</small><strong><?= rs($totalCommission) ?></strong><em><?= COMMISSION_RATE * 100 ?>% of employee sales</em></div></div>
    </section>

    <div class="two-col">
      <section class="box">
        <h3>Recent Orders</h3>
        <?php if (!$recent): ?>
          <p>No orders yet.</p>
        <?php else: ?>
          <div class="table-wrapper">
            <table>
              <tr><th>Order</th><th>Customer</th><th>Source</th><th>Amount</th><th>Status</th></tr>
              <?php foreach ($recent as $o): ?>
                <tr>
                  <td><?= order_no((int) $o['id']) ?></td>
                  <td><?= e($o['customer_name']) ?></td>
                  <td><?= $o['source'] === 'online' ? '🌐 Online' : '👤 ' . e($o['by_name']) ?></td>
                  <td><?= rs($o['amount']) ?></td>
                  <td><span class="status <?= e($o['status']) ?>"><?= e(ucfirst($o['status'])) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </table>
          </div>
        <?php endif; ?>
        <p><a class="btn btn-small" href="approvals.php?filter=all">View all orders</a></p>
      </section>

      <section class="box">
        <h3>Low Stock</h3>
        <?php if (!$lowStock): ?>
          <p>All products have enough stock. 👍</p>
        <?php else: ?>
          <ul class="simple-list">
            <?php foreach ($lowStock as $p): ?>
              <li><a href="admin-products.php?edit=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a> <span class="status <?= $p['stock'] < 1 ? 'rejected' : 'pending' ?>"><?= (int) $p['stock'] ?> left</span></li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <section class="box">
      <h3>Staff</h3>
      <div class="table-wrapper">
        <table>
          <tr><th>ID</th><th>Name</th><th>Username</th><th>Role</th><th>Orders Entered</th><th>Approved Sales</th><th>Commission</th></tr>
          <?php foreach ($staff as $s): ?>
            <tr>
              <td><?= ($s['role'] === 'admin' ? 'ADM-' : 'EMP-') . str_pad((string) $s['id'], 2, '0', STR_PAD_LEFT) ?></td>
              <td><?= e($s['full_name']) ?></td>
              <td><?= e($s['username']) ?></td>
              <td><span class="status <?= $s['role'] === 'admin' ? 'approved' : 'pending' ?>"><?= e(ucfirst($s['role'])) ?></span></td>
              <td><?= $s['role'] === 'employee' ? (int) $s['orders'] : '-' ?></td>
              <td><?= $s['role'] === 'employee' ? rs($s['sales']) : '-' ?></td>
              <td><?= $s['role'] === 'employee' ? rs($s['sales'] * COMMISSION_RATE) : '-' ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </section>

    <section class="box">
      <h3>Add Staff Account</h3>
      <?php if ($formErrors): ?>
        <div class="alert alert-error"><?php foreach ($formErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <form action="admin-dashboard.php" method="post" class="form-grid form-grid-4">
        <?= csrf_field() ?>
        <div>
          <label for="full_name">Full Name</label>
          <input type="text" id="full_name" name="full_name" value="<?= e($newUser['full_name']) ?>" required>
        </div>
        <div>
          <label for="new_username">Username</label>
          <input type="text" id="new_username" name="username" value="<?= e($newUser['username']) ?>" pattern="[A-Za-z0-9_]{3,30}" required>
        </div>
        <div>
          <label for="new_password">Password (min 6)</label>
          <input type="password" id="new_password" name="password" minlength="6" required>
        </div>
        <div>
          <label for="new_role">Role</label>
          <select id="new_role" name="role">
            <option value="employee"<?= $newUser['role'] === 'employee' ? ' selected' : '' ?>>Employee</option>
            <option value="admin"<?= $newUser['role'] === 'admin' ? ' selected' : '' ?>>Admin</option>
          </select>
        </div>
        <div class="span-4"><button type="submit" class="btn">Create Account</button></div>
      </form>
    </section>
<?php require 'includes/footer.php'; ?>
