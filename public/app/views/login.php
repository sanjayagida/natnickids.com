<section class="section">
  <div class="wrap" style="max-width:460px;">
    <div class="panel">
      <h1 style="margin-bottom:6px;">Sign In</h1>
      <p class="muted small">Access your saved delivery addresses and order history.</p>

      <?php if ($error): ?>
        <div class="flash flash-err"><?= e($error) ?></div>
      <?php endif; ?>

      <?php if (google_auth_enabled()): ?>
        <a class="btn btn-ghost btn-block" href="/auth/google?next=<?= rawurlencode($next) ?>" style="margin-bottom:16px;">
          Continue with Google
        </a>
        <div style="text-align:center;margin-bottom:16px;" class="small muted">or sign in with email</div>
      <?php endif; ?>

      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field">
          <label>Email Address</label>
          <input class="input" type="email" name="email" value="<?= e($email) ?>" required autofocus>
        </div>
        <div class="field">
          <label>Password</label>
          <input class="input" type="password" name="password" required>
        </div>
        <button class="btn btn-block" type="submit">Sign In</button>
      </form>

      <p class="small muted" style="margin:18px 0 0;text-align:center;">
        New to Natnickids? <a href="/register?next=<?= rawurlencode($next) ?>" style="color:var(--teal-dark);font-weight:700;">Create an account</a>
      </p>
    </div>
  </div>
</section>
