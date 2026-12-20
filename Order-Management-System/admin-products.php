<?php
// Admin: add, edit, hide/show products and upload product pictures.
require_once 'includes/auth.php';
require_role('admin');

$categories = all_categories($pdo);
$errors = [];

$blank = ['id' => 0, 'category_id' => $categories[0]['id'] ?? 0, 'name' => '', 'description' => '',
          'price' => '', 'old_price' => '', 'stock' => '', 'rating' => '4.5', 'is_featured' => 0, 'image' => ''];
$form = $blank;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([(int) $_GET['edit']]);
    $form = $stmt->fetch() ?: $blank;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? 'save';

    if ($action === 'toggle') {
        $pdo->prepare('UPDATE products SET is_active = 1 - is_active WHERE id = ?')->execute([(int) $_POST['id']]);
        flash('Product visibility updated.');
        header('Location: admin-products.php');
        exit;
    }

    // ---- Save (add or update) ----
    $form = [
        'id'          => (int) ($_POST['id'] ?? 0),
        'category_id' => (int) ($_POST['category_id'] ?? 0),
        'name'        => trim($_POST['name'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'price'       => $_POST['price'] ?? '',
        'old_price'   => $_POST['old_price'] ?? '',
        'stock'       => $_POST['stock'] ?? '',
        'rating'      => $_POST['rating'] ?? '4.5',
        'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
        'image'       => $_POST['current_image'] ?? '',
    ];

    if ($form['name'] === '') {
        $errors[] = 'Product name is required.';
    }
    if (!in_array($form['category_id'], array_column($categories, 'id'))) {
        $errors[] = 'Please choose a category.';
    }
    if (!is_numeric($form['price']) || $form['price'] <= 0) {
        $errors[] = 'Price must be greater than 0.';
    }
    if ($form['old_price'] !== '' && (!is_numeric($form['old_price']) || $form['old_price'] <= $form['price'])) {
        $errors[] = 'Old price must be higher than the price (or leave it empty).';
    }
    if (!ctype_digit((string) $form['stock'])) {
        $errors[] = 'Stock must be a whole number (0 or more).';
    }
    if (!is_numeric($form['rating']) || $form['rating'] < 0 || $form['rating'] > 5) {
        $errors[] = 'Rating must be between 0 and 5.';
    }

    // Optional picture upload
    if (!$errors && isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $file = $_FILES['image'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Image upload failed.';
        } elseif (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) || !@getimagesize($file['tmp_name'])) {
            $errors[] = 'Picture must be a JPG, PNG or WEBP image.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'Picture must be smaller than 3 MB.';
        } else {
            if (!is_dir(__DIR__ . '/uploads/products')) {
                mkdir(__DIR__ . '/uploads/products', 0775, true);
            }
            $path = 'uploads/products/' . bin2hex(random_bytes(8)) . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], __DIR__ . '/' . $path)) {
                $form['image'] = $path;
            } else {
                $errors[] = 'Could not save the picture. Check that the uploads folder is writable.';
            }
        }
    }
    if (!$errors && $form['image'] === '') {
        $errors[] = 'Please upload a product picture.';
    }

    if (!$errors) {
        $values = [
            $form['category_id'], $form['name'], $form['description'], $form['price'],
            $form['old_price'] === '' ? null : $form['old_price'], $form['image'],
            (int) $form['stock'], $form['rating'], $form['is_featured'],
        ];
        if ($form['id']) {
            $values[] = $form['id'];
            $pdo->prepare(
                'UPDATE products SET category_id = ?, name = ?, description = ?, price = ?, old_price = ?,
                        image = ?, stock = ?, rating = ?, is_featured = ? WHERE id = ?'
            )->execute($values);
            flash('"' . $form['name'] . '" updated.');
        } else {
            $pdo->prepare(
                'INSERT INTO products (category_id, name, description, price, old_price, image, stock, rating, is_featured)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute($values);
            flash('"' . $form['name'] . '" added to the store.');
        }
        header('Location: admin-products.php');
        exit;
    }
}

$products = $pdo->query(
    'SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id = p.category_id
     ORDER BY c.sort_order, p.name'
)->fetchAll();

$pageTitle = 'Manage Products';
require 'includes/header.php';
?>
    <h1 class="page-heading">Products <small><?= count($products) ?> total</small></h1>
    <?= show_flash() ?>

    <section class="box" id="product-form">
      <h3><?= $form['id'] ? 'Edit Product' : 'Add New Product' ?></h3>
      <?php if ($errors): ?>
        <div class="alert alert-error"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" action="admin-products.php<?= $form['id'] ? '?edit=' . (int) $form['id'] : '' ?>" class="product-form">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) $form['id'] ?>">
        <input type="hidden" name="current_image" value="<?= e($form['image']) ?>">
        <div class="form-grid form-grid-4">
          <div class="span-2">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" value="<?= e($form['name']) ?>" required>
          </div>
          <div>
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
              <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id'] ?>"<?= (int) $form['category_id'] === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label for="stock">Stock</label>
            <input type="number" id="stock" name="stock" min="0" value="<?= e($form['stock']) ?>" required>
          </div>
          <div>
            <label for="price">Price (Rs.)</label>
            <input type="number" id="price" name="price" min="1" step="1" value="<?= e($form['price'] !== '' ? (float) $form['price'] : '') ?>" required>
          </div>
          <div>
            <label for="old_price">Old Price (optional)</label>
            <input type="number" id="old_price" name="old_price" min="1" step="1" value="<?= e($form['old_price'] !== '' && $form['old_price'] !== null ? (float) $form['old_price'] : '') ?>">
          </div>
          <div>
            <label for="rating">Rating (0-5)</label>
            <input type="number" id="rating" name="rating" min="0" max="5" step="0.1" value="<?= e($form['rating']) ?>">
          </div>
          <div class="checkbox-cell">
            <label><input type="checkbox" name="is_featured" value="1"<?= $form['is_featured'] ? ' checked' : '' ?>> Show in Featured</label>
          </div>
          <div class="span-4">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?= e($form['description']) ?></textarea>
          </div>
          <div class="span-2">
            <label for="image">Picture (JPG, PNG or WEBP, max 3 MB)<?= $form['image'] ? ' - leave empty to keep current' : '' ?></label>
            <input type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
          </div>
          <div class="span-2">
            <?php if ($form['image']): ?><img src="<?= e($form['image']) ?>" alt="" class="form-thumb"><?php endif; ?>
          </div>
        </div>
        <button type="submit" class="btn"><?= $form['id'] ? 'Save Changes' : 'Add Product' ?></button>
        <?php if ($form['id']): ?><a href="admin-products.php" class="btn btn-gray">Cancel</a><?php endif; ?>
      </form>
    </section>

    <section class="box">
      <h3>All Products</h3>
      <div class="table-wrapper">
        <table>
          <tr><th>Picture</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Featured</th><th>Status</th><th>Action</th></tr>
          <?php foreach ($products as $p): ?>
            <tr class="<?= $p['is_active'] ? '' : 'row-muted' ?>">
              <td><img src="<?= e($p['image']) ?>" alt="" class="table-thumb"></td>
              <td><a href="product.php?id=<?= (int) $p['id'] ?>"><?= e($p['name']) ?></a></td>
              <td><?= e($p['category_name']) ?></td>
              <td><?= rs($p['price']) ?><?= $p['old_price'] ? '<br><small class="old-price">' . rs($p['old_price']) . '</small>' : '' ?></td>
              <td><span class="status <?= $p['stock'] < 1 ? 'rejected' : ($p['stock'] <= 10 ? 'pending' : 'approved') ?>"><?= (int) $p['stock'] ?></span></td>
              <td><?= $p['is_featured'] ? '⭐' : '-' ?></td>
              <td><?= $p['is_active'] ? 'Visible' : 'Hidden' ?></td>
              <td class="nowrap">
                <a href="admin-products.php?edit=<?= (int) $p['id'] ?>#product-form" class="btn btn-small btn-gray">Edit</a>
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle">
                  <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                  <button type="submit" class="btn btn-small <?= $p['is_active'] ? 'btn-red' : 'btn-green' ?>"><?= $p['is_active'] ? 'Hide' : 'Show' ?></button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </section>
<?php require 'includes/footer.php'; ?>
