<?php
require_once APP_DIR . '/views/_card.php';
$baseParams = array_filter($filters, fn($v) => $v !== '' && $v !== 0);
?>
<section class="page-head">
  <div class="wrap">
    <nav class="crumbs"><a href="/">Home</a> / <span>Books</span></nav>
    <h1><?= e($heading) ?></h1>
    <p class="muted" style="margin:0;"><?= (int)$total ?> curated titles found</p>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap">
    <form class="filter-bar" method="get" action="/books">
      <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search book title, author, publisher, or ISBN...">
      <select name="category">
        <option value="">All Categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= e($c['slug']) ?>" <?= $filters['category'] === $c['slug'] ? 'selected' : '' ?>>
            <?= e($c['name']) ?> (<?= (int)$c['book_count'] ?>)
          </option>
        <?php endforeach; ?>
      </select>
      <select name="age">
        <option value="">All Ages</option>
        <?php foreach ($ages as $age): ?>
          <option value="<?= e($age) ?>" <?= $filters['age'] === $age ? 'selected' : '' ?>>Age <?= e($age) ?></option>
        <?php endforeach; ?>
      </select>
      <select name="sort">
        <option value="" <?= $filters['sort'] === '' ? 'selected' : '' ?>>Featured</option>
        <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Newest</option>
        <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Price: Low to High</option>
        <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Price: High to Low</option>
      </select>
      <button class="btn" type="submit">Filter</button>
    </form>

    <?php if (!$books): ?>
      <div class="panel" style="text-align:center;padding:40px;">
        <h3>No matching books found</h3>
        <p class="muted">Try clearing a filter or searching another keyword.</p>
        <a class="btn" href="/books">Reset Filters</a>
      </div>
    <?php else: ?>
      <div class="book-grid">
        <?php foreach ($books as $book): ?>
          <?= book_card($book) ?>
        <?php endforeach; ?>
      </div>

      <?php if ($totalPages > 1): ?>
        <nav class="pagination" aria-label="Pagination">
          <?php for ($i = 1; $i <= $totalPages; $i++):
            $qs = http_build_query($baseParams + ['page' => $i]); ?>
            <a class="page-btn <?= $i === $page ? 'active' : '' ?>" href="/books?<?= e($qs) ?>"><?= $i ?></a>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
