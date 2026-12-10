<section class="page-head">
  <div class="wrap">
    <nav class="crumbs"><a href="/">Home</a> / <span>Contact Us</span></nav>
    <h1>Contact Natnickids</h1>
    <p class="muted" style="margin:0;">Questions about a book, bulk school order, or shipping? We’d love to hear from you.</p>
  </div>
</section>

<section class="section section-tight">
  <div class="wrap two-col">
    <div class="panel">
      <?php if ($errors): ?>
        <div class="flash flash-err"><?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?></div>
      <?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="form-grid">
          <div class="field"><label>Your Name *</label><input class="input" type="text" name="name" value="<?= e($form['name']) ?>" required></div>
          <div class="field"><label>Email Address *</label><input class="input" type="email" name="email" value="<?= e($form['email']) ?>" required></div>
        </div>
        <div class="form-grid">
          <div class="field"><label>WhatsApp / Phone</label><input class="input" type="text" name="phone" value="<?= e($form['phone']) ?>"></div>
          <div class="field"><label>Subject</label><input class="input" type="text" name="subject" value="<?= e($form['subject']) ?>"></div>
        </div>
        <div class="field"><label>Message *</label><textarea name="message" rows="5" required><?= e($form['message']) ?></textarea></div>
        <button class="btn btn-coral" type="submit">Send Message</button>
      </form>
    </div>

    <aside class="panel">
      <h3>Visit or Message Us</h3>
      <p class="small"><strong>Address:</strong><br><?= e(setting('store_address')) ?></p>
      <p class="small"><strong>Email:</strong><br><a href="mailto:<?= e(setting('store_email')) ?>"><?= e(setting('store_email')) ?></a></p>
      <p class="small"><strong>WhatsApp:</strong><br><a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener"><?= e(setting('store_phone')) ?></a></p>
      <p class="small"><strong>Instagram:</strong><br><?= e(setting('store_instagram')) ?></p>
    </aside>
  </div>
</section>
