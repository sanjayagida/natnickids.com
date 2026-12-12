<section class="page-head">
  <div class="wrap">
    <nav class="crumbs"><a href="/">Home</a> / <span>Order <?= e($order['order_code']) ?></span></nav>
    <div style="display:flex;align-items:center;gap:14px;flex-wrap:wrap;">
      <h1 style="margin:0;">Order <?= e($order['order_code']) ?></h1>
      <span class="status-pill status-<?= e($order['status']) ?>"><?= e(order_status_label($order['status'])) ?></span>
    </div>
    <p class="muted small" style="margin:6px 0 0;">Placed on <?= e(fmt_date($order['created_at'], 'j M Y, H:i')) ?></p>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap two-col">
    <div style="display:flex;flex-direction:column;gap:20px;">
      <div class="panel">
        <h3>Books Ordered</h3>
        <div class="table-wrap">
          <table class="cart-table">
            <thead>
              <tr><th>Book</th><th>Qty</th><th style="text-align:right;">Total</th></tr>
            </thead>
            <tbody>
              <?php foreach ($items as $it): ?>
                <tr>
                  <td><?= e($it['product_name']) ?> <span class="small muted">(<?= e(idr($it['unit_price'])) ?>)</span></td>
                  <td><?= (int)$it['qty'] ?></td>
                  <td style="text-align:right;font-weight:700;white-space:nowrap;"><?= e(idr($it['line_total'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
        <div class="order-totals-box">
          <div style="display:flex;justify-content:space-between;"><span>Subtotal</span><strong><?= e(idr($money['subtotal'])) ?></strong></div>
          <div style="display:flex;justify-content:space-between;">
            <span>Shipping <?= $order['shipping_courier'] ? '(' . e(trim($order['shipping_courier'] . ' ' . $order['shipping_service'])) . ')' : '' ?></span>
            <strong><?= $money['shipping_pending'] ? 'Pending' : e(idr($money['shipping_cost'])) ?></strong>
          </div>
          <?php if ($money['discount'] > 0): ?>
            <div style="display:flex;justify-content:space-between;"><span>Discount</span><strong>−<?= e(idr($money['discount'])) ?></strong></div>
          <?php endif; ?>
          <div style="display:flex;justify-content:space-between;font-size:1.15rem;border-top:2px solid var(--border);padding-top:8px;">
            <span>Total</span><strong style="color:var(--teal-dark);"><?= e(idr($money['total'])) ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;" class="small muted">
            <span>Paid</span><span><?= e(idr($money['paid'])) ?></span>
          </div>
        </div>
      </div>

      <div class="panel">
        <h3>Messages &amp; Updates</h3>
        <?php if (!$messages): ?>
          <p class="muted small">No messages yet. Have a question about shipping or payment? Write to us below.</p>
        <?php else: ?>
          <?php foreach ($messages as $m): ?>
            <div style="padding:12px 14px;border-radius:10px;margin-bottom:10px;background:<?= $m['sender'] === 'admin' ? '#F0FDFA' : '#FFF7E6' ?>;">
              <div class="small" style="font-weight:700;margin-bottom:4px;">
                <?= $m['sender'] === 'admin' ? 'Natnickids Team' : e($order['customer_name']) ?>
                <span class="muted" style="font-weight:400;"> · <?= e(fmt_date($m['created_at'], 'j M Y H:i')) ?></span>
              </div>
              <?= plain_to_html($m['body']) ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
        <form method="post" style="margin-top:14px;">
          <?= csrf_field() ?>
          <div class="field">
            <label>Send a message or transfer confirmation note</label>
            <textarea name="message" rows="3" placeholder="e.g. I transferred Rp ... from BCA, or please check JNE YES rate..." required></textarea>
          </div>
          <button class="btn" type="submit">Send Message</button>
        </form>
      </div>
    </div>

    <aside style="display:flex;flex-direction:column;gap:20px;">
      <div class="panel">
        <h3>Delivery Info</h3>
        <p class="small">
          <strong><?= e($order['customer_name']) ?></strong><br>
          <?= e($order['customer_phone']) ?><br>
          <?= nl2br(e($order['shipping_address'])) ?><br>
          <?= e(trim($order['shipping_district'] . ', ' . $order['shipping_city'] . ', ' . $order['shipping_province'] . ' ' . $order['shipping_postal_code'], ', ')) ?>
        </p>
        <?php if (!empty($order['shipping_tracking_no'])): ?>
          <div style="background:#E0F2FE;padding:12px;border-radius:10px;margin-top:10px;">
            <div class="small muted">Tracking Number (<?= e($order['shipping_courier'] ?: 'Courier') ?>)</div>
            <strong style="font-size:1.05rem;word-break:break-word;"><?= e($order['shipping_tracking_no']) ?></strong>
          </div>
        <?php endif; ?>
      </div>

      <div class="panel">
        <h3>Payment Instructions</h3>
        <div class="small"><?= plain_to_html((string)setting('bank_instructions')) ?></div>
        <a class="btn btn-amber btn-sm btn-block" style="margin-top:12px;" href="<?= e(wa_link('Hello Natnickids, here is my payment / question for order ' . $order['order_code'])) ?>" target="_blank" rel="noopener">Send Proof via WhatsApp</a>
      </div>
    </aside>
  </div>
</section>
