<?php
require dirname(__DIR__) . '/app/bootstrap.php';

if (admin_user()) {
    redirect('/admin/');
}
$next = safe_next($_GET['next'] ?? $_POST['next'] ?? '/admin/');
$error = '';
$email = '';

if (is_post()) {
    verify_csrf();
    $email = post_str('email', 190);
    $pass = (string)($_POST['password'] ?? '');
    if (login_too_many_attempts()) {
        $error = 'Too many failed attempts. Wait 15 minutes and try again.';
    } elseif (admin_attempt_login($email, $pass)) {
        redirect($next);
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Admin Sign In · Natnickids</title>
<link rel="stylesheet" href="<?= e(asset('assets/css/admin.css')) ?>">
</head>
<body style="display:grid;place-items:center;min-height:100vh;padding:20px;">
  <div style="width:100%;max-width:400px;">
    <div class="card" style="margin-bottom:0;">
      <h1 style="margin:0 0 6px;font-size:1.4rem;">Natnickids Admin</h1>
      <p class="muted small" style="margin:0 0 18px;">Sign in to manage books, orders, and blog reviews.</p>
      <?php if ($error): ?><div class="flash flash-err"><?= e($error) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="next" value="<?= e($next) ?>">
        <div class="field"><label>Email</label><input class="input" type="email" name="email" value="<?= e($email) ?>" required autofocus></div>
        <div class="field"><label>Password</label><input class="input" type="password" name="password" required></div>
        <button class="btn" type="submit" style="width:100%;">Sign In</button>
      </form>
    </div>
    <p class="admin-login-credit">Built by <a href="https://medialpartner.com" target="_blank" rel="noopener noreferrer">Medial Partner</a></p>
  </div>
</body>
</html>
