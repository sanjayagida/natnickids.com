<?php
/** @var array $order */
/** @var array $items */
/** @var string $message */
$trackUrl = site_url('/order/' . $order['order_code'] . '?t=' . $order['access_token']);
?>
<div style="font-family:system-ui,-apple-system,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;line-height:1.6;">
  <div style="background:#FFFDF7;border:2px solid #FDE68A;border-radius:16px;padding:24px;">
    <h2 style="margin:0 0 8px;color:#0F766E;">Shipping &amp; Payment Details</h2>
    <p style="margin:0 0 16px;">Hi <?= e($order['customer_name']) ?>, your order <strong><?= e($order['order_code']) ?></strong> is ready for payment!</p>

    <?php if (trim($message) !== ''): ?>
      <div style="background:#FEF3C7;padding:12px 14px;border-radius:10px;margin:12px 0;">
        <?= plain_to_html($message) ?>
      </div>
    <?php endif; ?>

    <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">
      <?php foreach ($items as $it): ?>
        <tr style="border-bottom:1px solid #F1F5F9;">
          <td style="padding:8px 4px;"><?= e($it['product_name']) ?> &times; <?= (int)$it['qty'] ?></td>
          <td style="padding:8px 4px;text-align:right;"><?= e(idr($it['line_total'])) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr>
        <td style="padding:8px 4px;">Books Subtotal</td>
        <td style="padding:8px 4px;text-align:right;"><?= e(idr($order['subtotal'])) ?></td>
      </tr>
      <tr>
        <td style="padding:6px 4px;">Shipping <?= $order['shipping_courier'] ? '(' . e(trim($order['shipping_courier'] . ' ' . $order['shipping_service'])) . ')' : '' ?></td>
        <td style="padding:6px 4px;text-align:right;"><?= e(idr($order['shipping_cost'])) ?></td>
      </tr>
      <?php if ((int)$order['discount'] > 0): ?>
        <tr>
          <td style="padding:6px 4px;">Discount</td>
          <td style="padding:6px 4px;text-align:right;">−<?= e(idr($order['discount'])) ?></td>
        </tr>
      <?php endif; ?>
      <tr style="border-top:2px solid #CBD5E1;font-size:16px;font-weight:700;">
        <td style="padding:10px 4px;">Total to Pay</td>
        <td style="padding:10px 4px;text-align:right;color:#E11D48;"><?= e(idr($order['total'])) ?></td>
      </tr>
    </table>

    <div style="background:#F0FDFA;border:1px solid #99F6E4;padding:14px;border-radius:10px;font-size:14px;">
      <strong>Payment Instructions:</strong><br>
      <?= plain_to_html((string)setting('bank_instructions')) ?>
    </div>

    <p style="margin-top:20px;">
      <a href="<?= e($trackUrl) ?>" style="display:inline-block;background:#0D9488;color:#fff;padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;">View Order &amp; Reply</a>
    </p>
  </div>
</div>
