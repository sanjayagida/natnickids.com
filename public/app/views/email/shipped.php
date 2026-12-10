<?php
/** @var array $order */
$trackUrl = site_url('/order/' . $order['order_code'] . '?t=' . $order['access_token']);
?>
<div style="font-family:system-ui,-apple-system,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;line-height:1.6;">
  <div style="background:#FFFDF7;border:2px solid #A7F3D0;border-radius:16px;padding:24px;">
    <h2 style="margin:0 0 8px;color:#0F766E;">Your Books Have Shipped!</h2>
    <p>Hi <?= e($order['customer_name']) ?>, your order <strong><?= e($order['order_code']) ?></strong> is on its way!</p>
    <p style="background:#F8FAFC;padding:14px;border-radius:10px;font-size:14px;">
      <strong>Courier:</strong> <?= e(trim($order['shipping_courier'] . ' ' . $order['shipping_service']) ?: 'Courier') ?><br>
      <?php if (!empty($order['shipping_tracking_no'])): ?>
        <strong>Tracking Number (Resi):</strong> <span style="font-size:16px;font-weight:700;color:#0F766E;"><?= e($order['shipping_tracking_no']) ?></span>
      <?php endif; ?>
    </p>
    <p style="margin-top:20px;">
      <a href="<?= e($trackUrl) ?>" style="display:inline-block;background:#0D9488;color:#fff;padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;">View Order Details</a>
    </p>
  </div>
</div>
