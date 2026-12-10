<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$q = trim((string)($_GET['q'] ?? ''));
$cat = trim((string)($_GET['cat'] ?? ''));
$where = ['1=1'];
$params = [];
$join = '';
if ($cat !== '') {
    $join = ' JOIN product_categories pc ON pc.product_id = p.id ';
    $where[] = 'pc.category_id = ?';
    $params[] = (int)$cat;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(p.name LIKE ? OR p.author LIKE ? OR p.isbn LIKE ?)';
    array_push($params, $like, $like, $like);
}
$products = attach_covers(db_all("SELECT DISTINCT p.* FROM products p $join WHERE " . implode(' AND ', $where) . ' ORDER BY p.sort_order ASC, p.id DESC', $params));
$cats = db_all('SELECT * FROM categories ORDER BY sort_order, name');

ob_start(); ?>
<div class="topbar">
  <h1>Books (<?= count($products) ?>)</h1>
  <a class="btn" href="/admin/product-edit.php">+ Add Book</a>
</div>

<div class="card">
  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search title, author, ISBN..." style="max-width:300px;">
    <select name="cat" style="max-width:220px;">
      <option value="">All Categories</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int)$c['id'] ?>" <?= $cat === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($q !== '' || $cat !== ''): ?><a class="btn btn-ghost" href="/admin/products.php">Reset</a><?php endif; ?>
  </form>

  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Cover</th><th>Title</th><th>Age</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($products as $p): ?>
          <tr>
            <td style="width:56px;">
              <?php if ($u = img_url($p['cover'] ?? null, 400)): ?>
                <img src="<?= e($u) ?>" alt="" style="width:46px;height:46px;object-fit:contain;border:1px solid var(--border);border-radius:6px;">
              <?php endif; ?>
            </td>
            <td>
              <strong><?= e($p['name']) ?></strong>
              <?php if ($p['author']): ?><div class="small muted"><?= e($p['author']) ?></div><?php endif; ?>
            </td>
            <td class="small"><?= e($p['age_range']) ?></td>
            <td>
              <?= e(idr(active_price($p))) ?>
              <?php if ($p['sale_price'] && $p['sale_price'] < $p['price']): ?>
                <div class="small muted" style="text-decoration:line-through;"><?= e(idr($p['price'])) ?></div>
              <?php endif; ?>
            </td>
            <td><strong><?= (int)$p['stock_qty'] ?></strong></td>
            <td><?= $p['is_visible'] ? '<span class="badge badge-paid">Visible</span>' : '<span class="badge">Hidden</span>' ?></td>
            <td><a class="btn btn-ghost btn-sm" href="/admin/product-edit.php?id=<?= (int)$p['id'] ?>">Edit</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render('Books', 'products', (string)ob_get_clean());
