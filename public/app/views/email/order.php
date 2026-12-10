<?php
/** @var array $order */
/** @var array $items */
/** @var bool $forAdmin */
$trackUrl = site_url('/order/' . $order['order_code'] . '?t=' . $order['access_token']);
?>
<div style="font-family:system-ui,-apple-system,sans-serif;max-width:600px;margin:0 auto;color:#1e293b;line-height:1.6;">
  <div style="background:#FFFDF7;border:2px solid #FDE68A;border-radius:16px;padding:24px;">
    <h2 style="margin:0 0 8px;color:#0F766E;"><?= $forAdmin ? 'New Book Order Received' : 'Thank You for Your Order!' ?></h2>
    <p style="margin:0 0 16px;">Order Code: <strong><?= e($order['order_code']) ?></strong></p>

    <?php if (!$forAdmin): ?>
      <p>Hi <?= e($order['customer_name']) ?>, we have received your book order! We will confirm book availability, calculate shipping from Tabanan, Bali, and email your final total &amp; bank transfer instructions shortly.</p>
    <?php else: ?>
      <p><strong>Customer:</strong> <?= e($order['customer_name']) ?> (<?= e($order['customer_email']) ?> · <?= e($order['customer_phone']) ?>)</p>
    <?php endif; ?>

    <table style="width:100%;border-collapse:collapse;margin:16px 0;font-size:14px;">
      <thead>
        <tr style="border-bottom:2px solid #E2E8F0;text-align:left;">
          <th style="padding:8px 4px;">Book</th>
          <th style="padding:8px 4px;">Qty</th>
          <th style="padding:8px 4px;text-align:right;">Subtotal</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($items as $it): ?>
          <tr style="border-bottom:1px solid #F1F5F9;">
            <td style="padding:8px 4px;"><?= e($it['product_name']) ?></td>
            <td style="padding:8px 4px;"><?= (int)$it['qty'] ?></td>
            <td style="padding:8px 4px;text-align:right;"><?= e(idr($it['line_total'])) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot>
        <tr>
          <td colspan="2" style="padding:8px 4px;font-weight:600;">Books Subtotal (<?= number_format(((int)$order['total_weight_grams']) / 1000, 2) ?> kg)</td>
          <td style="padding:8px 4px;text-align:right;font-weight:600;"><?= e(idr($order['subtotal'])) ?></td>
        </tr>
        <tr>
          <td colspan="2" style="padding:4px;color:#64748B;">Shipping</td>
          <td style="padding:4px;text-align:right;color:#64748B;"><?= $order['shipping_cost'] === null ? 'To be confirmed by email' : e(idr($order['shipping_cost'])) ?></td>
        </tr>
      </tfoot>
    </table>

    <p style="background:#F8FAFC;padding:12px;border-radius:10px;font-size:14px;">
      <strong>Shipping Address:</strong><br>
      <?= nl2br(e($order['shipping_address'])) ?><br>
      <?= e(trim($order['shipping_district'] . ', ' . $order['shipping_city'] . ', ' . $order['shipping_province'] . ' ' . $order['shipping_postal_code'], ', ')) ?>
      <?php if (!empty($order['customer_notes'])): ?><br><br><strong>Notes:</strong> <?= e($order['customer_notes']) ?><?php endif; ?>
    </p>

    <p style="margin-top:20px;">
      <?php if ($forAdmin): ?>
        <a href="<?= e(site_url('/admin/order.php?id=' . $order['id'])) ?>" style="display:inline-block;background:#0D9488;color:#fff;padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;">Open Order in Admin</a>
      <?php else: ?>
        <a href="<?= e($trackUrl) ?>" style="display:inline-block;background:#F43F5E;color:#fff;padding:10px 18px;border-radius:10px;text-decoration:none;font-weight:600;">Track Your Order</a>
      <?php endif; ?>
    </p>
  </div>
</div>
