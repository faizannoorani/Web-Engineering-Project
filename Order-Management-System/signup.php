<?php
// Customer registration.
require_once 'includes/auth.php';

$redirect = safe_redirect($_GET['redirect'] ?? $_POST['redirect'] ?? null, 'index.php');

if (is_logged_in()) {
    header('Location: ' . role_home(current_role()));
    exit;
}

$errors = [];
$old = ['full_name' => '', 'username' => '', 'email' => '', 'phone' => '', 'address' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (mb_strlen($old['full_name']) < 3) {
        $errors[] = 'Please enter your full name.';
    }
    if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $old['username'])) {
        $errors[] = 'Username must be 3-30 characters: letters, numbers or underscore.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Please enter a valid email address.';
    }
    if ($old['phone'] !== '' && !preg_match('/^03\d{9}$/', $old['phone'])) {
        $errors[] = 'Phone number must be in the format 03XXXXXXXXX.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password must be at least 6 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
        $stmt->execute([$old['username'], $old['email']]);
        foreach ($stmt as $row) {
            if (strcasecmp($row['username'], $old['username']) === 0) {
                $errors[] = 'That username is already taken.';
            }
            if ($row['email'] && strcasecmp($row['email'], $old['email']) === 0) {
                $errors[] = 'An account with that email already exists. Please log in.';
            }
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare(
            "INSERT INTO users (full_name, username, email, phone, address, password_hash, role)
             VALUES (?, ?, ?, ?, ?, ?, 'customer')"
        );
        $stmt->execute([
            $old['full_name'], $old['username'], strtolower($old['email']),
            $old['phone'] !== '' ? $old['phone'] : null,
            $old['address'] !== '' ? $old['address'] : null,
            password_hash($password, PASSWORD_DEFAULT),
        ]);

        // Log the new customer in straight away
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $pdo->lastInsertId();
        $_SESSION['role']    = 'customer';
        $_SESSION['name']    = $old['full_name'];

        flash('Welcome to ' . SITE_NAME . ', ' . $old['full_name'] . '! Your account has been created.');
        header('Location: ' . $redirect);
        exit;
    }
}

$pageTitle = 'Create Account';
require 'includes/header.php';
?>
    <section class="auth-wrap">
      <div class="auth-card">
        <h1>Create your account</h1>
        <p class="auth-sub">Sign up to place orders and track deliveries.</p>

        <?php if ($errors): ?>
          <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
        <?php endif; ?>

        <form method="post" action="signup.php" id="signup-form" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="redirect" value="<?= e($redirect) ?>">
          <div class="form-grid">
            <div class="span-2">
              <label for="full_name">Full Name</label>
              <input type="text" id="full_name" name="full_name" value="<?= e($old['full_name']) ?>" required>
            </div>
            <div>
              <label for="username">Username</label>
              <input type="text" id="username" name="username" value="<?= e($old['username']) ?>" pattern="[A-Za-z0-9_]{3,30}" required>
            </div>
            <div>
              <label for="email">Email</label>
              <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required>
            </div>
            <div>
              <label for="phone">Phone (optional)</label>
              <input type="tel" id="phone" name="phone" value="<?= e($old['phone']) ?>" placeholder="03XXXXXXXXX" pattern="03[0-9]{9}">
            </div>
            <div>
              <label for="address">City / Address (optional)</label>
              <input type="text" id="address" name="address" value="<?= e($old['address']) ?>">
            </div>
            <div>
              <label for="password">Password</label>
              <input type="password" id="password" name="password" minlength="6" required>
            </div>
            <div>
              <label for="confirm_password">Confirm Password</label>
              <input type="password" id="confirm_password" name="confirm_password" minlength="6" required>
            </div>
          </div>
          <button type="submit" class="btn btn-lg btn-block">Create Account</button>
        </form>
        <p class="auth-switch">Already have an account? <a href="login.php?redirect=<?= urlencode($redirect) ?>">Login</a></p>
      </div>
    </section>
<?php require 'includes/footer.php'; ?>
