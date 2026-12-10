<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$q = trim((string)($_GET['q'] ?? ''));
$cat = trim((string)($_GET['cat'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 25;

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
$whereSql = implode(' AND ', $where);
$total = (int)db_value("SELECT COUNT(DISTINCT p.id) FROM products p $join WHERE $whereSql", $params);
$totalPages = max(1, (int)ceil($total / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$products = attach_covers(db_all(
    "SELECT DISTINCT p.* FROM products p $join WHERE $whereSql ORDER BY p.sort_order ASC, p.id DESC LIMIT $perPage OFFSET $offset",
    $params
));
$cats = db_all('SELECT * FROM categories ORDER BY sort_order, name');

$baseQuery = array_filter(['q' => $q, 'cat' => $cat], fn($v) => $v !== '');
$pageHref = fn(int $p): string => '/admin/products.php?' . http_build_query($baseQuery + ['page' => $p]);

ob_start(); ?>
<div class="topbar">
  <h1>Books (<?= $total ?>)</h1>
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
        <?php if (!$products): ?>
          <tr><td colspan="7" class="muted">No books found.</td></tr>
        <?php else: foreach ($products as $p): ?>
          <tr>
            <td style="width:56px;">
              <?php if ($u = img_url($p['cover'] ?? null, 400)): ?>
                <img src="<?= e($u) ?>" alt="" loading="lazy" decoding="async" style="width:46px;height:46px;object-fit:contain;border:1px solid var(--border);border-radius:6px;">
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
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <div class="pagination">
      <span class="small muted">Showing <?= $offset + 1 ?>–<?= min($total, $offset + count($products)) ?> of <?= $total ?> books (Page <?= $page ?> of <?= $totalPages ?>)</span>
      <nav class="page-links" aria-label="Books pagination">
        <?php if ($page > 1): ?>
          <a class="page-btn" href="<?= e($pageHref($page - 1)) ?>">&laquo; Prev</a>
        <?php endif; ?>
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
          <a class="page-btn <?= $i === $page ? 'active' : '' ?>" href="<?= e($pageHref($i)) ?>"><?= $i ?></a>
        <?php endfor; ?>
        <?php if ($page < $totalPages): ?>
          <a class="page-btn" href="<?= e($pageHref($page + 1)) ?>">Next &raquo;</a>
        <?php endif; ?>
      </nav>
    </div>
  <?php endif; ?>
</div>
<?php
admin_render('Books', 'products', (string)ob_get_clean());
