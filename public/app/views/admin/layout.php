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
  <aside class="sidebar" id="admin-sidebar">
    <div class="sidebar-header">
      <a class="sidebar-brand" href="/admin/">Natnickids Admin</a>
      <button class="sidebar-toggle" type="button" data-admin-nav-toggle aria-label="Toggle Menu" aria-expanded="false" aria-controls="admin-sidebar-menu">
        <span class="sidebar-toggle-icon" aria-hidden="true">&#9776;</span>
        <span>Menu</span>
      </button>
    </div>
    <nav class="sidebar-menu" id="admin-sidebar-menu" aria-label="Admin Navigation">
      <div class="sidebar-nav-list">
        <?php foreach ($nav as $k => [$label, $href]): ?>
          <a class="nav-item <?= $activeNav === $k ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>
      <div class="sidebar-footer">
        <a class="nav-item" href="/" target="_blank">View Storefront &nearr;</a>
        <a class="nav-item" href="/admin/logout.php">Sign Out (<?= e($user['name'] ?: $user['email']) ?>)</a>
        <div class="sidebar-credit">
          Built by <a href="https://medialpartner.com" target="_blank" rel="noopener noreferrer">Medial Partner</a>
        </div>
      </div>
    </nav>
  </aside>
  <main class="main-col">
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash-<?= $f['type'] === 'err' ? 'err' : 'ok' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
    <?= $contentHtml ?>
  </main>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('admin-sidebar');
  const btn = document.querySelector('[data-admin-nav-toggle]');
  if (!sidebar || !btn) return;
  const icon = btn.querySelector('.sidebar-toggle-icon');
  const setOpen = (open) => {
    sidebar.classList.toggle('open', open);
    btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (icon) icon.innerHTML = open ? '&times;' : '&#9776;';
  };
  btn.addEventListener('click', (e) => {
    e.stopPropagation();
    setOpen(!sidebar.classList.contains('open'));
  });
  document.addEventListener('click', (e) => {
    if (sidebar.classList.contains('open') && !sidebar.contains(e.target)) {
      setOpen(false);
    }
  });
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && sidebar.classList.contains('open')) setOpen(false);
  });
});
</script>
</body>
</html>
<?php
}
