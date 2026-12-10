<?php
require_once APP_DIR . '/views/_card.php';
$price = (int)$book['price'];
$sale = $book['sale_price'] !== null ? (int)$book['sale_price'] : null;
$hasSale = $sale !== null && $sale > 0 && $sale < $price;
$inStock = (int)$book['stock_qty'] > 0;
?>
<section class="section section-tight">
  <div class="wrap">
    <nav class="crumbs" style="margin-bottom:18px;">
      <a href="/">Home</a> / <a href="/books">Books</a>
      <?php if (!empty($cats[0])): ?> / <a href="/books?category=<?= e($cats[0]['slug']) ?>"><?= e($cats[0]['name']) ?></a><?php endif; ?>
      / <span><?= e($book['name']) ?></span>
    </nav>

    <div class="book-detail">
      <div>
        <div class="gallery-main">
          <?php if (!empty($images[0])): ?>
            <img id="gallery-main-img" src="<?= e(img_url($images[0], 900)) ?>" alt="<?= e($book['name']) ?>">
          <?php else: ?>
            <div class="img-placeholder">Book Cover</div>
          <?php endif; ?>
        </div>
        <?php if (count($images) > 1): ?>
          <div class="gallery-thumbs">
            <?php foreach ($images as $k => $im): ?>
              <button type="button" class="thumb-btn <?= $k === 0 ? 'active' : '' ?>"
                      data-thumb="<?= e(img_url($im, 400)) ?>"
                      data-full="<?= e(img_url($im, 900)) ?>">
                <img src="<?= e(img_url($im, 400)) ?>" alt="<?= e($book['name']) ?> photo <?= $k + 1 ?>">
              </button>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>

      <div>
        <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
          <?php foreach ($cats as $c): ?>
            <a class="chip" href="/books?category=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a>
          <?php endforeach; ?>
          <?php if (!empty($book['age_range'])): ?>
            <span class="chip" style="background:var(--amber-soft);border-color:#FCD34D;">Age <?= e($book['age_range']) ?></span>
          <?php endif; ?>
        </div>

        <h1 style="font-size:clamp(1.7rem,3vw,2.3rem);margin-bottom:8px;"><?= e($book['name']) ?></h1>
        <?php if (!empty($book['author'])): ?>
          <p class="muted" style="margin:0 0 14px;">By <strong><?= e($book['author']) ?></strong></p>
        <?php endif; ?>

        <div style="display:flex;align-items:baseline;gap:12px;margin-bottom:16px;">
          <span style="font-size:1.7rem;font-weight:800;color:var(--teal-dark);"><?= e(idr($hasSale ? $sale : $price)) ?></span>
          <?php if ($hasSale): ?>
            <span style="font-size:1.05rem;color:var(--muted);text-decoration:line-through;"><?= e(idr($price)) ?></span>
          <?php endif; ?>
        </div>

        <div class="buy-box">
          <?php if ($inStock): ?>
            <p class="small" style="margin:0 0 12px;color:#065F46;font-weight:700;">In Stock (<?= (int)$book['stock_qty'] ?> available)</p>
            <form method="post" action="/cart" style="display:flex;gap:12px;align-items:center;flex-wrap:wrap;">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= (int)$book['id'] ?>">
              <input type="hidden" name="redirect" value="/cart">
              <label class="small" style="font-weight:700;">Qty
                <input class="input" type="number" name="qty" value="1" min="1" max="<?= (int)$book['stock_qty'] ?>" style="width:78px;display:inline-block;margin-left:6px;">
              </label>
              <button class="btn btn-coral" type="submit">Add to Bag</button>
              <a class="btn btn-ghost" href="<?= e(wa_link('Hello Natnickids! Is "' . $book['name'] . '" available? ' . site_url('/book/' . $book['slug']))) ?>" target="_blank" rel="noopener">Ask via WhatsApp</a>
            </form>
          <?php else: ?>
            <p class="small" style="margin:0 0 12px;color:#9F1239;font-weight:700;">Currently Out of Stock</p>
            <a class="btn btn-amber" href="<?= e(wa_link('Hello Natnickids! Can I pre-order or check restock for "' . $book['name'] . '"?')) ?>" target="_blank" rel="noopener">Request Restock via WhatsApp</a>
          <?php endif; ?>
          <p class="small muted" style="margin:12px 0 0;">Orders are confirmed by email with shipping rates from Tabanan, Bali and bank transfer instructions.</p>
        </div>

        <div class="book-specs">
          <?php if (!empty($book['format'])): ?><div><span class="spec-label">Format</span><strong><?= e($book['format']) ?></strong></div><?php endif; ?>
          <?php if (!empty($book['publisher'])): ?><div><span class="spec-label">Publisher</span><strong><?= e($book['publisher']) ?></strong></div><?php endif; ?>
          <?php if (!empty($book['illustrator'])): ?><div><span class="spec-label">Illustrator</span><strong><?= e($book['illustrator']) ?></strong></div><?php endif; ?>
          <?php if (!empty($book['isbn'])): ?><div><span class="spec-label">ISBN</span><strong><?= e($book['isbn']) ?></strong></div><?php endif; ?>
          <div><span class="spec-label">Est. Weight</span><strong><?= (int)$book['weight_grams'] ?> g</strong></div>
        </div>

        <div>
          <h3>About this book</h3>
          <?= plain_to_html($book['description'] ?: $book['short_description']) ?>
        </div>
      </div>
    </div>

    <?php if ($related): ?>
      <div style="margin-top:52px;">
        <div class="sec-head">
          <h2>More Books You Might Like</h2>
          <a class="link-more" href="/books">See all &rarr;</a>
        </div>
        <div class="book-grid">
          <?php foreach ($related as $rb): ?>
            <?= book_card($rb) ?>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>
  </div>
</section>
