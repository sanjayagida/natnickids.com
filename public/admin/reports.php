<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$month = preg_match('/^\d{4}-\d{2}$/', (string)($_GET['month'] ?? '')) ? $_GET['month'] : date('Y-m');

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="natnickids-orders-' . $month . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Order Code', 'Date', 'Customer', 'Email', 'Phone', 'City', 'Province', 'Subtotal', 'Shipping', 'Discount', 'Total', 'Status']);
    $rows = db_all("SELECT * FROM orders WHERE DATE_FORMAT(created_at, '%Y-%m') = ? ORDER BY id ASC", [$month]);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['order_code'], $r['created_at'], $r['customer_name'], $r['customer_email'], $r['customer_phone'],
            $r['shipping_city'], $r['shipping_province'], $r['subtotal'], $r['shipping_cost'] ?? '', $r['discount'], $r['total'], $r['status']
        ]);
    }
    fclose($out);
    exit;
}

$orders = db_all("SELECT * FROM orders WHERE DATE_FORMAT(created_at, '%Y-%m') = ? ORDER BY id DESC", [$month]);
$payments = db_all("SELECT p.*, o.order_code, o.customer_name FROM payments p JOIN orders o ON o.id = p.order_id WHERE DATE_FORMAT(p.paid_on, '%Y-%m') = ? ORDER BY p.paid_on DESC", [$month]);

$orderTotal = 0;
foreach ($orders as $o) {
    if ($o['status'] !== 'cancelled') $orderTotal += (int)$o['total'];
}
$paidTotal = 0;
foreach ($payments as $p) {
    $paidTotal += $p['direction'] === 'refund' ? -(int)$p['amount'] : (int)$p['amount'];
}

ob_start(); ?>
<div class="topbar">
  <h1>Reports</h1>
  <form method="get" class="filter-form">
    <input class="input" type="month" name="month" value="<?= e($month) ?>" style="width:auto;">
    <button class="btn" type="submit">View Month</button>
    <a class="btn btn-ghost" href="/admin/reports.php?month=<?= e($month) ?>&export=csv">Export CSV</a>
  </form>
</div>

<div class="stats-grid">
  <div class="stat-card"><div class="stat-label">Orders in <?= e($month) ?></div><div class="stat-val"><?= count($orders) ?></div></div>
  <div class="stat-card"><div class="stat-label">Order Value (excl. Cancelled)</div><div class="stat-val"><?= e(idr($orderTotal)) ?></div></div>
  <div class="stat-card"><div class="stat-label">Net Payments Received</div><div class="stat-val"><?= e(idr($paidTotal)) ?></div></div>
</div>

<div class="card">
  <h2 style="margin:0 0 12px;font-size:1.1rem;">Payments Received in <?= e($month) ?></h2>
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Date</th><th>Order</th><th>Customer</th><th>Method</th><th>Amount</th><th>Reference</th></tr></thead>
      <tbody>
        <?php if (!$payments): ?>
          <tr><td colspan="6" class="muted">No payments recorded for this month.</td></tr>
        <?php else: foreach ($payments as $p): ?>
          <tr>
            <td style="white-space:nowrap;"><?= e(fmt_date($p['paid_on'])) ?></td>
            <td style="white-space:nowrap;"><a href="/admin/order.php?id=<?= (int)$p['order_id'] ?>"><?= e($p['order_code']) ?></a></td>
            <td><?= e($p['customer_name']) ?></td>
            <td><?= e($p['method']) ?></td>
            <td style="white-space:nowrap;"><strong><?= e(idr($p['direction'] === 'refund' ? -$p['amount'] : $p['amount'])) ?></strong></td>
            <td class="small muted"><?= e($p['reference']) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render('Reports', 'reports', (string)ob_get_clean());
