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
      <?php if ($ages): ?>
        <div class="hero-chips">
          <?php foreach ($ages as $age): ?>
            <a class="chip" href="/books?age=<?= rawurlencode($age) ?>">Age <?= e($age) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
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
      <?php foreach ($categories as $c): ?>
        <a class="cat-card" href="/books?category=<?= e($c['slug']) ?>">
          <?php if (!empty($c['age_range'])): ?><span class="cat-age"><?= e($c['age_range']) ?></span><?php endif; ?>
          <h3><?= e($c['name']) ?></h3>
          <span class="cat-count"><?= (int)$c['book_count'] ?> books</span>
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
