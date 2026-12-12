<section class="page-head">
  <div class="wrap">
    <nav class="crumbs"><a href="/">Home</a> / <span>Shopping Bag</span></nav>
    <h1>Your Book Bag</h1>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap">
    <?php if (!$cart['items']): ?>
      <div class="panel" style="text-align:center;padding:48px 24px;">
        <h2>Your book bag is empty</h2>
        <p class="muted">Explore our curated baby books, picture books, and early readers.</p>
        <a class="btn btn-coral" href="/books">Browse Books</a>
      </div>
    <?php else: ?>
      <div class="two-col">
        <div class="panel">
          <form method="post" action="/cart">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <table class="cart-table cart-table-bag">
              <thead>
                <tr>
                  <th>Book</th>
                  <th>Price</th>
                  <th style="width:90px;">Qty</th>
                  <th style="text-align:right;">Subtotal</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($cart['items'] as $it): $p = $it['product']; ?>
                  <tr>
                    <td class="cart-col-book">
                      <div class="cart-item-flex">
                        <?= img_tag($p['cover'] ?? null, $p['name'], '60px') ?>
                        <div class="cart-item-info">
                          <a href="/book/<?= e($p['slug']) ?>" class="cart-item-title"><?= e($p['name']) ?></a>
                          <div class="small muted"><?= (int)$p['stock_qty'] ?> in stock</div>
                        </div>
                      </div>
                    </td>
                    <td class="cart-col-price" data-label="Unit Price"><?= e(idr($it['unit_price'])) ?></td>
                    <td class="cart-col-qty" data-label="Qty">
                      <input class="input cart-qty-input" type="number" name="qty[<?= (int)$p['id'] ?>]" value="<?= (int)$it['qty'] ?>" min="0" max="<?= (int)$p['stock_qty'] ?>" aria-label="Quantity for <?= e($p['name']) ?>">
                    </td>
                    <td class="cart-col-subtotal" data-label="Subtotal"><?= e(idr($it['line_total'])) ?></td>
                    <td class="cart-col-remove">
                      <button class="btn btn-ghost btn-sm cart-remove-btn" type="submit" name="qty[<?= (int)$p['id'] ?>]" value="0" title="Remove" aria-label="Remove <?= e($p['name']) ?>">&times;</button>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
            <div class="cart-actions">
              <a class="btn btn-ghost" href="/books">&larr; Continue Shopping</a>
              <button class="btn" type="submit">Update Quantities</button>
            </div>
          </form>
        </div>

        <aside class="panel">
          <h3>Order Summary</h3>
          <div style="display:flex;justify-content:space-between;margin:12px 0;">
            <span>Books (<?= (int)$cart['count'] ?>)</span>
            <strong><?= e(idr($cart['subtotal'])) ?></strong>
          </div>
          <div style="display:flex;justify-content:space-between;margin:12px 0;" class="muted small">
            <span>Est. Weight</span>
            <span><?= number_format($cart['total_weight'] / 1000, 2) ?> kg</span>
          </div>
          <div style="display:flex;justify-content:space-between;margin:12px 0;" class="muted small">
            <span>Shipping</span>
            <span>Confirmed by email</span>
          </div>
          <hr style="border:none;border-top:1px solid var(--border);margin:16px 0;">
          <a class="btn btn-coral btn-block" href="/checkout">Proceed to Checkout</a>
          <p class="small muted" style="margin:12px 0 0;">No online payment needed now. We will confirm stock, shipping fee from Bali, and bank details via email.</p>
        </aside>
      </div>
    <?php endif; ?>
  </div>
</section>
