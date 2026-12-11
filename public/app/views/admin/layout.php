<?php
function admin_render(string $title, string $activeNav, string $contentHtml): void
{
    $user = admin_user();
    $flashes = take_flashes();
    $nav = [
        'dashboard' => ['Dashboard', '/admin/'],
        'orders' => ['Orders', '/admin/orders.php'],
        'products' => ['Books', '/admin/products.php'],
        'categories' => ['Categories', '/admin/categories.php'],
        'posts' => ['Blog & Reviews', '/admin/posts.php'],
        'pages' => ['Pages', '/admin/pages.php'],
        'customers' => ['Customers', '/admin/customers.php'],
        'reports' => ['Reports', '/admin/reports.php'],
        'settings' => ['Settings', '/admin/settings.php'],
    ];
    ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<link rel="icon" type="image/png" href="<?= e(asset('assets/img/favicon.png')) ?>">
<title><?= e($title) ?> · Admin · Natnickids</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body>
<div class="admin-shell">
  <aside class="sidebar">
    <a class="sidebar-brand" href="/admin/">Natnickids Admin</a>
    <?php foreach ($nav as $k => [$label, $href]): ?>
      <a class="nav-item <?= $activeNav === $k ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
    <div style="margin-top:auto;padding-top:16px;border-top:1px solid #1E293B;">
      <a class="nav-item" href="/" target="_blank">View Storefront &nearr;</a>
      <a class="nav-item" href="/admin/logout.php">Sign Out (<?= e($user['name'] ?: $user['email']) ?>)</a>
      <div class="sidebar-credit">
        Built by <a href="https://medialpartner.com" target="_blank" rel="noopener noreferrer">Medial Partner</a>
      </div>
    </div>
  </aside>
  <main class="main-col">
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash-<?= $f['type'] === 'err' ? 'err' : 'ok' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?= $contentHtml ?>
  </main>
</div>
</body>
</html>
<?php
}
