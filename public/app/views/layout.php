<?php
$siteName = setting('site_name', 'Natnickids');
$cartCount = cart_count();
$cust = current_customer();
$flashes = take_flashes();
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php if (is_staging_host()): ?>
<meta name="robots" content="noindex, nofollow">
<?php endif; ?>
<title><?= e($title ?? $siteName) ?></title>
<meta name="description" content="<?= e($description ?? setting('site_tagline')) ?>">
<link rel="icon" type="image/png" href="<?= e(asset('assets/img/favicon.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('assets/img/icon-180.png')) ?>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('assets/css/site.css')) ?>">
</head>
<body>
<?php if ($bar = setting('announcement_bar')): ?>
  <div class="top-bar"><?= e($bar) ?></div>
<?php endif; ?>

<header class="site-header">
  <div class="wrap header-inner">
    <a class="brand" href="/" aria-label="<?= e($siteName) ?>">
      <img class="brand-logo" src="<?= e(asset('assets/img/logo.png')) ?>" alt="<?= e($siteName) ?>" width="250" height="94">
    </a>

    <button class="nav-toggle" type="button" data-nav-toggle aria-label="Toggle Menu" aria-expanded="false">&#9776;</button>

    <ul class="nav-links" data-nav>
      <li><a href="/" class="<?= ($active ?? '') === 'home' ? 'active' : '' ?>">Home</a></li>
      <li><a href="/books" class="<?= ($active ?? '') === 'books' ? 'active' : '' ?>">Shop Books</a></li>
      <li><a href="/blog" class="<?= ($active ?? '') === 'blog' ? 'active' : '' ?>">Blog &amp; Reviews</a></li>
      <li><a href="/about" class="<?= ($active ?? '') === 'about' ? 'active' : '' ?>">About Us</a></li>
      <li><a href="/contact" class="<?= ($active ?? '') === 'contact' ? 'active' : '' ?>">Contact</a></li>
    </ul>

    <div class="header-actions">
      <?php if ($cust): ?>
        <a class="icon-pill" href="/account">Account</a>
      <?php else: ?>
        <a class="icon-pill" href="/login">Sign In</a>
      <?php endif; ?>
      <a class="icon-pill cart-pill" href="/cart">
        Bag <span class="cart-badge"><?= $cartCount ?></span>
      </a>
    </div>
  </div>
</header>

<?php if ($flashes): ?>
  <div class="wrap flash-wrap">
    <?php foreach ($flashes as $f): ?>
      <div class="flash flash-<?= $f['type'] === 'err' ? 'err' : 'ok' ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
  </div>
<?php endif; ?>

<main>
  <?= $content ?>
</main>

<section class="cta-band">
  <div class="wrap cta-inner">
    <div>
      <h2>Need a book recommendation by age?</h2>
      <p style="margin:0;opacity:.92;">Tell us your child's age and interests — our Bali bookstore team will gladly help you pick the right stories.</p>
    </div>
    <div style="display:flex;gap:12px;flex-wrap:wrap;">
      <a class="btn btn-amber" href="<?= e(wa_link("Hello Natnickids! I'd like a book recommendation for my child.")) ?>" target="_blank" rel="noopener">Chat on WhatsApp</a>
      <a class="btn btn-ghost" href="/contact">Send a Message</a>
    </div>
  </div>
</section>

<footer class="site-footer">
  <div class="wrap">
    <div class="footer-grid">
      <div>
        <h4><?= e($siteName) ?></h4>
        <p class="small"><?= e(setting('site_tagline')) ?></p>
        <p class="small"><?= e(setting('store_address')) ?></p>
      </div>
      <div>
        <h4>Explore</h4>
        <ul>
          <li><a href="/books">All Books</a></li>
          <li><a href="/books?category=baby-books">Baby Books (0–2 yrs)</a></li>
          <li><a href="/books?category=picture-books">Picture Books</a></li>
          <li><a href="/books?category=early-readers">Early Readers</a></li>
          <li><a href="/blog">Book Reviews</a></li>
        </ul>
      </div>
      <div>
        <h4>Customer Care</h4>
        <ul>
          <li><a href="/account">My Account &amp; Addresses</a></li>
          <li><a href="/cart">Shopping Bag</a></li>
          <li><a href="/refund-and-returns-policy">Refund &amp; Returns</a></li>
          <li><a href="/privacy-policy">Privacy Policy</a></li>
        </ul>
      </div>
      <div>
        <h4>Connect</h4>
        <ul>
          <li>Email: <a href="mailto:<?= e(setting('store_email')) ?>"><?= e(setting('store_email')) ?></a></li>
          <li>WhatsApp: <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= e(setting('store_phone')) ?></a></li>
          <li>Instagram: <?= e(setting('store_instagram')) ?></li>
        </ul>
      </div>
    </div>
    <div class="footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e($siteName) ?>. All rights reserved.</span>
      <span>Tabanan, Bali, Indonesia</span>
    </div>
  </div>
</footer>

<script src="<?= e(asset('assets/js/site.js')) ?>"></script>
</body>
</html>
