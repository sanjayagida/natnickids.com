<section class="page-head">
  <div class="wrap" style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;">
    <div>
      <nav class="crumbs"><a href="/">Home</a> / <span>My Account</span></nav>
      <h1 style="margin:0;">Hello, <?= e($customer['name']) ?></h1>
      <p class="muted small" style="margin:4px 0 0;"><?= e($customer['email']) ?></p>
    </div>
    <a class="btn btn-ghost btn-sm" href="/logout">Sign Out</a>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap two-col">
    <div style="display:flex;flex-direction:column;gap:22px;">
      <div class="panel">
        <h3>Saved Shipping Addresses</h3>
        <?php if (!$addresses): ?>
          <p class="muted small">You haven't saved a delivery address yet. Add one below for faster checkout.</p>
        <?php else: ?>
          <?php foreach ($addresses as $a): ?>
            <div style="border:1.5px solid var(--border);border-radius:12px;padding:14px;margin-bottom:12px;display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;">
              <div style="min-width:0;flex:1;">
                <strong><?= e($a['label']) ?></strong>
                <?php if ($a['is_default']): ?><span class="status-pill" style="margin-left:6px;">Default</span><?php endif; ?>
                <div class="small" style="margin-top:4px;">
                  <?= e($a['recipient_name']) ?> · <?= e($a['phone']) ?><br>
                  <span class="muted"><?= nl2br(e($a['address_line'])) ?>, <?= e(trim($a['district'] . ', ' . $a['city'] . ', ' . $a['province'] . ' ' . $a['postal_code'], ', ')) ?></span>
                </div>
              </div>
              <div style="display:flex;gap:8px;align-items:flex-start;flex-wrap:wrap;">
                <?php if (!$a['is_default']): ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="default_address">
                    <input type="hidden" name="address_id" value="<?= (int)$a['id'] ?>">
                    <button class="btn btn-ghost btn-sm" type="submit">Set Default</button>
                  </form>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm('Remove this address?')">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="delete_address">
                  <input type="hidden" name="address_id" value="<?= (int)$a['id'] ?>">
                  <button class="btn btn-ghost btn-sm" type="submit">Delete</button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <hr style="border:none;border-top:1px solid var(--border);margin:20px 0;">
        <h4>Add New Address</h4>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_address">
          <div class="form-grid">
            <div class="field"><label>Label</label><input class="input" type="text" name="label" value="Home" placeholder="Home / Office"></div>
            <div class="field"><label>Recipient Name *</label><input class="input" type="text" name="recipient_name" value="<?= e($customer['name']) ?>" required></div>
          </div>
          <div class="field"><label>WhatsApp / Phone *</label><input class="input" type="text" name="phone" value="<?= e($customer['phone']) ?>" required></div>
          <div class="field"><label>Street Address *</label><textarea name="address_line" rows="2" required></textarea></div>
          <div class="form-grid">
            <div class="field"><label>District / Kecamatan</label><input class="input" type="text" name="district"></div>
            <div class="field"><label>City / Regency *</label><input class="input" type="text" name="city" required></div>
          </div>
          <div class="form-grid">
            <div class="field"><label>Province *</label><input class="input" type="text" name="province" required></div>
            <div class="field"><label>Postal Code</label><input class="input" type="text" name="postal_code"></div>
          </div>
          <label class="small" style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
            <input type="checkbox" name="is_default" value="1" <?= empty($addresses) ? 'checked' : '' ?>> Make this my default shipping address
          </label>
          <button class="btn" type="submit">Save Address</button>
        </form>
      </div>
    </div>

    <aside style="display:flex;flex-direction:column;gap:22px;">
      <div class="panel">
        <h3>Profile</h3>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save_profile">
          <div class="field"><label>Name</label><input class="input" type="text" name="name" value="<?= e($customer['name']) ?>" required></div>
          <div class="field"><label>WhatsApp / Phone</label><input class="input" type="text" name="phone" value="<?= e($customer['phone']) ?>"></div>
          <button class="btn btn-sm" type="submit">Update Profile</button>
        </form>
      </div>

      <div class="panel">
        <h3>Order History</h3>
        <?php if (!$orders): ?>
          <p class="muted small">No orders placed yet.</p>
        <?php else: ?>
          <?php foreach ($orders as $o): ?>
            <div style="padding:10px 0;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;">
              <div>
                <a href="/order/<?= e($o['order_code']) ?>?t=<?= e($o['access_token']) ?>" style="font-weight:700;text-decoration:none;color:var(--teal-dark);"><?= e($o['order_code']) ?></a>
                <div class="small muted"><?= e(fmt_date($o['created_at'])) ?> · <?= e(idr($o['total'])) ?></div>
              </div>
              <span class="status-pill status-<?= e($o['status']) ?>"><?= e(order_status_label($o['status'])) ?></span>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </aside>
  </div>
</section>
