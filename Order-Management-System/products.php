<?php
// Product listing: all products, one category, or search results.
require_once 'includes/auth.php';

$categories = all_categories($pdo);
$slug  = $_GET['category'] ?? '';
$q     = trim($_GET['q'] ?? '');
$sort  = $_GET['sort'] ?? 'popular';
$min   = isset($_GET['min']) && $_GET['min'] !== '' ? (float) $_GET['min'] : null;
$max   = isset($_GET['max']) && $_GET['max'] !== '' ? (float) $_GET['max'] : null;

$category = null;
foreach ($categories as $c) {
    if ($c['slug'] === $slug) {
        $category = $c;
    }
}

$where = ['p.is_active = 1'];
$params = [];
if ($category) {
    $where[] = 'p.category_id = ?';
    $params[] = $category['id'];
}
if ($q !== '') {
    $where[] = '(p.name LIKE ? OR p.description LIKE ? OR c.name LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
if ($min !== null) {
    $where[] = 'p.price >= ?';
    $params[] = $min;
}
if ($max !== null) {
    $where[] = 'p.price <= ?';
    $params[] = $max;
}

$orderBy = [
    'popular'    => 'p.is_featured DESC, p.rating DESC, p.id',
    'price_low'  => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'newest'     => 'p.created_at DESC, p.id DESC',
    'discount'   => '(COALESCE(p.old_price, p.price) - p.price) / COALESCE(p.old_price, p.price) DESC',
    'rating'     => 'p.rating DESC',
][$sort] ?? 'p.is_featured DESC, p.rating DESC, p.id';

$stmt = $pdo->prepare(
    'SELECT p.* FROM products p JOIN categories c ON c.id = p.category_id
     WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy
);
$stmt->execute($params);
$products = $stmt->fetchAll();

if ($q !== '') {
    $heading = 'Search results for "' . $q . '"';
} elseif ($category) {
    $heading = $category['name'];
} else {
    $heading = 'All Products';
}

/** Build a URL that keeps the current filters but changes one of them. */
function filter_url(array $change): string
{
    $params = array_merge($_GET, $change);
    return 'products.php?' . http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null));
}

$pageTitle = $heading;
require 'includes/header.php';
?>
    <nav class="breadcrumb"><a href="index.php">Home</a> / <?= $category ? '<a href="products.php">Products</a> / ' . e($category['name']) : e($heading) ?></nav>
    <?= show_flash() ?>

    <div class="shop-layout">
      <aside class="filters-panel">
        <h3>Categories</h3>
        <ul class="filter-cats">
          <li><a href="<?= e(filter_url(['category' => ''])) ?>"<?= !$category ? ' class="active"' : '' ?>>All Products</a></li>
          <?php foreach ($categories as $c): ?>
            <li><a href="<?= e(filter_url(['category' => $c['slug']])) ?>"<?= $category && $category['id'] === $c['id'] ? ' class="active"' : '' ?>><?= e($c['name']) ?></a></li>
          <?php endforeach; ?>
        </ul>

        <h3>Price (Rs.)</h3>
        <form method="get" action="products.php" class="price-filter">
          <?php if ($category): ?><input type="hidden" name="category" value="<?= e($category['slug']) ?>"><?php endif; ?>
          <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
          <input type="hidden" name="sort" value="<?= e($sort) ?>">
          <div class="price-inputs">
            <input type="number" name="min" placeholder="Min" min="0" value="<?= e($min) ?>">
            <span>-</span>
            <input type="number" name="max" placeholder="Max" min="0" value="<?= e($max) ?>">
          </div>
          <button type="submit" class="btn btn-small btn-block">Apply</button>
          <?php if ($min !== null || $max !== null): ?>
            <a href="<?= e(filter_url(['min' => '', 'max' => ''])) ?>" class="clear-link">Clear price</a>
          <?php endif; ?>
        </form>
      </aside>

      <section class="shop-results">
        <div class="results-head">
          <div>
            <h1><?= e($heading) ?></h1>
            <small><?= count($products) ?> item<?= count($products) === 1 ? '' : 's' ?> found</small>
          </div>
          <form method="get" action="products.php" class="sort-form">
            <?php foreach (['category' => $category['slug'] ?? '', 'q' => $q, 'min' => $min, 'max' => $max] as $k => $v): ?>
              <?php if ($v !== '' && $v !== null): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif; ?>
            <?php endforeach; ?>
            <label for="sort">Sort by</label>
            <select name="sort" id="sort" onchange="this.form.submit()">
              <?php foreach (['popular' => 'Popularity', 'newest' => 'Newest', 'price_low' => 'Price: Low to High', 'price_high' => 'Price: High to Low', 'discount' => 'Biggest Discount', 'rating' => 'Top Rated'] as $k => $label): ?>
                <option value="<?= $k ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $label ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>

        <?php if (!$products): ?>
          <div class="empty-state">
            <div class="empty-icon">🔎</div>
            <h3>No products found</h3>
            <p>Try a different search or browse all products.</p>
            <a href="products.php" class="btn">View All Products</a>
          </div>
        <?php else: ?>
          <div class="product-grid grid-4">
            <?php foreach ($products as $p): ?><?= product_card($p) ?><?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
<?php require 'includes/footer.php'; ?>
