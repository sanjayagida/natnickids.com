<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $act = post_str('action', 20);
    if ($act === 'save') {
        $id = post_int('id');
        $name = post_str('name', 120);
        $slug = slugify(post_str('slug', 120) ?: $name);
        $age = post_str('age_range', 60);
        $sort = post_int('sort_order', 0);
        $vis = !empty($_POST['is_visible']) ? 1 : 0;
        if ($name !== '') {
            if ($id) {
                db_query('UPDATE categories SET name=?, slug=?, age_range=?, sort_order=?, is_visible=? WHERE id=?', [$name, $slug, $age, $sort, $vis, $id]);
            } else {
                db_query('INSERT INTO categories (name, slug, age_range, sort_order, is_visible) VALUES (?,?,?,?,?)', [$name, $slug, $age, $sort, $vis]);
            }
            flash('ok', 'Category saved.');
        }
    } elseif ($act === 'delete') {
        db_query('DELETE FROM categories WHERE id = ?', [post_int('id')]);
        flash('ok', 'Category deleted.');
    }
    redirect('/admin/categories.php');
}

$cats = db_all('SELECT c.*, COUNT(pc.product_id) AS n FROM categories c LEFT JOIN product_categories pc ON pc.category_id = c.id GROUP BY c.id ORDER BY c.sort_order, c.name');
ob_start(); ?>
<div class="topbar"><h1>Categories</h1></div>
<div class="split">
  <div class="card">
    <?php foreach ($cats as $c): ?>
      <form id="cat-save-<?= (int)$c['id'] ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
        <input type="hidden" name="slug" value="<?= e($c['slug']) ?>">
        <input type="hidden" name="is_visible" value="1">
      </form>
    <?php endforeach; ?>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Name</th><th>Age Range</th><th>Books</th><th>Sort</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($cats as $c): $fid = 'cat-save-' . (int)$c['id']; ?>
            <tr>
              <td><input form="<?= $fid ?>" class="input" type="text" name="name" value="<?= e($c['name']) ?>" style="min-width:140px;"></td>
              <td><input form="<?= $fid ?>" class="input" type="text" name="age_range" value="<?= e($c['age_range']) ?>" style="width:110px;"></td>
              <td><?= (int)$c['n'] ?></td>
              <td><input form="<?= $fid ?>" class="input" type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>" style="width:70px;"></td>
              <td style="white-space:nowrap;">
                <button form="<?= $fid ?>" class="btn btn-sm" type="submit">Save</button>
                <form method="post" style="display:inline;" onsubmit="return confirm('Delete category?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                  <button class="btn btn-ghost btn-sm" type="submit">Del</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h3 style="margin-top:0;">Add Category</h3>
    <form method="post">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="save">
      <input type="hidden" name="is_visible" value="1">
      <div class="field"><label>Name *</label><input class="input" type="text" name="name" required></div>
      <div class="field"><label>Slug (optional)</label><input class="input" type="text" name="slug"></div>
      <div class="field"><label>Age Range</label><input class="input" type="text" name="age_range" placeholder="e.g. 3-6 Years"></div>
      <div class="field"><label>Sort Order</label><input class="input" type="number" name="sort_order" value="60"></div>
      <button class="btn" type="submit">Add Category</button>
    </form>
  </div>
</div>
<?php
admin_render('Categories', 'categories', (string)ob_get_clean());
