<?php
function book_card(array $book): string
{
    $price = (int)$book['price'];
    $sale  = $book['sale_price'] !== null ? (int)$book['sale_price'] : null;
    $hasSale = $sale !== null && $sale > 0 && $sale < $price;
    $inStock = (int)$book['stock_qty'] > 0;
    ob_start(); ?>
<article class="book-card">
  <a class="book-card-img" href="/book/<?= e($book['slug']) ?>">
    <?= img_tag($book['cover'] ?? null, $book['name'], '(min-width: 960px) 22vw, 46vw') ?>
    <?php if ($hasSale): ?><span class="badge-sale">Sale</span><?php endif; ?>
    <?php if (!$inStock): ?><span class="badge-out">Out of Stock</span><?php endif; ?>
    <?php if (!empty($book['age_range'])): ?><span class="badge-age"><?= e($book['age_range']) ?></span><?php endif; ?>
  </a>
  <div class="book-card-body">
    <div class="book-meta-line">
      <?= e($book['format'] ?: 'Book') ?>
      <?php if (!empty($book['author'])): ?> · <?= e($book['author']) ?><?php endif; ?>
    </div>
    <a class="book-title" href="/book/<?= e($book['slug']) ?>"><?= e($book['name']) ?></a>
    <div class="book-price-row">
      <div>
        <?php if ($hasSale): ?><span class="price-old"><?= e(idr($price)) ?></span><?php endif; ?>
        <span class="price-now"><?= e(idr($hasSale ? $sale : $price)) ?></span>
      </div>
      <?php if ($inStock): ?>
        <form method="post" action="/cart">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add">
          <input type="hidden" name="product_id" value="<?= (int)$book['id'] ?>">
          <input type="hidden" name="qty" value="1">
          <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? '/books') ?>">
          <button class="btn btn-coral btn-sm" type="submit">+ Bag</button>
        </form>
      <?php else: ?>
        <a class="btn btn-ghost btn-sm" href="/book/<?= e($book['slug']) ?>">View</a>
      <?php endif; ?>
    </div>
  </div>
</article>
<?php return (string)ob_get_clean();
}
