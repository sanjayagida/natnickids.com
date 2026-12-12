<section class="page-head">
  <div class="wrap">
    <nav class="crumbs"><a href="/">Home</a> / <a href="/cart">Bag</a> / <span>Checkout</span></nav>
    <h1>Checkout</h1>
    <p class="muted" style="margin:0;">Submit your order — we will confirm shipping &amp; payment details via email.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap">
    <?php if ($errors): ?>
      <div class="flash flash-err" style="margin-bottom:20px;">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <div class="two-col">
      <div class="panel">
        <?php if (!$customer): ?>
          <div style="background:var(--surface-soft);border:1.5px solid var(--border);border-radius:12px;padding:14px 16px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;">
            <span class="small">Have an account? Sign in to use saved delivery addresses.</span>
            <div style="display:flex;gap:8px;flex-wrap:wrap;">
              <?php if (google_auth_enabled()): ?>
                <a class="btn btn-ghost btn-sm" href="/auth/google?next=/checkout">Continue with Google</a>
              <?php endif; ?>
              <a class="btn btn-sm" href="/login?next=/checkout">Sign In</a>
            </div>
          </div>
        <?php elseif ($addresses): ?>
          <div style="margin-bottom:20px;">
            <h3 style="margin-bottom:10px;">Saved Shipping Addresses</h3>
            <?php foreach ($addresses as $k => $a): ?>
              <div class="addr-card <?= $k === 0 ? 'selected' : '' ?>"
                   data-saved-address="<?= e(json_encode($a, JSON_UNESCAPED_UNICODE)) ?>">
                <strong><?= e($a['label']) ?></strong> — <?= e($a['recipient_name']) ?> (<?= e($a['phone']) ?>)<br>
                <span class="small muted"><?= e($a['address_line']) ?>, <?= e(trim($a['district'] . ' ' . $a['city'] . ', ' . $a['province'] . ' ' . $a['postal_code'])) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="/checkout">
          <?= csrf_field() ?>
          <h3 style="margin-bottom:14px;">Contact &amp; Delivery Details</h3>
          <div class="form-grid">
            <div class="field">
              <label>Recipient Full Name *</label>
              <input class="input" type="text" name="name" value="<?= e($form['name']) ?>" required>
            </div>
            <div class="field">
              <label>Email Address *</label>
              <input class="input" type="email" name="email" value="<?= e($form['email']) ?>" required>
            </div>
          </div>
          <div class="field">
            <label>WhatsApp / Phone Number *</label>
            <input class="input" type="text" name="phone" value="<?= e($form['phone']) ?>" placeholder="e.g. +62 812..." required>
          </div>
          <div class="field">
            <label>Full Street Address *</label>
            <textarea name="address" rows="3" placeholder="Street name, house/building number, landmarks..." required><?= e($form['address']) ?></textarea>
          </div>
          <div class="form-grid">
            <div class="field">
              <label>District / Subdistrict (Kecamatan)</label>
              <input class="input" type="text" name="district" value="<?= e($form['district']) ?>">
            </div>
            <div class="field">
              <label>City / Regency *</label>
              <input class="input" type="text" name="city" value="<?= e($form['city']) ?>" required>
            </div>
          </div>
          <div class="form-grid">
            <div class="field">
              <label>Province *</label>
              <input class="input" type="text" name="province" value="<?= e($form['province']) ?>" required>
            </div>
            <div class="field">
              <label>Postal Code</label>
              <input class="input" type="text" name="postal_code" value="<?= e($form['postal_code']) ?>">
            </div>
          </div>
          <div class="field">
            <label>Order Notes (Optional)</label>
            <textarea name="notes" rows="2" placeholder="Gift note, preferred courier, or delivery instructions..."><?= e($form['notes']) ?></textarea>
          </div>

          <?php if ($customer): ?>
            <div class="field" style="background:#F8FAFC;padding:12px;border-radius:10px;">
              <label style="display:flex;align-items:center;gap:8px;margin:0;cursor:pointer;">
                <input type="checkbox" name="save_address" value="1" <?= empty($addresses) ? 'checked' : '' ?>>
                <span>Save this address to my account</span>
              </label>
              <input class="input" type="text" name="address_label" value="<?= e($form['address_label']) ?>" placeholder="Label (e.g. Home, Office)" style="margin-top:8px;">
            </div>
          <?php endif; ?>

          <button class="btn btn-coral btn-block" type="submit" style="padding:14px;">Place Book Order</button>
        </form>
      </div>

      <aside class="panel">
        <h3>Order Summary</h3>
        <?php foreach ($cart['items'] as $it): ?>
          <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--border);font-size:0.92rem;">
            <span style="min-width:0;overflow-wrap:break-word;"><?= e($it['product']['name']) ?> &times; <?= (int)$it['qty'] ?></span>
            <strong style="white-space:nowrap;flex-shrink:0;"><?= e(idr($it['line_total'])) ?></strong>
          </div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;margin-top:14px;">
          <span>Books Subtotal</span>
          <strong><?= e(idr($cart['subtotal'])) ?></strong>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:8px;" class="small muted">
          <span>Est. Weight</span>
          <span><?= number_format($cart['total_weight'] / 1000, 2) ?> kg</span>
        </div>
        <div style="display:flex;justify-content:space-between;margin-top:8px;" class="small muted">
          <span>Shipping Fee</span>
          <span>Calculated &amp; emailed</span>
        </div>
      </aside>
    </div>
  </div>
</section>
