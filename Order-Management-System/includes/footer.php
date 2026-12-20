  </main>

  <section class="trust-strip">
    <div class="container trust-inner">
      <div><span>🚚</span><strong>Fast Delivery</strong><small>All over Pakistan</small></div>
      <div><span>💵</span><strong>Cash on Delivery</strong><small>Pay when you receive</small></div>
      <div><span>↩️</span><strong>7-Day Returns</strong><small>Easy and simple</small></div>
      <div><span>🔒</span><strong>Secure Shopping</strong><small>Your data is safe</small></div>
    </div>
  </section>

  <footer class="site-footer">
    <div class="container footer-grid">
      <div>
        <a href="index.php" class="logo logo-light"><span class="logo-mark">S</span><?= SITE_NAME ?></a>
        <p>Your one-stop online store for shoes, clothing, perfumes, watches and bags. Quality products at the best prices, delivered to your door.</p>
      </div>
      <div>
        <h4>Shop</h4>
        <ul>
          <?php foreach (all_categories($pdo) as $c): ?>
            <li><a href="products.php?category=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <div>
        <h4>Customer Care</h4>
        <ul>
          <?php if (!is_logged_in()): ?>
            <li><a href="login.php">Login</a></li>
            <li><a href="signup.php">Create Account</a></li>
          <?php endif; ?>
          <li><a href="my-orders.php">Track My Orders</a></li>
          <li><a href="cart.php">My Cart</a></li>
          <li><a href="products.php">All Products</a></li>
        </ul>
      </div>
      <div>
        <h4>Contact Us</h4>
        <ul class="contact-list">
          <li>📍 Blue Area, Islamabad, Pakistan</li>
          <li>📞 0300-1234567</li>
          <li>✉️ support@shopease.pk</li>
          <li>🕘 Mon - Sat, 9am - 9pm</li>
        </ul>
        <div class="pay-badges"><span>COD</span><span>Bank Transfer</span><span>JazzCash</span><span>EasyPaisa</span></div>
      </div>
    </div>
    <div class="footer-bottom">
      <div class="container">&copy; <?= date('Y') ?> <?= SITE_NAME ?> &middot; Order Management System &middot; Web Engineering Project</div>
    </div>
  </footer>

  <script src="js/script.js"></script>
</body>
</html>
