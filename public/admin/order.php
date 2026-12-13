<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();
$admin = admin_user();

$id = (int)($_GET['id'] ?? 0);
$order = order_by_id($id);
if (!$order) {
    flash('err', 'Order not found.');
    redirect('/admin/orders.php');
}

if (is_post()) {
    verify_csrf();
    $act = post_str('action', 40);

    if ($act === 'save_shipping') {
        $courier = post_str('shipping_courier', 80);
        $service = post_str('shipping_service', 80);
        $cost = parse_money($_POST['shipping_cost'] ?? '');
        $discount = parse_money($_POST['discount'] ?? '0') ?? 0;
        $resi = post_str('shipping_tracking_no', 100);
        $notes = post_str('admin_notes', 2000);
        db_query(
            'UPDATE orders SET shipping_courier = ?, shipping_service = ?, shipping_cost = ?, discount = ?, shipping_tracking_no = ?, admin_notes = ? WHERE id = ?',
            [$courier, $service, $cost, $discount, $resi, $notes ?: null, $id]
        );
        order_recalc_total($id);
        flash('ok', 'Shipping, discount & notes saved.');
    } elseif ($act === 'send_invoice') {
        $msg = post_str('invoice_note', 2000);
        if ($order['shipping_cost'] === null) {
            flash('err', 'Please enter and save the shipping cost first (enter 0 for free shipping).');
        } else {
            if ($order['status'] === 'new') {
                order_set_status($order, 'awaiting_payment', (int)$admin['id'], 'Shipping & payment details emailed');
            }
            $ok = send_invoice_email($id, $msg);
            flash($ok ? 'ok' : 'err', $ok ? 'Payment & shipping email sent to customer.' : 'Could not send email.');
        }
    } elseif ($act === 'add_payment') {
        $amt = parse_money($_POST['amount'] ?? '') ?? 0;
        $method = post_str('method', 40) ?: 'bank_transfer';
        $dir = post_str('direction', 16) === 'refund' ? 'refund' : 'payment';
        $paidOn = post_str('paid_on', 20) ?: date('Y-m-d');
        $ref = post_str('reference', 190);
        if ($amt <= 0) {
            flash('err', 'Please enter a valid payment amount.');
        } else {
            db_query(
                'INSERT INTO payments (order_id, direction, provider, method, amount, paid_on, reference, admin_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $dir, 'manual', $method, $amt, $paidOn, $ref ?: null, $admin['id']]
            );
            $fresh = order_by_id($id);
            $money = order_money($fresh);
            if ($dir === 'payment' && $money['balance'] <= 0 && in_array($fresh['status'], ['new', 'awaiting_payment'], true)) {
                order_set_status($fresh, 'paid', (int)$admin['id'], 'Full payment recorded');
            }
            flash('ok', 'Payment recorded.');
        }
    } elseif ($act === 'mark_shipped') {
        $resi = post_str('shipping_tracking_no', 100);
        $courier = post_str('shipping_courier', 80);
        db_query('UPDATE orders SET shipping_courier = COALESCE(NULLIF(?, ""), shipping_courier), shipping_tracking_no = ? WHERE id = ?',
            [$courier, $resi, $id]);
        $fresh = order_by_id($id);
        order_set_status($fresh, 'shipped', (int)$admin['id'], $resi ? "Tracking: $resi" : 'Marked as shipped');
        if (!empty($_POST['notify_customer'])) {
            send_shipped_email($id);
        }
        flash('ok', 'Order marked as shipped.');
    } elseif ($act === 'set_status') {
        $to = post_str('to_status', 24);
        $note = post_str('status_note', 255);
        order_set_status($order, $to, (int)$admin['id'], $note);
        flash('ok', 'Order status updated to ' . order_status_label($to) . '.');
    } elseif ($act === 'send_message') {
        $body = post_str('message', 2000);
        if ($body !== '') {
            db_query('INSERT INTO order_messages (order_id, sender, body) VALUES (?, ?, ?)', [$id, 'admin', $body]);
            send_message_email($id, $body, true);
            flash('ok', 'Message sent and emailed to customer.');
        }
    }
    redirect('/admin/order.php?id=' . $id);
}

$order = order_by_id($id);
$items = order_items($id);
$money = order_money($order);
$payments = db_all('SELECT * FROM payments WHERE order_id = ? ORDER BY paid_on ASC, id ASC', [$id]);
$messages = db_all('SELECT * FROM order_messages WHERE order_id = ? ORDER BY id ASC', [$id]);
$logs = db_all('SELECT l.*, u.name AS admin_name FROM order_status_log l LEFT JOIN admin_users u ON u.id = l.admin_id WHERE l.order_id = ? ORDER BY l.id DESC', [$id]);
try {
    $emailLogs = db_all('SELECT * FROM email_log WHERE order_id = ? ORDER BY id DESC LIMIT 30', [$id]);
} catch (Throwable) {
    $emailLogs = [];
}
$trackUrl = site_url('/order/' . $order['order_code'] . '?t=' . $order['access_token']);

ob_start(); ?>
<div class="topbar">
  <div>
    <a class="small" href="/admin/orders.php">&larr; Back to Orders</a>
    <h1 style="margin-top:4px;"><?= e($order['order_code']) ?> <span class="badge badge-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span></h1>
  </div>
  <div class="topbar-actions">
    <a class="btn btn-ghost" href="<?= e($trackUrl) ?>" target="_blank">Customer Link &nearr;</a>
    <a class="btn btn-ghost" href="<?= e('https://wa.me/' . preg_replace('/\D/', '', $order['customer_phone']) . '?text=' . rawurlencode("Hello {$order['customer_name']}, regarding your Natnickids order {$order['order_code']}: $trackUrl")) ?>" target="_blank">WhatsApp Customer</a>
  </div>
</div>

<div class="split">
  <div>
    <div class="card">
      <h2 style="margin:0 0 12px;font-size:1.1rem;">Items (Est. Weight: <?= number_format(((int)$order['total_weight_grams']) / 1000, 2) ?> kg)</h2>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th>Book</th><th>Qty</th><th>Unit Price</th><th style="text-align:right;">Total</th></tr></thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td><?= e($it['product_name']) ?></td>
                <td><?= (int)$it['qty'] ?></td>
                <td style="white-space:nowrap;"><?= e(idr($it['unit_price'])) ?></td>
                <td style="text-align:right;white-space:nowrap;"><strong><?= e(idr($it['line_total'])) ?></strong></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="order-totals-box">
        <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Subtotal</span><strong><?= e(idr($money['subtotal'])) ?></strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Shipping</span><strong><?= $money['shipping_pending'] ? 'Not set' : e(idr($money['shipping_cost'])) ?></strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;"><span>Discount</span><strong>−<?= e(idr($money['discount'])) ?></strong></div>
        <div style="display:flex;justify-content:space-between;padding:8px 0;border-top:2px solid var(--border);font-size:1.1rem;"><span>Total</span><strong><?= e(idr($money['total'])) ?></strong></div>
        <div style="display:flex;justify-content:space-between;padding:4px 0;" class="muted small"><span>Paid / Balance</span><span><?= e(idr($money['paid'])) ?> / <?= e(idr($money['balance'])) ?></span></div>
      </div>
    </div>

    <div class="card">
      <h2 style="margin:0 0 12px;font-size:1.1rem;">1. Shipping Cost, Courier &amp; Invoice Email</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_shipping">
        <div class="grid-3">
          <div class="field"><label>Courier</label><input class="input" type="text" name="shipping_courier" value="<?= e($order['shipping_courier']) ?>" placeholder="JNE / J&T / SiCepat / GoSend"></div>
          <div class="field"><label>Service</label><input class="input" type="text" name="shipping_service" value="<?= e($order['shipping_service']) ?>" placeholder="REG / YES / Instant"></div>
          <div class="field"><label>Shipping Fee (IDR)</label><input class="input" type="number" name="shipping_cost" value="<?= $order['shipping_cost'] !== null ? (int)$order['shipping_cost'] : '' ?>" placeholder="e.g. 32000"></div>
        </div>
        <div class="grid-2">
          <div class="field"><label>Discount (IDR)</label><input class="input" type="number" name="discount" value="<?= (int)$order['discount'] ?>"></div>
          <div class="field"><label>Tracking Number (Resi)</label><input class="input" type="text" name="shipping_tracking_no" value="<?= e($order['shipping_tracking_no']) ?>"></div>
        </div>
        <div class="field"><label>Internal Admin Notes</label><textarea name="admin_notes" rows="2"><?= e((string)$order['admin_notes']) ?></textarea></div>
        <button class="btn" type="submit">Save Shipping &amp; Totals</button>
      </form>

      <hr style="border:none;border-top:1px solid var(--border);margin:18px 0;">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send_invoice">
        <div class="field">
          <label>Optional Note in Payment Email</label>
          <textarea name="invoice_note" rows="2" placeholder="e.g. Shipping via JNE REG from Tabanan is IDR 32,000. All books are ready to pack!"></textarea>
        </div>
        <button class="btn btn-amber" type="submit">Email Shipping &amp; Bank Details to Customer</button>
      </form>
    </div>

    <div class="card">
      <h2 style="margin:0 0 12px;font-size:1.1rem;">2. Payments</h2>
      <?php if ($payments): ?>
        <div class="table-wrap" style="margin-bottom:14px;">
          <table class="tbl">
            <thead><tr><th>Date</th><th>Type</th><th>Method</th><th>Amount</th><th>Reference</th></tr></thead>
            <tbody>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td style="white-space:nowrap;"><?= e(fmt_date($p['paid_on'])) ?></td>
                  <td><?= e(ucfirst($p['direction'])) ?></td>
                  <td><?= e($p['method']) ?></td>
                  <td style="white-space:nowrap;"><strong><?= e(idr($p['amount'])) ?></strong></td>
                  <td class="small muted"><?= e($p['reference']) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
      <form method="post" class="grid-3" style="align-items:end;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_payment">
        <div class="field"><label>Amount (IDR)</label><input class="input" type="number" name="amount" value="<?= $money['balance'] > 0 ? $money['balance'] : '' ?>" required></div>
        <div class="field"><label>Method</label>
          <select name="method"><option value="bank_transfer">Bank Transfer</option><option value="qris">QRIS</option><option value="cash">Cash</option></select>
        </div>
        <div class="field"><label>Date</label><input class="input" type="date" name="paid_on" value="<?= date('Y-m-d') ?>"></div>
        <div class="field"><label>Type</label><select name="direction"><option value="payment">Payment</option><option value="refund">Refund</option></select></div>
        <div class="field"><label>Reference / Bank Note</label><input class="input" type="text" name="reference" placeholder="e.g. BCA transfer"></div>
        <div class="field"><button class="btn" type="submit" style="width:100%;">Record Payment</button></div>
      </form>
    </div>

    <div class="card">
      <h2 style="margin:0 0 12px;font-size:1.1rem;">3. Messages with Customer</h2>
      <?php foreach ($messages as $m): ?>
        <div style="padding:10px 12px;border-radius:8px;margin-bottom:8px;background:<?= $m['sender'] === 'admin' ? '#F0FDFA' : '#FEF3C7' ?>;">
          <div class="small"><strong><?= $m['sender'] === 'admin' ? 'You' : e($order['customer_name']) ?></strong> · <span class="muted"><?= e(fmt_date($m['created_at'], 'j M Y H:i')) ?></span></div>
          <?= plain_to_html($m['body']) ?>
        </div>
      <?php endforeach; ?>
      <form method="post" style="margin-top:10px;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="send_message">
        <div class="field"><textarea name="message" rows="2" placeholder="Write a message (emails customer & saves here)..." required></textarea></div>
        <button class="btn btn-sm" type="submit">Send Message</button>
      </form>
    </div>
  </div>

  <div>
    <div class="card">
      <h2 style="margin:0 0 10px;font-size:1.1rem;">Customer &amp; Shipping</h2>
      <p class="small">
        <strong><?= e($order['customer_name']) ?></strong><br>
        <?= e($order['customer_email']) ?><br>
        <?= e($order['customer_phone']) ?>
      </p>
      <p class="small">
        <?= nl2br(e($order['shipping_address'])) ?><br>
        <?= e(trim($order['shipping_district'] . ', ' . $order['shipping_city'] . ', ' . $order['shipping_province'] . ' ' . $order['shipping_postal_code'], ', ')) ?>
      </p>
      <?php if (!empty($order['customer_notes'])): ?>
        <div style="background:#FFFBEB;padding:10px;border-radius:8px;" class="small"><strong>Customer Note:</strong> <?= e($order['customer_notes']) ?></div>
      <?php endif; ?>
    </div>

    <div class="card">
      <h2 style="margin:0 0 10px;font-size:1.1rem;">Dispatch &amp; Tracking</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="mark_shipped">
        <div class="field"><label>Courier</label><input class="input" type="text" name="shipping_courier" value="<?= e($order['shipping_courier']) ?>" placeholder="JNE / J&T / SiCepat"></div>
        <div class="field"><label>Tracking Number (Resi)</label><input class="input" type="text" name="shipping_tracking_no" value="<?= e($order['shipping_tracking_no']) ?>"></div>
        <label class="small" style="display:flex;align-items:center;gap:8px;margin-bottom:12px;">
          <input type="checkbox" name="notify_customer" value="1" checked> Email tracking number to customer
        </label>
        <button class="btn" type="submit" style="width:100%;">Mark as Shipped</button>
      </form>
    </div>

    <div class="card">
      <h2 style="margin:0 0 10px;font-size:1.1rem;">Change Status</h2>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="set_status">
        <div class="field">
          <select name="to_status">
            <?php foreach (ORDER_STATUS_LABELS as $k => $lbl): ?>
              <option value="<?= e($k) ?>" <?= $order['status'] === $k ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field"><input class="input" type="text" name="status_note" placeholder="Optional reason/note"></div>
        <button class="btn btn-ghost" type="submit" style="width:100%;">Update Status</button>
      </form>
      <div style="margin-top:14px;">
        <div class="small muted" style="font-weight:700;margin-bottom:6px;">Status History</div>
        <?php foreach ($logs as $lg): ?>
          <div class="small" style="padding:4px 0;border-bottom:1px solid var(--border);">
            <strong><?= e(order_status_label($lg['to_status'])) ?></strong> · <span class="muted"><?= e(fmt_date($lg['created_at'], 'j M H:i')) ?></span>
            <?php if (!empty($lg['note'])): ?><div class="muted"><?= e($lg['note']) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <div style="margin-top:14px;">
        <div class="small muted" style="font-weight:700;margin-bottom:6px;">Email Log</div>
        <?php if (!$emailLogs): ?>
          <div class="small muted">No emails recorded for this order.</div>
        <?php endif; ?>
        <?php foreach ($emailLogs as $el): ?>
          <div class="small" style="padding:4px 0;border-bottom:1px solid var(--border);">
            <strong style="color:<?= $el['status'] === 'sent' ? '#0F766E' : '#DC2626' ?>;"><?= e(strtoupper($el['status'])) ?></strong>
            · <span class="muted"><?= e(fmt_date($el['created_at'], 'j M H:i')) ?></span>
            <div><?= e($el['to_email']) ?> — <?= e($el['subject']) ?></div>
            <?php if (!empty($el['error'])): ?><div style="color:#DC2626;word-break:break-word;"><?= e($el['error']) ?></div><?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</div>
<?php
admin_render('Order ' . $order['order_code'], 'orders', (string)ob_get_clean());
