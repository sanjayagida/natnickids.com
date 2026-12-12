<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
require_admin();

$posts = db_all('SELECT * FROM posts ORDER BY post_date DESC, id DESC');
$imgs = post_images_map(array_column($posts, 'id'));

ob_start(); ?>
<div class="topbar">
  <h1>Blog &amp; Book Reviews (<?= count($posts) ?>)</h1>
  <a class="btn" href="/admin/post-edit.php">+ Write Article</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="tbl">
      <thead><tr><th>Cover</th><th>Title</th><th>Date</th><th>Status</th><th></th></tr></thead>
      <tbody>
        <?php foreach ($posts as $p): $im = $imgs[(int)$p['id']][0] ?? null; ?>
          <tr>
            <td style="width:64px;">
              <?php if ($u = img_url($im, 400)): ?><img src="<?= e($u) ?>" alt="" loading="lazy" decoding="async" style="width:54px;height:40px;object-fit:cover;border-radius:6px;"><?php endif; ?>
            </td>
            <td><strong><?= e($p['title']) ?></strong><div class="small muted" style="word-break:break-word;">/blog/<?= e($p['slug']) ?></div></td>
            <td class="small" style="white-space:nowrap;"><?= e(fmt_date($p['post_date'])) ?></td>
            <td><?= $p['is_visible'] ? '<span class="badge badge-paid">Published</span>' : '<span class="badge">Draft</span>' ?></td>
            <td><a class="btn btn-ghost btn-sm" href="/admin/post-edit.php?id=<?= (int)$p['id'] ?>">Edit</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php
admin_render('Blog & Reviews', 'posts', (string)ob_get_clean());
