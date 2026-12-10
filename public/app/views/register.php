<section class="section">
  <div class="wrap" style="max-width:480px;">
    <div class="panel">
      <h1 style="margin-bottom:6px;">Create Account</h1>
      <p class="muted small">Save shipping addresses for faster checkout on your next book order.</p>

      <?php if ($error): ?>
        <div class="flash flash-err"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if (google_auth_enabled()): ?>
        <a class="btn btn-ghost btn-block" href="/auth/google?next=<?= rawurlencode($next) ?>" style="margin-bottom:16px;">
          Sign up with Google
        </a>
        <div style="text-align:center;margin-bottom:16px;" class="small muted">or register manually</div>
      <?php endif; ?>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field">
          <label>Full Name *</label>
          <input class="input" type="text" name="name" value="<?= e($form['name']) ?>" required>
        </div>
        <div class="field">
          <label>Email Address *</label>
          <input class="input" type="email" name="email" value="<?= e($form['email']) ?>" required>
        </div>
        <div class="field">
          <label>WhatsApp / Phone</label>
          <input class="input" type="text" name="phone" value="<?= e($form['phone']) ?>">
        </div>
        <div class="field">
          <label>Password (min. 6 characters) *</label>
          <input class="input" type="password" name="password" minlength="6" required>
        </div>
        <button class="btn btn-coral btn-block" type="submit">Create Account</button>
      </form>

      <p class="small muted" style="margin:18px 0 0;text-align:center;">
        Already have an account? <a href="/login?next=<?= rawurlencode($next) ?>" style="color:var(--teal-dark);font-weight:700;">Sign in</a>
      </p>
    </div>
  </div>
</section>
