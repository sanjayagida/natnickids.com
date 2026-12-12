<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$newOrders = (int)db_value("SELECT COUNT(*) FROM orders WHERE status = 'new'");
$awaiting = (int)db_value("SELECT COUNT(*) FROM orders WHERE status = 'awaiting_payment'");
$monthRev = (int)db_value("SELECT COALESCE(SUM(CASE WHEN direction='refund' THEN -amount ELSE amount END),0) FROM payments WHERE DATE_FORMAT(paid_on, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')");
$totalBooks = (int)db_value("SELECT COUNT(*) FROM products WHERE is_visible = 1");
$lowStock = db_all("SELECT id, name, stock_qty FROM products WHERE is_visible = 1 AND stock_qty <= 1 ORDER BY stock_qty ASC, name ASC LIMIT 8");
$recentOrders = db_all("SELECT * FROM orders ORDER BY id DESC LIMIT 10");

ob_start(); ?>
<div class="topbar">
  <h1>Dashboard</h1>
  <div class="topbar-actions">
    <a class="btn btn-ghost" href="/admin/product-edit.php">+ Add Book</a>
    <a class="btn" href="/admin/order-new.php">+ New Manual Order</a>
  </div>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">New Orders (Need Quote)</div><div class="stat-val"><?= $newOrders ?></div></div>
  <div class="stat-card"><div class="stat-label">Awaiting Payment</div><div class="stat-val"><?= $awaiting ?></div></div>
  <div class="stat-card"><div class="stat-label">Payments This Month</div><div class="stat-val"><?= e(idr($monthRev)) ?></div></div>
  <div class="stat-card"><div class="stat-label">Active Books</div><div class="stat-val"><?= $totalBooks ?></div></div>
</div>

<div class="split">
  <div class="card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;">
      <h2 style="margin:0;font-size:1.1rem;">Recent Orders</h2>
      <a class="small" href="/admin/orders.php">View all &rarr;</a>
    </div>
    <div class="table-wrap">
      <table class="tbl">
        <thead><tr><th>Code</th><th>Customer</th><th>Total</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
          <?php if (!$recentOrders): ?>
            <tr><td colspan="5" class="muted">No orders yet.</td></tr>
          <?php else: foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="/admin/order.php?id=<?= (int)$o['id'] ?>"><strong><?= e($o['order_code']) ?></strong></a></td>
              <td><?= e($o['customer_name']) ?></td>
              <td><?= e(idr($o['total'])) ?></td>
              <td><span class="badge badge-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span></td>
              <td class="small muted"><?= e(fmt_date($o['created_at'])) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <h2 style="margin:0 0 12px;font-size:1.1rem;">Low / Out of Stock Books</h2>
    <?php if (!$lowStock): ?>
      <p class="muted small">All books have healthy stock.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Book</th><th>Stock</th></tr></thead>
          <tbody>
            <?php foreach ($lowStock as $b): ?>
              <tr>
                <td><a href="/admin/product-edit.php?id=<?= (int)$b['id'] ?>"><?= e($b['name']) ?></a></td>
                <td><strong><?= (int)$b['stock_qty'] ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
</div>
<?php
admin_render('Dashboard', 'dashboard', (string)ob_get_clean());
