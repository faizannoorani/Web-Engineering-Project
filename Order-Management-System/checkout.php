<?php
// Checkout: a logged-in customer turns the cart into an order.
require_once 'includes/auth.php';

if (is_logged_in() && current_role() !== 'customer') {
    flash('Only customer accounts can place online orders. Please log in with a customer account.', 'error');
    header('Location: cart.php');
    exit;
}
require_role('customer');

$items = cart_items($pdo);
if (!$items) {
    flash('Your cart is empty.', 'error');
    header('Location: cart.php');
    exit;
}

$subtotal = array_sum(array_column($items, 'line_total'));
$delivery = delivery_fee($subtotal);
$total = $subtotal + $delivery;

$stmt = $pdo->prepare('SELECT full_name, phone, address FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$me = $stmt->fetch();

$errors = [];
$old = [
    'customer_name'  => $me['full_name'] ?? '',
    'contact'        => $me['phone'] ?? '',
    'whatsapp'       => '',
    'address'        => $me['address'] ?? '',
    'notes'          => '',
    'payment_method' => 'cod',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    if ($old['customer_name'] === '') {
        $errors[] = 'Please enter your full name.';
    }
    if (!preg_match('/^03\d{9}$/', $old['contact'])) {
        $errors[] = 'Phone number must be in the format 03XXXXXXXXX.';
    }
    if ($old['whatsapp'] !== '' && !preg_match('/^03\d{9}$/', $old['whatsapp'])) {
        $errors[] = 'WhatsApp number must be in the format 03XXXXXXXXX.';
    }
    if (mb_strlen($old['address']) < 10) {
        $errors[] = 'Please enter your complete delivery address.';
    }
    if (!in_array($old['payment_method'], ['cod', 'full'], true)) {
        $errors[] = 'Please choose a payment method.';
    }

    // Stock check
    foreach ($items as $item) {
        if ($item['qty'] > $item['stock']) {
            $errors[] = 'Only ' . $item['stock'] . ' of "' . $item['name'] . '" are in stock. Please update your cart.';
        }
    }

    // Advance payment needs a receipt
    $receiptPath = null;
    $hasFile = isset($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE;
    if ($old['payment_method'] === 'full' && !$hasFile) {
        $errors[] = 'Please upload your bank transfer / JazzCash / EasyPaisa receipt.';
    }
    if ($hasFile && !$errors) {
        $file = $_FILES['receipt'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Receipt upload failed. Please try again.';
        } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'pdf'], true)) {
            $errors[] = 'Receipt must be a JPG, PNG or PDF file.';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Receipt must be smaller than 2 MB.';
        } else {
            $receiptPath = 'uploads/receipt_' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $receiptPath)) {
                $errors[] = 'Could not save the receipt. Check that the uploads folder is writable.';
                $receiptPath = null;
            }
        }
    }

    if (!$errors) {
        $summary = implode(', ', array_map(fn($i) => $i['qty'] . ' x ' . $i['name'], $items));
        if ($old['notes'] !== '') {
            $summary .= ' | Note: ' . $old['notes'];
        }
        $received = $old['payment_method'] === 'full' ? $total : 0;

        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare(
                "INSERT INTO orders (source, customer_id, customer_name, contact, whatsapp, address, amount,
                                     description, payment_method, received, receipt_path)
                 VALUES ('online', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([
                $_SESSION['user_id'], $old['customer_name'], $old['contact'],
                $old['whatsapp'] !== '' ? $old['whatsapp'] : null, $old['address'], $total,
                $summary, $old['payment_method'], $received, $receiptPath,
            ]);
            $orderId = (int) $pdo->lastInsertId();

            $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, price, quantity) VALUES (?, ?, ?, ?, ?)');
            $stockStmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?');
            foreach ($items as $item) {
                $itemStmt->execute([$orderId, $item['id'], $item['name'], $item['price'], $item['qty']]);
                $stockStmt->execute([$item['qty'], $item['id'], $item['qty']]);
                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException('Stock changed for ' . $item['name']);
                }
            }

            // Remember phone and address for next time
            $pdo->prepare('UPDATE users SET phone = ?, address = ? WHERE id = ?')
                ->execute([$old['contact'], $old['address'], $_SESSION['user_id']]);

            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            flash('Sorry, some items just went out of stock. Please check your cart and try again.', 'error');
            header('Location: cart.php');
            exit;
        }

        $_SESSION['cart'] = [];
        flash('Thank you! Your order ' . order_no($orderId) . ' has been placed and is waiting for confirmation.');
        header('Location: my-orders.php');
        exit;
    }
}

$pageTitle = 'Checkout';
require 'includes/header.php';
?>
    <nav class="breadcrumb"><a href="index.php">Home</a> / <a href="cart.php">Cart</a> / Checkout</nav>
    <h1 class="page-heading">Checkout</h1>

    <?php if ($errors): ?>
      <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="checkout-layout" id="checkout-form">
      <?= csrf_field() ?>
      <section class="panel">
        <h3>1. Delivery Information</h3>
        <div class="form-grid">
          <div>
            <label for="customer_name">Full Name</label>
            <input type="text" id="customer_name" name="customer_name" value="<?= e($old['customer_name']) ?>" required>
          </div>
          <div>
            <label for="contact">Phone Number</label>
            <input type="tel" id="contact" name="contact" value="<?= e($old['contact']) ?>" placeholder="03XXXXXXXXX" pattern="03[0-9]{9}" required>
          </div>
          <div>
            <label for="whatsapp">WhatsApp (optional)</label>
            <input type="tel" id="whatsapp" name="whatsapp" value="<?= e($old['whatsapp']) ?>" placeholder="03XXXXXXXXX" pattern="03[0-9]{9}">
          </div>
          <div class="span-2">
            <label for="address">Complete Address</label>
            <textarea id="address" name="address" rows="3" placeholder="House #, Street, Area, City" required><?= e($old['address']) ?></textarea>
          </div>
          <div class="span-2">
            <label for="notes">Order Notes (optional)</label>
            <input type="text" id="notes" name="notes" value="<?= e($old['notes']) ?>" placeholder="e.g. call before delivery" maxlength="200">
          </div>
        </div>

        <h3>2. Payment Method</h3>
        <div class="pay-options">
          <label class="pay-option">
            <input type="radio" name="payment_method" value="cod"<?= $old['payment_method'] === 'cod' ? ' checked' : '' ?>>
            <span><strong>💵 Cash on Delivery</strong><small>Pay when you receive your order</small></span>
          </label>
          <label class="pay-option">
            <input type="radio" name="payment_method" value="full"<?= $old['payment_method'] === 'full' ? ' checked' : '' ?>>
            <span><strong>🏦 Advance Payment</strong><small>Bank transfer, JazzCash or EasyPaisa</small></span>
          </label>
        </div>
        <div class="advance-box" id="advance-box">
          <p>Send <strong><?= rs($total) ?></strong> to <strong>ShopEase Pvt Ltd</strong>, A/C 0123-4567890-01 (Meezan Bank) or JazzCash / EasyPaisa 0300-1234567, then upload the receipt.</p>
          <label for="receipt">Payment Receipt (JPG, PNG or PDF, max 2 MB)</label>
          <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf">
        </div>
      </section>

      <aside class="summary-box">
        <h3>Your Order</h3>
        <?php foreach ($items as $item): ?>
          <div class="summary-item">
            <img src="<?= e($item['image']) ?>" alt="">
            <span><?= e($item['name']) ?><small>Qty: <?= (int) $item['qty'] ?></small></span>
            <strong><?= rs($item['line_total']) ?></strong>
          </div>
        <?php endforeach; ?>
        <div class="summary-row"><span>Subtotal</span><span><?= rs($subtotal) ?></span></div>
        <div class="summary-row"><span>Delivery</span><span><?= $delivery ? rs($delivery) : 'FREE' ?></span></div>
        <div class="summary-row total"><span>Total</span><span><?= rs($total) ?></span></div>
        <button type="submit" class="btn btn-lg btn-block">Place Order</button>
        <a href="cart.php" class="continue-link">&larr; Back to cart</a>
      </aside>
    </form>
<?php require 'includes/footer.php'; ?>
