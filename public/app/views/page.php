<section class="page-head">
  <div class="wrap" style="max-width:860px;">
    <nav class="crumbs"><a href="/">Home</a> / <span><?= e($page['title']) ?></span></nav>
    <h1><?= e($page['title']) ?></h1>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap" style="max-width:860px;">
    <div class="panel" style="line-height:1.8;">
      <?= plain_to_html($page['body']) ?>
    </div>
  </div>
</section>
