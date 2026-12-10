<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$id = (int)($_GET['id'] ?? 0);
$post = $id ? db_one('SELECT * FROM posts WHERE id = ?', [$id]) : null;
if ($id && !$post) {
    flash('err', 'Article not found.');
    redirect('/admin/posts.php');
}

if (is_post()) {
    verify_csrf();
    $act = post_str('action', 30);
    if ($act === 'delete' && $id) {
        db_query('DELETE FROM posts WHERE id = ?', [$id]);
        flash('ok', 'Article deleted.');
        redirect('/admin/posts.php');
    }
    if ($act === 'remove_image' && $id) {
        db_query('DELETE FROM post_images WHERE post_id = ? AND image_id = ?', [$id, post_int('image_id')]);
        flash('ok', 'Photo removed.');
        redirect('/admin/post-edit.php?id=' . $id);
    }

    $title = post_str('title', 220);
    $slug = slugify(post_str('slug', 190) ?: $title);
    $date = post_str('post_date', 20) ?: date('Y-m-d');
    $body = post_str('body', 40000);
    $excerpt = post_str('excerpt', 320) ?: mb_substr(preg_replace('/\s+/', ' ', $body), 0, 220);
    $vis = !empty($_POST['is_visible']) ? 1 : 0;
    $relatedIds = array_map('intval', $_POST['related_books'] ?? []);

    if ($title === '') {
        flash('err', 'Title is required.');
    } else {
        $dup = db_value('SELECT id FROM posts WHERE slug = ? AND id <> ?', [$slug, $id]);
        if ($dup) $slug .= '-' . random_int(10, 99);

        if ($id) {
            db_query('UPDATE posts SET slug=?, title=?, post_date=?, excerpt=?, body=?, is_visible=? WHERE id=?',
                [$slug, $title, $date, $excerpt, $body, $vis, $id]);
        } else {
            db_query('INSERT INTO posts (slug, title, post_date, excerpt, body, is_visible) VALUES (?,?,?,?,?,?)',
                [$slug, $title, $date, $excerpt, $body, $vis]);
            $id = (int)db()->lastInsertId();
        }

        db_query('DELETE FROM post_products WHERE post_id = ?', [$id]);
        foreach (array_values(array_unique(array_filter($relatedIds))) as $k => $pid) {
            db_query('INSERT IGNORE INTO post_products (post_id, product_id, sort_order) VALUES (?, ?, ?)', [$id, $pid, $k]);
        }

        if (!empty($_FILES['photos']['name'][0])) {
            $maxSort = (int)(db_value('SELECT COALESCE(MAX(sort_order), -1) FROM post_images WHERE post_id = ?', [$id]) ?? -1);
            foreach ($_FILES['photos']['name'] as $k => $fname) {
                if ($_FILES['photos']['error'][$k] === UPLOAD_ERR_OK) {
                    try {
                        $imgId = image_save_upload([
                            'name' => $fname,
                            'tmp_name' => $_FILES['photos']['tmp_name'][$k],
                            'error' => $_FILES['photos']['error'][$k],
                        ]);
                        $maxSort++;
                        db_query('INSERT INTO post_images (post_id, image_id, sort_order) VALUES (?, ?, ?)', [$id, $imgId, $maxSort]);
                    } catch (Throwable $ex) {
                        flash('err', 'Photo error: ' . $ex->getMessage());
                    }
                }
            }
        }
        flash('ok', 'Article saved.');
        redirect('/admin/post-edit.php?id=' . $id);
    }
}

$post = $post ?: ['slug' => '', 'title' => '', 'post_date' => date('Y-m-d'), 'excerpt' => '', 'body' => '', 'is_visible' => 1];
$images = $id ? (post_images_map([$id])[$id] ?? []) : [];
$allBooks = db_all('SELECT id, name FROM products ORDER BY name ASC');
$linkedIds = $id ? array_map('intval', array_column(db_all('SELECT product_id FROM post_products WHERE post_id = ? ORDER BY sort_order', [$id]), 'product_id')) : [];

ob_start(); ?>
<div class="topbar">
  <div><a class="small" href="/admin/posts.php">&larr; Back to Blog</a><h1><?= $id ? 'Edit Article' : 'New Article' ?></h1></div>
  <?php if ($id): ?>
    <div style="display:flex;gap:8px;">
      <a class="btn btn-ghost" href="/blog/<?= e($post['slug']) ?>" target="_blank">Preview &nearr;</a>
      <form method="post" onsubmit="return confirm('Delete this article?')">
        <?= csrf_field() ?><input type="hidden" name="action" value="delete">
        <button class="btn btn-danger" type="submit">Delete</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<form method="post" enctype="multipart/form-data" class="split">
  <?= csrf_field() ?>
  <div class="card">
    <div class="field"><label>Title *</label><input class="input" type="text" name="title" value="<?= e($post['title']) ?>" required></div>
    <div class="grid-2">
      <div class="field"><label>Slug (auto if blank)</label><input class="input" type="text" name="slug" value="<?= e($post['slug']) ?>"></div>
      <div class="field"><label>Publish Date</label><input class="input" type="date" name="post_date" value="<?= e($post['post_date']) ?>"></div>
    </div>
    <div class="field"><label>Summary / Excerpt</label><textarea name="excerpt" rows="2"><?= e($post['excerpt']) ?></textarea></div>
    <div class="field"><label>Article Body</label><textarea name="body" rows="14"><?= e($post['body']) ?></textarea></div>
  </div>

  <div>
    <div class="card">
      <label class="small" style="display:flex;gap:8px;margin-bottom:14px;">
        <input type="checkbox" name="is_visible" value="1" <?= !empty($post['is_visible']) ? 'checked' : '' ?>> Published on site
      </label>
      <button class="btn" type="submit" style="width:100%;">Save Article</button>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Featured Books in Article</h3>
      <p class="small muted">Selected books appear as "Books Featured in This Review" with Add to Bag buttons.</p>
      <?php for ($i = 0; $i < 3; $i++): $cur = $linkedIds[$i] ?? 0; ?>
        <div class="field">
          <select name="related_books[]">
            <option value="0">— None —</option>
            <?php foreach ($allBooks as $b): ?>
              <option value="<?= (int)$b['id'] ?>" <?= $cur === (int)$b['id'] ? 'selected' : '' ?>><?= e($b['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endfor; ?>
    </div>

    <div class="card">
      <h3 style="margin-top:0;">Photos</h3>
      <?php if ($images): ?>
        <div class="img-grid" style="margin-bottom:12px;">
          <?php foreach ($images as $im): ?>
            <div class="img-tile">
              <img src="<?= e(img_url($im, 400)) ?>" alt="">
              <button class="btn btn-ghost btn-sm" type="submit" name="action" value="remove_image"
                      onclick="this.form.image_id.value='<?= (int)$im['id'] ?>';">Remove</button>
            </div>
          <?php endforeach; ?>
        </div>
        <input type="hidden" name="image_id" value="0">
      <?php endif; ?>
      <input type="file" name="photos[]" multiple accept="image/*">
    </div>
  </div>
</form>
<?php
admin_render($id ? 'Edit Article' : 'New Article', 'posts', (string)ob_get_clean());
