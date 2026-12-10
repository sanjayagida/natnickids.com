<?php require_once APP_DIR . '/views/_card.php'; ?>
<section class="page-head">
  <div class="wrap" style="max-width:860px;">
    <nav class="crumbs"><a href="/">Home</a> / <a href="/blog">Blog</a> / <span>Article</span></nav>
    <time class="small" style="color:var(--teal-dark);font-weight:700;"><?= e(fmt_date($post['post_date'])) ?></time>
    <h1 style="margin-top:6px;"><?= e($post['title']) ?></h1>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap" style="max-width:860px;">
    <?php if (!empty($images[0])): ?>
      <div style="border-radius:var(--radius);overflow:hidden;border:1.5px solid var(--border);margin-bottom:24px;background:#fff;">
        <img src="<?= e(img_url($images[0], 900)) ?>" alt="<?= e($post['title']) ?>" style="width:100%;max-height:460px;object-fit:contain;margin:0 auto;">
      </div>
    <?php endif; ?>

    <div class="panel" style="font-size:1.03rem;line-height:1.75;">
      <?= plain_to_html($post['body']) ?>

      <?php if (count($images) > 1): ?>
        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin-top:24px;">
          <?php foreach (array_slice($images, 1) as $im): ?>
            <img src="<?= e(img_url($im, 900)) ?>" alt="<?= e($post['title']) ?>" style="border-radius:12px;border:1px solid var(--border);width:100%;aspect-ratio:4/3;object-fit:cover;">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($relatedBooks): ?>
      <div style="margin-top:42px;">
        <h2 style="margin-bottom:16px;">Books Featured in This Review</h2>
        <div class="book-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr));">
          <?php foreach ($relatedBooks as $rb): ?>
            <?= book_card($rb) ?>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <div style="margin-top:28px;">
      <a class="btn btn-ghost" href="/blog">&larr; Back to all articles</a>
    </div>
  </div>
</section>
