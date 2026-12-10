<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$book = $id ? db_one('SELECT * FROM products WHERE id = ?', [$id]) : null;
if ($id && !$book) {
    flash('err', 'Book not found.');
    redirect('/admin/products.php');
}

if (is_post()) {
    verify_csrf();
    $act = post_str('action', 30);
    if ($act === 'delete' && $id) {
        db_query('DELETE FROM products WHERE id = ?', [$id]);
        flash('ok', 'Book deleted.');
        redirect('/admin/products.php');
    }
    if ($act === 'remove_image' && $id) {
        $imgId = post_int('image_id');
        db_query('DELETE FROM product_images WHERE product_id = ? AND image_id = ?', [$id, $imgId]);
        flash('ok', 'Image removed.');
        redirect('/admin/product-edit.php?id=' . $id);
    }

    $name = post_str('name', 200);
    $slug = slugify(post_str('slug', 190) ?: $name);
    $price = parse_money($_POST['price'] ?? '0') ?? 0;
    $sale = parse_money($_POST['sale_price'] ?? '');
    $stock = max(0, post_int('stock_qty', 0));
    $weight = max(50, post_int('weight_grams', 350));
    $catIds = array_map('intval', $_POST['categories'] ?? []);

    if ($name === '') {
        flash('err', 'Book title is required.');
    } else {
        // Ensure unique slug
        $dup = db_value('SELECT id FROM products WHERE slug = ? AND id <> ?', [$slug, $id]);
        if ($dup) $slug .= '-' . random_int(10, 99);

        $data = [
            $slug,
            post_str('sku', 60),
            $name,
            post_str('author', 180),
            post_str('illustrator', 180),
            post_str('publisher', 160),
            post_str('format', 80) ?: 'Board Book',
            post_str('isbn', 40),
            post_str('age_range', 60),
            post_str('short_description', 320),
            post_str('description', 10000),
            $price,
            $sale ?: null,
            $stock,
            $weight,
            !empty($_POST['is_featured']) ? 1 : 0,
            !empty($_POST['is_visible']) ? 1 : 0,
        ];

        if ($id) {
            db_query(
                'UPDATE products SET slug=?, sku=?, name=?, author=?, illustrator=?, publisher=?, format=?, isbn=?, age_range=?,
                 short_description=?, description=?, price=?, sale_price=?, stock_qty=?, weight_grams=?, is_featured=?, is_visible=? WHERE id=?',
                array_merge($data, [$id])
            );
        } else {
            db_query(
                'INSERT INTO products (slug, sku, name, author, illustrator, publisher, format, isbn, age_range,
                 short_description, description, price, sale_price, stock_qty, weight_grams, is_featured, is_visible)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                $data
            );
            $id = (int)db()->lastInsertId();
        }

        db_query('DELETE FROM product_categories WHERE product_id = ?', [$id]);
        foreach ($catIds as $cid) {
            if ($cid > 0) db_query('INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)', [$id, $cid]);
        }

        // Upload new images
        if (!empty($_FILES['photos']['name'][0])) {
            $maxSort = (int)(db_value('SELECT COALESCE(MAX(sort_order), -1) FROM product_images WHERE product_id = ?', [$id]) ?? -1);
            foreach ($_FILES['photos']['name'] as $k => $fname) {
                if ($_FILES['photos']['error'][$k] === UPLOAD_ERR_OK) {
                    try {
                        $imgId = image_save_upload([
                            'name' => $fname,
                            'tmp_name' => $_FILES['photos']['tmp_name'][$k],
                            'error' => $_FILES['photos']['error'][$k],
                        ]);
                        $maxSort++;
                        db_query('INSERT INTO product_images (product_id, image_id, sort_order) VALUES (?, ?, ?)', [$id, $imgId, $maxSort]);
                    } catch (Throwable $ex) {
                        flash('err', 'Photo error: ' . $ex->getMessage());
                    }
                }
            }
        }
        flash('ok', 'Book saved.');
        redirect('/admin/product-edit.php?id=' . $id);
    }
}

$book = $book ?: [
    'slug' => '', 'sku' => '', 'name' => '', 'author' => '', 'illustrator' => '', 'publisher' => '',
    'format' => 'Board Book', 'isbn' => '', 'age_range' => '0-2 Years', 'short_description' => '',
    'description' => '', 'price' => 150000, 'sale_price' => '', 'stock_qty' => 5, 'weight_grams' => 350,
    'is_featured' => 0, 'is_visible' => 1,
];
$allCats = db_all('SELECT * FROM categories ORDER BY sort_order, name');
$selectedCats = $id ? array_map('intval', array_column(product_categories_list($id), 'id')) : [];
$images = $id ? product_images_all($id) : [];

ob_start(); ?>
<div class="topbar">
  <div>
    <a class="small" href="/admin/products.php">&larr; Back to Books</a>
    <h1><?= $id ? 'Edit Book' : 'Add Book' ?></h1>
  </div>
  <?php if ($id): ?>
    <div style="display:flex;gap:8px;">
      <a class="btn btn-ghost" href="/book/<?= e($book['slug']) ?>" target="_blank">Preview &nearr;</a>
      <form method="post" onsubmit="return confirm('Delete this book permanently?')">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete">
        <button class="btn btn-danger" type="submit">Delete</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<form method="post" enctype="multipart/form-data" class="split">
  <?= csrf_field() ?>
  <div class="card">
    <div class="field"><label>Book Title *</label><input class="input" type="text" name="name" value="<?= e($book['name']) ?>" required></div>
    <div class="grid-2">
      <div class="field"><label>URL Slug (auto if blank)</label><input class="input" type="text" name="slug" value="<?= e($book['slug']) ?>"></div>
      <div class="field"><label>SKU</label><input class="input" type="text" name="sku" value="<?= e($book['sku']) ?>"></div>
    </div>
    <div class="grid-3">
      <div class="field"><label>Author</label><input class="input" type="text" name="author" value="<?= e($book['author']) ?>"></div>
      <div class="field"><label>Illustrator</label><input class="input" type="text" name="illustrator" value="<?= e($book['illustrator']) ?>"></div>
      <div class="field"><label>Publisher</label><input class="input" type="text" name="publisher" value="<?= e($book['publisher']) ?>"></div>
    </div>
    <div class="grid-3">
      <div class="field"><label>Format</label><input class="input" type="text" name="format" value="<?= e($book['format']) ?>" placeholder="Board Book / Picture Book"></div>
      <div class="field"><label>Age Range</label><input class="input" type="text" name="age_range" value="<?= e($book['age_range']) ?>" placeholder="0-2 Years / 3-6 Years"></div>
      <div class="field"><label>ISBN</label><input class="input" type="text" name="isbn" value="<?= e($book['isbn']) ?>"></div>
    </div>
    <div class="field"><label>Short Description</label><textarea name="short_description" rows="2"><?= e($book['short_description']) ?></textarea></div>
    <div class="field"><label>Full Description</label><textarea name="description" rows="6"><?= e($book['description']) ?></textarea></div>
  </div>

  <div>
    <div class="card">
      <h3 style="margin-top:0;">Pricing, Stock &amp; Weight</h3>
      <div class="grid-2">
        <div class="field"><label>Regular Price (IDR) *</label><input class="input" type="number" name="price" value="<?= (int)$book['price'] ?>" required></div>
        <div class="field"><label>Sale Price (Optional)</label><input class="input" type="number" name="sale_price" value="<?= e((string)$book['sale_price']) ?>"></div>
      </div>
      <div class="grid-2">
        <div class="field"><label>Stock Qty</label><input class="input" type="number" name="stock_qty" value="<?= (int)$book['stock_qty'] ?>"></div>
        <div class="field"><label>Weight (grams)</label><input class="input" type="number" name="weight_grams" value="<?= (int)$book['weight_grams'] ?>"></div>
      </div>
      <label class="small" style="display:flex;gap:8px;margin-bottom:8px;"><input type="checkbox" name="is_visible" value="1" <?= !empty($book['is_visible']) ? 'checked' : '' ?>> Visible in store</label>
      <label class="small" style="display:flex;gap:8px;margin-bottom:14px;"><input type="checkbox" name="is_featured" value="1" <?= !empty($book['is_featured']) ? 'checked' : '' ?>> Featured on homepage</label>
      <button class="btn" type="submit" style="width:100%;">Save Book</button>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Categories</h3>
      <?php foreach ($allCats as $c): ?>
        <label class="small" style="display:flex;gap:8px;margin-bottom:6px;">
          <input type="checkbox" name="categories[]" value="<?= (int)$c['id'] ?>" <?= in_array((int)$c['id'], $selectedCats, true) ? 'checked' : '' ?>>
          <?= e($c['name']) ?>
        </label>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Book Photos</h3>
      <?php if ($images): ?>
        <div class="img-grid" style="margin-bottom:12px;">
          <?php foreach ($images as $im): ?>
            <div class="img-tile">
              <img src="<?= e(img_url($im, 400)) ?>" alt="">
              <button class="btn btn-ghost btn-sm" type="submit" name="action" value="remove_image"
                      onclick="this.form.image_id.value='<?= (int)$im['id'] ?>';">Remove</button>
            </div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="image_id" value="0">
      <?php endif; ?>
      <div class="field">
        <label>Upload New Photos (JPG/PNG/WebP)</label>
        <input type="file" name="photos[]" multiple accept="image/*">
      </div>
    </div>
  </div>
</form>
<?php
admin_render($id ? 'Edit Book' : 'Add Book', 'products', (string)ob_get_clean());
