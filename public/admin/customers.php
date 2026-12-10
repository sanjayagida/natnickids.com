<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$customers = db_all(
    'SELECT c.*,
       (SELECT COUNT(*) FROM customer_addresses a WHERE a.customer_id = c.id) AS addr_count,
       (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id OR o.customer_email = c.email) AS order_count
     FROM customers c ORDER BY c.id DESC'
);

ob_start(); ?>
<div class="topbar"><h1>Registered Customers (<?= count($customers) ?>)</h1></div>
<div class="card">
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Sign-In</th><th>Addresses</th><th>Orders</th><th>Joined</th></tr></thead>
      <tbody>
        <?php if (!$customers): ?>
          <tr><td colspan="7" class="muted">No registered customers yet (guest checkout orders appear in Orders).</td></tr>
        <?php else: foreach ($customers as $c): ?>
          <tr>
            <td><strong><?= e($c['name']) ?></strong></td>
            <td><?= e($c['email']) ?></td>
            <td><?= e($c['phone'] ?: '—') ?></td>
            <td class="small"><?= $c['google_sub'] ? 'Google' : 'Email' ?></td>
            <td><?= (int)$c['addr_count'] ?></td>
            <td><?= (int)$c['order_count'] ?></td>
            <td class="small muted"><?= e(fmt_date($c['created_at'])) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render('Customers', 'customers', (string)ob_get_clean());
