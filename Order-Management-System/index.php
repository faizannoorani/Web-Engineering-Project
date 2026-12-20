<?php
require_once 'includes/auth.php';

$categories = all_categories($pdo);

$featured = $pdo->query(
    'SELECT * FROM products WHERE is_active = 1 AND is_featured = 1 ORDER BY id LIMIT 10'
)->fetchAll();

$deals = $pdo->query(
    'SELECT * FROM products WHERE is_active = 1 AND old_price > price
     ORDER BY (old_price - price) / old_price DESC LIMIT 5'
)->fetchAll();

$newArrivals = $pdo->query(
    'SELECT * FROM products WHERE is_active = 1 ORDER BY created_at DESC, id DESC LIMIT 10'
)->fetchAll();

$productCount = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE is_active = 1')->fetchColumn();

$pageTitle = 'Online Shopping in Pakistan';
require 'includes/header.php';
?>
    <?= show_flash() ?>

    <!-- Hero -->
    <section class="hero-grid">
      <div class="hero-main">
        <div class="hero-text">
          <span class="hero-tag">Winter Sale is Live</span>
          <h1>Up to 40% off on Shoes, Clothing &amp; Perfumes</h1>
          <p>Shop <?= $productCount ?>+ quality products with fast delivery and Cash on Delivery all over Pakistan.</p>
          <a href="products.php" class="btn btn-lg">Shop Now</a>
          <?php if (!is_logged_in()): ?>
            <a href="signup.php" class="btn btn-lg btn-outline-light">Create Account</a>
          <?php endif; ?>
        </div>
        <div class="hero-images">
          <img src="images/products/shoe-sneaker-blue.svg" alt="" class="hero-img hero-img-1">
          <img src="images/products/perfume-oud-gold.svg" alt="" class="hero-img hero-img-2">
          <img src="images/products/cloth-jacket-black.svg" alt="" class="hero-img hero-img-3">
        </div>
      </div>
      <div class="hero-side">
        <a href="products.php?category=watches" class="promo promo-purple">
          <div><small>New Collection</small><strong>Smart &amp; Classic Watches</strong><span>Shop now &rarr;</span></div>
          <img src="images/products/watch-smart-blue.svg" alt="">
        </a>
        <a href="products.php?category=bags" class="promo promo-teal">
          <div><small>Travel Ready</small><strong>Backpacks &amp; Bags</strong><span>Shop now &rarr;</span></div>
          <img src="images/products/bag-backpack-navy.svg" alt="">
        </a>
      </div>
    </section>

    <!-- Categories -->
    <section class="section">
      <div class="section-head">
        <h2>Shop by Category</h2>
        <a href="products.php">View all &rarr;</a>
      </div>
      <div class="category-grid">
        <?php foreach ($categories as $c): ?>
          <a href="products.php?category=<?= e($c['slug']) ?>" class="category-card">
            <img src="<?= e($c['image']) ?>" alt="<?= e($c['name']) ?>">
            <strong><?= e($c['name']) ?></strong>
            <small><?= e($c['description']) ?></small>
          </a>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Flash deals -->
    <?php if ($deals): ?>
    <section class="section deals">
      <div class="section-head">
        <h2>⚡ Flash Deals</h2>
        <a href="products.php?sort=discount">See all deals &rarr;</a>
      </div>
      <div class="product-grid">
        <?php foreach ($deals as $p): ?><?= product_card($p) ?><?php endforeach; ?>
      </div>
    </section>
    <?php endif; ?>

    <!-- Featured -->
    <section class="section">
      <div class="section-head">
        <h2>Featured Products</h2>
        <a href="products.php">View all &rarr;</a>
      </div>
      <div class="product-grid">
        <?php foreach ($featured as $p): ?><?= product_card($p) ?><?php endforeach; ?>
      </div>
    </section>

    <!-- Banner -->
    <section class="wide-banner">
      <div>
        <h2>Fragrances that last all day</h2>
        <p>Oud, musk, floral and fresh scents for every mood.</p>
        <a href="products.php?category=perfumes" class="btn">Explore Perfumes</a>
      </div>
      <div class="wide-banner-imgs">
        <img src="images/products/perfume-rose-pink.svg" alt="">
        <img src="images/products/perfume-musk-black.svg" alt="">
        <img src="images/products/perfume-ocean-blue.svg" alt="">
      </div>
    </section>

    <!-- New arrivals -->
    <section class="section">
      <div class="section-head">
        <h2>New Arrivals</h2>
        <a href="products.php?sort=newest">View all &rarr;</a>
      </div>
      <div class="product-grid">
        <?php foreach ($newArrivals as $p): ?><?= product_card($p) ?><?php endforeach; ?>
      </div>
    </section>
<?php require 'includes/footer.php'; ?>
