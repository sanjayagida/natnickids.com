<section class="page-head">
  <div class="wrap">
    <nav class="crumbs"><a href="/">Home</a> / <span>Blog &amp; Book Reviews</span></nav>
    <h1>Reading Journal &amp; Book Reviews</h1>
    <p class="muted" style="margin:0;">Stories, parent guides, and book highlights from our Bali bookstore.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap">
    <div class="post-grid">
      <?php foreach ($posts as $po): $imgs = $postImages[(int)$po['id']] ?? []; ?>
        <article class="post-card">
          <a class="post-card-img" href="/blog/<?= e($po['slug']) ?>">
            <?= img_tag($imgs[0] ?? null, $po['title'], '(min-width: 960px) 30vw, 90vw') ?>
          </a>
          <div class="post-card-body">
            <time datetime="<?= e($po['post_date']) ?>"><?= e(fmt_date($po['post_date'])) ?></time>
            <h3><a href="/blog/<?= e($po['slug']) ?>"><?= e($po['title']) ?></a></h3>
            <p class="muted small" style="margin:0;flex:1;"><?= e($po['excerpt']) ?></p>
            <a class="link-more small" href="/blog/<?= e($po['slug']) ?>">Read review &rarr;</a>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
