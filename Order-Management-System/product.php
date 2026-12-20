<?php
require_once 'includes/auth.php';

$stmt = $pdo->prepare(
    'SELECT p.*, c.name AS category_name, c.slug AS category_slug
     FROM products p JOIN categories c ON c.id = p.category_id
     WHERE p.id = ? AND p.is_active = 1'
);
$stmt->execute([(int) ($_GET['id'] ?? 0)]);
$product = $stmt->fetch();

if (!$product) {
    http_response_code(404);
    $pageTitle = 'Product not found';
    require 'includes/header.php';
    echo '<div class="empty-state"><div class="empty-icon">😕</div><h3>Product not found</h3><a href="products.php" class="btn">Browse Products</a></div>';
    require 'includes/footer.php';
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE category_id = ? AND id <> ? AND is_active = 1 ORDER BY rating DESC LIMIT 5');
$stmt->execute([$product['category_id'], $product['id']]);
$related = $stmt->fetchAll();

$off = discount_percent($product['price'], $product['old_price']);

$pageTitle = $product['name'];
require 'includes/header.php';
?>
    <nav class="breadcrumb">
      <a href="index.php">Home</a> /
      <a href="products.php?category=<?= e($product['category_slug']) ?>"><?= e($product['category_name']) ?></a> /
      <?= e($product['name']) ?>
    </nav>
    <?= show_flash() ?>

    <section class="product-detail">
      <div class="detail-image">
        <img src="<?= e($product['image'] ?: 'images/no-image.svg') ?>" alt="<?= e($product['name']) ?>">
        <?php if ($off): ?><span class="badge-off badge-lg">-<?= $off ?>%</span><?php endif; ?>
      </div>

      <div class="detail-info">
        <a href="products.php?category=<?= e($product['category_slug']) ?>" class="detail-cat"><?= e($product['category_name']) ?></a>
        <h1><?= e($product['name']) ?></h1>
        <div class="rating-row"><?= stars($product['rating']) ?> <span><?= e($product['rating']) ?> / 5</span></div>

        <div class="detail-price">
          <span class="price"><?= rs($product['price']) ?></span>
          <?php if ($off): ?>
            <span class="old-price"><?= rs($product['old_price']) ?></span>
            <span class="save-tag">You save <?= rs($product['old_price'] - $product['price']) ?></span>
          <?php endif; ?>
        </div>

        <p class="detail-desc"><?= nl2br(e($product['description'])) ?></p>

        <p class="stock <?= $product['stock'] > 0 ? 'in-stock' : 'out-stock' ?>">
          <?= $product['stock'] > 0 ? '✔ In stock (' . (int) $product['stock'] . ' available)' : '✖ Out of stock' ?>
        </p>

        <?php if ($product['stock'] > 0): ?>
          <form method="post" action="cart.php" class="detail-cart-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <div class="qty-box">
              <button type="button" class="qty-btn" data-step="-1" aria-label="Decrease">−</button>
              <input type="number" name="qty" value="1" min="1" max="<?= min(10, (int) $product['stock']) ?>" class="qty-input" aria-label="Quantity">
              <button type="button" class="qty-btn" data-step="1" aria-label="Increase">+</button>
            </div>
            <button type="submit" class="btn btn-lg">🛒 Add to Cart</button>
            <button type="submit" name="buy_now" value="1" class="btn btn-lg btn-dark">Buy Now</button>
          </form>
        <?php endif; ?>

        <ul class="detail-perks">
          <li>🚚 Delivery in 3-5 working days</li>
          <li>💵 Cash on Delivery available</li>
          <li>↩️ 7-day easy return</li>
          <li><?= $product['price'] >= FREE_DELIVERY_OVER ? '✅ Free delivery on this item' : '📦 Delivery fee ' . rs(DELIVERY_FEE) . ' (free over ' . rs(FREE_DELIVERY_OVER) . ')' ?></li>
        </ul>
      </div>
    </section>

    <?php if ($related): ?>
      <section class="section">
        <div class="section-head">
          <h2>You may also like</h2>
          <a href="products.php?category=<?= e($product['category_slug']) ?>">More in <?= e($product['category_name']) ?> &rarr;</a>
        </div>
        <div class="product-grid">
          <?php foreach ($related as $p): ?><?= product_card($p) ?><?php endforeach; ?>
        </div>
      </section>
    <?php endif; ?>
<?php require 'includes/footer.php'; ?>
