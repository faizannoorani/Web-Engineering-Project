<?php
require_once 'includes/auth.php';
require_role('employee');

$errors = [];
$old = ['customer_name' => '', 'contact' => '', 'whatsapp' => '', 'address' => '',
        'amount' => '', 'description' => '', 'payment_method' => '', 'received' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($old as $key => $_) {
        $old[$key] = trim($_POST[$key] ?? '');
    }

    $amount   = (float) $old['amount'];
    $method   = $old['payment_method'];
    $received = (float) $old['received'];

    // ---- Server-side validation (never trust only JavaScript) ----
    if ($old['customer_name'] === '') {
        $errors[] = 'Customer name is required.';
    }
    if (!preg_match('/^03\d{9}$/', $old['contact'])) {
        $errors[] = 'Contact number must be in the format 03XXXXXXXXX.';
    }
    if ($old['whatsapp'] !== '' && !preg_match('/^03\d{9}$/', $old['whatsapp'])) {
        $errors[] = 'WhatsApp number must be in the format 03XXXXXXXXX.';
    }
    if ($old['address'] === '') {
        $errors[] = 'Customer address is required.';
    }
    if ($amount <= 0) {
        $errors[] = 'Order amount must be greater than 0.';
    }
    if (!in_array($method, ['cod', 'partial', 'full'], true)) {
        $errors[] = 'Please select a payment method.';
    }

    if ($method === 'cod') {
        $received = 0;
    } elseif ($method === 'full') {
        $received = $amount;
    } elseif ($method === 'partial' && ($received <= 0 || $received >= $amount)) {
        $errors[] = 'For partial payment, amount received must be more than 0 and less than the order amount.';
    }

    // ---- Receipt upload (required for partial / full payment) ----
    $receiptPath = null;
    $hasFile = isset($_FILES['receipt']) && $_FILES['receipt']['error'] !== UPLOAD_ERR_NO_FILE;

    if (in_array($method, ['partial', 'full'], true) && !$hasFile) {
        $errors[] = 'Please upload the payment receipt for partial or full payment.';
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

    // ---- Save the order ----
    if (!$errors) {
        $stmt = $pdo->prepare(
            "INSERT INTO orders
               (source, employee_id, customer_name, contact, whatsapp, address, amount, description,
                payment_method, received, receipt_path)
             VALUES ('employee', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['user_id'], $old['customer_name'], $old['contact'],
            $old['whatsapp'] !== '' ? $old['whatsapp'] : null, $old['address'], $amount,
            $old['description'], $method, $received, $receiptPath,
        ]);

        flash('Order ' . order_no((int) $pdo->lastInsertId()) . ' submitted successfully. It is now pending admin approval.');
        header('Location: my-orders.php');
        exit;
    }
}

$pageTitle = 'New Order';
require 'includes/header.php';
?>
    <h1 class="page-heading">New Order</h1>

    <?php if ($errors): ?>
      <div class="alert alert-error">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form action="new-order.php" method="post" enctype="multipart/form-data" id="order-form">
      <?= csrf_field() ?>

      <fieldset>
        <legend>Customer Information</legend>

        <label for="customer-name">Customer Name</label>
        <input type="text" id="customer-name" name="customer_name" placeholder="Enter customer name" value="<?= e($old['customer_name']) ?>" required>

        <label for="contact">Contact Number</label>
        <input type="tel" id="contact" name="contact" placeholder="03XXXXXXXXX" value="<?= e($old['contact']) ?>" pattern="03[0-9]{9}" required>

        <label for="whatsapp">WhatsApp Number (optional)</label>
        <input type="tel" id="whatsapp" name="whatsapp" placeholder="03XXXXXXXXX" value="<?= e($old['whatsapp']) ?>" pattern="03[0-9]{9}">

        <label for="address">Customer Address</label>
        <textarea id="address" name="address" rows="3" placeholder="Enter full address" required><?= e($old['address']) ?></textarea>
      </fieldset>

      <fieldset>
        <legend>Order Information</legend>

        <label for="amount">Order Amount (Rs.)</label>
        <input type="number" id="amount" name="amount" placeholder="0" min="1" step="1" value="<?= e($old['amount']) ?>" required>

        <label for="description">Order Description / Items</label>
        <textarea id="description" name="description" rows="4" placeholder="Enter order items"><?= e($old['description']) ?></textarea>
      </fieldset>

      <fieldset>
        <legend>Payment Information</legend>

        <label>Payment Method</label>
        <div class="radio-group">
          <?php foreach (['cod' => 'Cash on Delivery (COD)', 'partial' => 'Partial Payment', 'full' => 'Full Payment'] as $value => $label): ?>
            <input type="radio" id="<?= $value ?>" name="payment_method" value="<?= $value ?>" <?= $old['payment_method'] === $value ? 'checked' : '' ?> required>
            <label for="<?= $value ?>"><?= $label ?></label>
          <?php endforeach; ?>
        </div>

        <label for="received">Amount Received (Rs.)</label>
        <input type="number" id="received" name="received" placeholder="0" min="0" step="1" value="<?= e($old['received']) ?>">

        <label for="receipt">Payment Receipt (required for Partial / Full Payment - JPG, PNG or PDF, max 2 MB)</label>
        <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf">
      </fieldset>

      <button type="submit" class="btn">Submit Order</button>
      <button type="reset" class="btn btn-gray">Reset</button>
    </form>
<?php require 'includes/footer.php'; ?>
