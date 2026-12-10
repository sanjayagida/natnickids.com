<?php
/** @var array $order */
/** @var string $body */
/** @var bool $toCustomer */
$link = $toCustomer
    ? site_url('/order/' . $order['order_code'] . '?t=' . $order['access_token'])
    : site_url('/admin/order.php?id=' . $order['id']);
?>
<div style="font-family:system-ui,-apple-system,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;line-height:1.6;">
  <div style="background:#FFFDF7;border:1px solid #E2E8F0;border-radius:14px;padding:22px;">
    <p style="margin:0 0 10px;font-size:13px;color:#64748B;">Order <strong><?= e($order['order_code']) ?></strong></p>
    <div style="background:#F8FAFC;padding:14px;border-radius:10px;">
      <?= plain_to_html($body) ?>
    </div>
    <p style="margin-top:18px;">
      <a href="<?= e($link) ?>" style="display:inline-block;background:#0D9488;color:#fff;padding:10px 16px;border-radius:10px;text-decoration:none;font-weight:600;">Reply Online</a>
    </p>
  </div>
</div>
