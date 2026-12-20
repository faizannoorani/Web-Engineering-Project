<?php
// Shopping cart. Guests can use it too; checkout needs a customer account.
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';
    $productId = (int) ($_POST['product_id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        $stmt = $pdo->prepare('SELECT name, stock FROM products WHERE id = ? AND is_active = 1');
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            flash('That product is not available.', 'error');
        } else {
            $qty = max(1, (int) ($_POST['qty'] ?? 1));
            $newQty = $action === 'add' ? (cart()[$productId] ?? 0) + $qty : $qty;

            if ($newQty > $product['stock']) {
                $newQty = (int) $product['stock'];
                flash('Only ' . $product['stock'] . ' of "' . $product['name'] . '" are in stock.', 'error');
            } elseif ($action === 'add') {
                flash('"' . $product['name'] . '" added to your cart.');
            }
            cart_set($productId, $newQty);
        }
    } elseif ($action === 'remove') {
        cart_set($productId, 0);
        flash('Item removed from your cart.');
    } elseif ($action === 'clear') {
        $_SESSION['cart'] = [];
    }

    if (!empty($_POST['buy_now'])) {
        header('Location: checkout.php');
    } elseif ($action === 'add') {
        // Go back to the page the customer was on
        $back = basename(parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_PATH) ?: '');
        $query = parse_url($_SERVER['HTTP_REFERER'] ?? '', PHP_URL_QUERY);
        header('Location: ' . safe_redirect($back . ($query ? '?' . $query : ''), 'cart.php'));
    } else {
        header('Location: cart.php');
    }
    exit;
}

$items = cart_items($pdo);
$subtotal = array_sum(array_column($items, 'line_total'));
$delivery = delivery_fee($subtotal);

$pageTitle = 'My Cart';
require 'includes/header.php';
?>
    <nav class="breadcrumb"><a href="index.php">Home</a> / Cart</nav>
    <?= show_flash() ?>

    <h1 class="page-heading">Shopping Cart <small>(<?= cart_count() ?> item<?= cart_count() === 1 ? '' : 's' ?>)</small></h1>

    <?php if (!$items): ?>
      <div class="empty-state">
        <div class="empty-icon">🛒</div>
        <h3>Your cart is empty</h3>
        <p>Looks like you have not added anything yet.</p>
        <a href="products.php" class="btn">Start Shopping</a>
      </div>
    <?php else: ?>
      <div class="cart-layout">
        <section class="cart-items">
          <?php foreach ($items as $item): ?>
            <div class="cart-item">
              <a href="product.php?id=<?= (int) $item['id'] ?>"><img src="<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>"></a>
              <div class="cart-item-info">
                <a href="product.php?id=<?= (int) $item['id'] ?>" class="product-name"><?= e($item['name']) ?></a>
                <span class="price"><?= rs($item['price']) ?></span>
                <?php if ($item['stock'] < $item['qty']): ?><small class="text-danger">Only <?= (int) $item['stock'] ?> left in stock</small><?php endif; ?>
              </div>
              <form method="post" class="cart-qty-form">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                <div class="qty-box">
                  <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease">−</button>
                  <input type="number" name="qty" value="<?= (int) $item['qty'] ?>" min="1" max="<?= (int) $item['stock'] ?>" class="qty-input" data-autosubmit="1" aria-label="Quantity">
                  <button type="button" class="qty-btn" data-step="1" aria-label="Increase">+</button>
                </div>
              </form>
              <strong class="line-total"><?= rs($item['line_total']) ?></strong>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
                <button type="submit" class="icon-btn" aria-label="Remove">🗑</button>
              </form>
            </div>
          <?php endforeach; ?>
          <a href="products.php" class="continue-link">&larr; Continue shopping</a>
        </section>

        <aside class="summary-box">
          <h3>Order Summary</h3>
          <div class="summary-row"><span>Subtotal</span><span><?= rs($subtotal) ?></span></div>
          <div class="summary-row"><span>Delivery</span><span><?= $delivery ? rs($delivery) : 'FREE' ?></span></div>
          <?php if ($delivery): ?><small class="hint">Add <?= rs(FREE_DELIVERY_OVER - $subtotal) ?> more for free delivery</small><?php endif; ?>
          <div class="summary-row total"><span>Total</span><span><?= rs($subtotal + $delivery) ?></span></div>
          <a href="checkout.php" class="btn btn-lg btn-block">Proceed to Checkout</a>
          <?php if (!is_logged_in()): ?><small class="hint">You will be asked to login or create an account.</small><?php endif; ?>
        </aside>
      </div>
    <?php endif; ?>
<?php require 'includes/footer.php'; ?>
