<?php
require_once 'includes/auth.php';

$redirect = $_GET['redirect'] ?? $_POST['redirect'] ?? '';

if (is_logged_in()) {
    header('Location: ' . role_home(current_role()));
    exit;
}

$error = '';
$login = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $login = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($login === '' || $password === '') {
        $error = 'Please enter your username (or email) and password.';
    } else {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? OR email = ? LIMIT 1');
        $stmt->execute([$login, strtolower($login)]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['full_name'];

            // Customers go back to where they were (e.g. checkout); staff go to their dashboard
            $target = $user['role'] === 'customer'
                ? safe_redirect($redirect, 'index.php')
                : role_home($user['role']);
            flash('Welcome back, ' . $user['full_name'] . '!');
            header('Location: ' . $target);
            exit;
        }
        $error = 'Invalid username/email or password.';
    }
}

$pageTitle = 'Login';
require 'includes/header.php';
?>
    <section class="auth-wrap">
      <div class="auth-card auth-card-sm">
        <h1>Welcome back</h1>
        <p class="auth-sub">Login to your <?= SITE_NAME ?> account</p>

        <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
        <?= show_flash() ?>

        <form action="login.php" method="post" id="login-form">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
          <label for="login">Username or Email</label>
          <input type="text" id="login" name="login" value="<?= e($login) ?>" placeholder="Enter username or email" required autofocus>

          <label for="password">Password</label>
          <input type="password" id="password" name="password" placeholder="Enter password" required>

          <button type="submit" class="btn btn-lg btn-block">Login</button>
        </form>
        <p class="auth-switch">New to <?= SITE_NAME ?>? <a href="signup.php<?= $redirect ? '?redirect=' . urlencode($redirect) : '' ?>">Create an account</a></p>
      </div>
    </section>
<?php require 'includes/footer.php'; ?>
