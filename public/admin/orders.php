<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$status = trim((string)($_GET['status'] ?? ''));
$q = trim((string)($_GET['q'] ?? ''));
$where = ['1=1'];
$params = [];
if ($status !== '' && isset(ORDER_STATUS_LABELS[$status])) {
    $where[] = 'status = ?';
    $params[] = $status;
}
if ($q !== '') {
    $like = '%' . $q . '%';
    $where[] = '(order_code LIKE ? OR customer_name LIKE ? OR customer_email LIKE ? OR customer_phone LIKE ?)';
    array_push($params, $like, $like, $like, $like);
}
$orders = db_all('SELECT * FROM orders WHERE ' . implode(' AND ', $where) . ' ORDER BY id DESC LIMIT 200', $params);

ob_start(); ?>
<div class="topbar">
  <h1>Orders</h1>
  <a class="btn" href="/admin/order-new.php">+ New Manual Order</a>
</div>

<div class="card">
  <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px;">
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search code, customer, email, phone..." style="max-width:300px;">
    <select name="status" style="max-width:200px;">
      <option value="">All Statuses</option>
      <?php foreach (ORDER_STATUS_LABELS as $k => $lbl): ?>
        <option value="<?= e($k) ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Filter</button>
    <?php if ($status !== '' || $q !== ''): ?><a class="btn btn-ghost" href="/admin/orders.php">Reset</a><?php endif; ?>
  </form>

  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Order</th><th>Customer</th><th>Destination</th><th>Subtotal</th><th>Shipping</th><th>Total</th><th>Status</th><th>Created</th></tr></thead>
      <tbody>
        <?php if (!$orders): ?>
          <tr><td colspan="8" class="muted">No orders match your filter.</td></tr>
        <?php else: foreach ($orders as $o): ?>
          <tr>
            <td><a href="/admin/order.php?id=<?= (int)$o['id'] ?>"><strong><?= e($o['order_code']) ?></strong></a></td>
            <td><?= e($o['customer_name']) ?><div class="small muted"><?= e($o['customer_phone']) ?></div></td>
            <td class="small"><?= e(trim($o['shipping_city'] . ', ' . $o['shipping_province'], ', ')) ?></td>
            <td><?= e(idr($o['subtotal'])) ?></td>
            <td><?= $o['shipping_cost'] === null ? '<span class="muted">Pending</span>' : e(idr($o['shipping_cost'])) ?></td>
            <td><strong><?= e(idr($o['total'])) ?></strong></td>
            <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
            <td class="small muted"><?= e(fmt_date($o['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render('Orders', 'orders', (string)ob_get_clean());
