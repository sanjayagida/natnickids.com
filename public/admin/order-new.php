<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();
$admin = admin_user();

$books = db_all('SELECT id, name, price, sale_price, stock_qty, weight_grams FROM products ORDER BY name ASC');
$error = '';

if (is_post()) {
    verify_csrf();
    $name = post_str('name', 150);
    $email = strtolower(post_str('email', 190));
    $phone = post_str('phone', 50);
    $address = post_str('address', 1000);
    $city = post_str('city', 120);
    $province = post_str('province', 120);
    $zip = post_str('postal_code', 20);
    $shipping = parse_money($_POST['shipping_cost'] ?? '');
    $courier = post_str('shipping_courier', 80);
    $prodIds = $_POST['product_id'] ?? [];
    $qtys = $_POST['qty'] ?? [];

    $lines = [];
    foreach ($prodIds as $i => $pid) {
        $pid = (int)$pid;
        $q = max(0, (int)($qtys[$i] ?? 0));
        if ($pid > 0 && $q > 0) {
            $p = db_one('SELECT * FROM products WHERE id = ?', [$pid]);
            if ($p) {
                $unit = active_price($p);
                $lines[] = [
                    'product_id' => $pid,
                    'product_name' => $p['name'],
                    'sku' => $p['sku'],
                    'qty' => $q,
                    'unit_price' => $unit,
                    'weight_grams' => (int)$p['weight_grams'] ?: 350,
                    'line_total' => $unit * $q,
                ];
            }
        }
    }

    if ($name === '' || !$lines) {
        $error = 'Please enter customer name and at least one book.';
    } else {
        $code = generate_order_code();
        $token = bin2hex(random_bytes(16));
        $sub = array_sum(array_column($lines, 'line_total'));
        $wt = 0;
        foreach ($lines as $l) $wt += $l['weight_grams'] * $l['qty'];
        $total = $sub + ($shipping ?? 0);

        db()->beginTransaction();
        try {
            db_query(
                'INSERT INTO orders (order_code, access_token, status, payment_status, customer_name, customer_email, customer_phone,
                    shipping_address, shipping_city, shipping_province, shipping_postal_code, total_weight_grams,
                    shipping_courier, shipping_cost, subtotal, total, admin_notes)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$code, $token, $shipping !== null ? 'awaiting_payment' : 'new', 'unpaid', $name, $email ?: 'manual@natnickids.com', $phone,
                 $address, $city, $province, $zip, $wt, $courier, $shipping, $sub, $total, 'Created manually by ' . $admin['name']]
            );
            $oid = (int)db()->lastInsertId();
            foreach ($lines as $l) {
                db_query(
                    'INSERT INTO order_items (order_id, product_id, product_name, sku, qty, unit_price, weight_grams, line_total) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$oid, $l['product_id'], $l['product_name'], $l['sku'], $l['qty'], $l['unit_price'], $l['weight_grams'], $l['line_total']]
                );
                db_query('UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?', [$l['qty'], $l['product_id']]);
            }
            db_query('INSERT INTO order_status_log (order_id, from_status, to_status, note, admin_id) VALUES (?, NULL, ?, ?, ?)',
                [$oid, $shipping !== null ? 'awaiting_payment' : 'new', 'Manual order created in admin', $admin['id']]);
            db()->commit();
            flash('ok', "Order $code created.");
            redirect('/admin/order.php?id=' . $oid);
        } catch (Throwable $ex) {
            db()->rollBack();
            $error = $ex->getMessage();
        }
    }
}

ob_start(); ?>
<div class="topbar">
  <div><a class="small" href="/admin/orders.php">&larr; Back to Orders</a><h1>New Manual Order</h1></div>
</div>
<?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="grid-3">
    <div class="field"><label>Customer Name *</label><input class="input" type="text" name="name" required></div>
    <div class="field"><label>Email</label><input class="input" type="email" name="email" placeholder="customer@example.com"></div>
    <div class="field"><label>WhatsApp / Phone</label><input class="input" type="text" name="phone"></div>
  </div>
  <div class="field"><label>Shipping Address</label><textarea name="address" rows="2"></textarea></div>
  <div class="grid-3">
    <div class="field"><label>City</label><input class="input" type="text" name="city"></div>
    <div class="field"><label>Province</label><input class="input" type="text" name="province"></div>
    <div class="field"><label>Postal Code</label><input class="input" type="text" name="postal_code"></div>
  </div>
  <div class="grid-2">
    <div class="field"><label>Courier (Optional)</label><input class="input" type="text" name="shipping_courier" placeholder="JNE / GoSend"></div>
    <div class="field"><label>Shipping Fee IDR (Leave blank if pending)</label><input class="input" type="number" name="shipping_cost"></div>
  </div>

  <h3 style="margin:14px 0 8px;">Books</h3>
  <?php for ($r = 0; $r < 5; $r++): ?>
    <div style="display:grid;grid-template-columns:1fr 100px;gap:10px;margin-bottom:8px;">
      <select name="product_id[]">
        <option value="0">— Select Book —</option>
        <?php foreach ($books as $b): ?>
          <option value="<?= (int)$b['id'] ?>"><?= e($b['name']) ?> (<?= e(idr(active_price($b))) ?> · stock <?= (int)$b['stock_qty'] ?>)</option>
        <?php endforeach; ?>
      </select>
      <input class="input" type="number" name="qty[]" value="<?= $r === 0 ? 1 : 0 ?>" min="0">
    </div>
  <?php endfor; ?>
  <button class="btn" type="submit" style="margin-top:10px;">Create Order</button>
</form>
<?php
admin_render('New Manual Order', 'orders', (string)ob_get_clean());
