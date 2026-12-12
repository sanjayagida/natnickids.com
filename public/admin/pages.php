<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = post_int('id');
    $title = post_str('title', 190);
    $body = post_str('body', 40000);
    $meta = post_str('meta_description', 300);
    if ($id && $title !== '') {
        db_query('UPDATE pages SET title = ?, body = ?, meta_description = ? WHERE id = ?', [$title, $body, $meta, $id]);
        flash('ok', 'Page updated.');
    }
    redirect('/admin/pages.php');
}

$pages = db_all('SELECT * FROM pages ORDER BY id ASC');
ob_start(); ?>
<div class="topbar"><h1>Static Pages</h1></div>
<?php foreach ($pages as $pg): ?>
  <form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int)$pg['id'] ?>">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:10px;">
      <h3 style="margin:0;">/<?= e($pg['slug']) ?></h3>
      <a class="small" href="/<?= e($pg['slug']) ?>" target="_blank">Preview &nearr;</a>
    </div>
    <div class="field"><label>Page Title</label><input class="input" type="text" name="title" value="<?= e($pg['title']) ?>" required></div>
    <div class="field"><label>Meta Description</label><input class="input" type="text" name="meta_description" value="<?= e($pg['meta_description']) ?>"></div>
    <div class="field"><label>Content</label><textarea name="body" rows="8"><?= e($pg['body']) ?></textarea></div>
    <button class="btn" type="submit">Save /<?= e($pg['slug']) ?></button>
  </form>
<?php endforeach; ?>
<?php
admin_render('Pages', 'pages', (string)ob_get_clean());
