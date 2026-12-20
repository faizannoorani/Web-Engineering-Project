<?php
require_once 'includes/auth.php';

// Already logged in? Go straight to the right dashboard.
if (isset($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['role'] === 'admin' ? 'admin-dashboard.php' : 'employee-dashboard.php'));
    exit;
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Please enter both username and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['full_name'];
            header('Location: ' . ($user['role'] === 'admin' ? 'admin-dashboard.php' : 'employee-dashboard.php'));
            exit;
        }
        $error = 'Invalid username or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | Order Management System</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="login-body">

  <main>
    <section id="login-box">
      <h1>Order Management System</h1>
      <p>Please login to continue</p>

      <?php if ($error): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
      <?php endif; ?>
      <?= show_flash() ?>

      <form action="login.php" method="post" id="login-form">
        <?= csrf_field() ?>
        <label for="username">Username</label>
        <input type="text" id="username" name="username" placeholder="Enter username" value="<?= e($username) ?>" required autofocus>

        <label for="password">Password</label>
        <input type="password" id="password" name="password" placeholder="Enter password" required>

        <button type="submit" class="btn">Login</button>
      </form>

      <p><a href="index.php">&larr; Back to Home</a></p>
    </section>
  </main>

  <footer>
    <p>&copy; <?= date('Y') ?> Order Management System</p>
  </footer>

  <script src="js/script.js"></script>
</body>
</html>
