<?php
require_once APP_DIR . '/views/_card.php';
$showcase = array_slice($featured, 0, 4);
?>
<section class="hero">
  <div class="wrap hero-grid">
    <div>
      <span class="hero-eyebrow">Bali Children’s Bookstore · Ships Nationwide</span>
      <h1><?= e(setting('hero_title', 'Bright Stories for Curious Little Minds')) ?></h1>
      <p class="lead"><?= e(setting('hero_subtitle')) ?></p>
      <div class="hero-cta">
        <a class="btn btn-coral" href="/books">Browse All Books</a>
        <a class="btn btn-ghost" href="/blog">Read Book Reviews</a>
      </div>
    </div>

    <div class="hero-showcase">
      <?php foreach ($showcase as $b): ?>
        <a class="hero-book-tile" href="/book/<?= e($b['slug']) ?>" title="<?= e($b['name']) ?>">
          <?= img_tag($b['cover'] ?? null, $b['name'], '220px') ?>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <h2>Shop by Reading Stage</h2>
        <p class="muted" style="margin:0;">Find age-appropriate stories, board books, and early readers.</p>
      </div>
      <a class="link-more" href="/books">View full catalog &rarr;</a>
    </div>
    <div class="cat-strip">
      <?php foreach ($categories as $c):
        $slug = (string)$c['slug'];
        $catImg = null;
        foreach (['webp', 'jpg', 'png'] as $ext) {
            $rel = 'assets/img/categories/' . $slug . '.' . $ext;
            if (is_file(PUBLIC_DIR . '/' . $rel)) {
                $catImg = $rel;
                break;
            }
        }
      ?>
        <a class="cat-card" href="/books?category=<?= e($slug) ?>">
          <?php if ($catImg): ?>
            <div class="cat-card-media">
              <img src="<?= e(asset($catImg)) ?>" alt="<?= e($c['name']) ?>" width="640" height="480" loading="lazy" decoding="async">
            </div>
          <?php endif; ?>
          <div class="cat-card-body">
            <?php if (!empty($c['age_range'])): ?><span class="cat-age"><?= e($c['age_range']) ?></span><?php endif; ?>
            <h3><?= e($c['name']) ?></h3>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <h2>Featured Children’s Books</h2>
        <p class="muted" style="margin:0;">Parent favorites &amp; little-scientist bestsellers ready to ship.</p>
      </div>
      <a class="link-more" href="/books">Shop all books &rarr;</a>
    </div>
    <div class="book-grid">
      <?php foreach ($featured as $book): ?>
        <?= book_card($book) ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($posts): ?>
<section class="section">
  <div class="wrap">
    <div class="sec-head">
      <div>
        <h2>From Our Reading Journal</h2>
        <p class="muted" style="margin:0;">Honest book reviews, mindfulness picks, and stories for parents.</p>
      </div>
      <a class="link-more" href="/blog">All articles &rarr;</a>
    </div>
    <div class="post-grid">
      <?php foreach ($posts as $po): $imgs = $postImages[(int)$po['id']] ?? []; ?>
        <article class="post-card">
          <a class="post-card-img" href="/blog/<?= e($po['slug']) ?>">
            <?= img_tag($imgs[0] ?? null, $po['title'], '(min-width: 960px) 30vw, 90vw') ?>
          </a>
          <div class="post-card-body">
            <time datetime="<?= e($po['post_date']) ?>"><?= e(fmt_date($po['post_date'])) ?></time>
            <h3><a href="/blog/<?= e($po['slug']) ?>"><?= e($po['title']) ?></a></h3>
            <p class="muted small" style="margin:0;"><?= e($po['excerpt']) ?></p>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
