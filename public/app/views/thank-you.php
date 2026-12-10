<?php
$trackUrl = '/order/' . $order['order_code'] . '?t=' . $order['access_token'];
?>
<section class="section">
  <div class="wrap" style="max-width:720px;">
    <div class="panel" style="text-align:center;padding:36px 28px;">
      <span class="status-pill" style="margin-bottom:12px;">Order Received</span>
      <h1>Thank you, <?= e($order['customer_name']) ?>!</h1>
      <p class="muted">Your order code is <strong style="color:var(--teal-dark);font-size:1.15rem;"><?= e($order['order_code']) ?></strong>. A confirmation email has been sent to <strong><?= e($order['customer_email']) ?></strong>.</p>
      <p>Our team will review your books, calculate exact courier shipping from Tabanan, Bali, and email your total and bank transfer details shortly.</p>
      <div style="display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-top:24px;">
        <a class="btn btn-coral" href="<?= e($trackUrl) ?>">Track This Order</a>
        <a class="btn btn-ghost" href="<?= e(wa_link('Hello Natnickids! I just placed order ' . $order['order_code'])) ?>" target="_blank" rel="noopener">Confirm via WhatsApp</a>
        <a class="btn btn-ghost" href="/books">Continue Browsing</a>
      </div>
    </div>
  </div>
</section>
