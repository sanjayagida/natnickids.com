<?php
require dirname(__DIR__) . '/app/bootstrap.php';
require APP_DIR . '/views/admin/layout.php';
$me = require_admin();

if (is_post()) {
    verify_csrf();
    $act = post_str('action', 30);

    if ($act === 'save_store') {
        $keys = ['site_name', 'site_tagline', 'announcement_bar', 'hero_title', 'hero_subtitle',
                 'store_email', 'admin_email', 'store_phone', 'store_whatsapp', 'store_instagram', 'store_address', 'bank_instructions'];
        foreach ($keys as $k) {
            set_setting($k, post_str($k, 4000));
        }
        flash('ok', 'Store settings updated.');
    } elseif ($act === 'test_email') {
        $to = post_str('test_to', 190);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            flash('err', 'Please enter a valid recipient email.');
        } else {
            $ok = send_mail($to, 'Natnickids Email Test', '<p>This is a test email from Natnickids Admin at ' . e(site_url('/')) . '.</p>');
            flash($ok ? 'ok' : 'err', $ok ? "Test email sent to $to (locally saved to storage/logs/mail/ if SMTP is blank)." : ('Email failed: ' . ($GLOBALS['mail_last_error'] ?? 'unknown')));
        }
    } elseif ($act === 'change_password') {
        $cur = (string)($_POST['current_password'] ?? '');
        $new = (string)($_POST['new_password'] ?? '');
        $row = db_one('SELECT password_hash FROM admin_users WHERE id = ?', [$me['id']]);
        if (!$row || !password_verify($cur, (string)$row['password_hash'])) {
            flash('err', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('err', 'New password must be at least 8 characters.');
        } else {
            db_query('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $me['id']]);
            flash('ok', 'Password updated.');
        }
    } elseif ($act === 'add_admin' && $me['role'] === 'master') {
        $name = post_str('name', 100);
        $email = strtolower(post_str('email', 190));
        $pass = (string)($_POST['password'] ?? '');
        $role = post_str('role', 16) === 'master' ? 'master' : 'admin';
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8) {
            flash('err', 'Provide name, valid email, and password (min 8 chars).');
        } else {
            try {
                db_query('INSERT INTO admin_users (name, email, role, password_hash) VALUES (?, ?, ?, ?)',
                    [$name, $email, $role, password_hash($pass, PASSWORD_DEFAULT)]);
                flash('ok', "Admin user $email added as $role.");
            } catch (Throwable) {
                flash('err', 'Email already exists.');
            }
        }
    } elseif ($act === 'set_admin_role' && $me['role'] === 'master') {
        $targetId = (int)($_POST['admin_id'] ?? 0);
        $newRole = post_str('role', 16);
        if (!in_array($newRole, ['master', 'admin'], true)) {
            flash('err', 'Invalid role.');
        } else {
            $target = db_one('SELECT id, email, role FROM admin_users WHERE id = ?', [$targetId]);
            if (!$target) {
                flash('err', 'Admin account not found.');
            } elseif ($target['role'] === 'master' && $newRole !== 'master') {
                $masterCount = (int)db_value("SELECT COUNT(*) FROM admin_users WHERE role = 'master' AND is_active = 1");
                if ($masterCount <= 1) {
                    flash('err', 'At least one master admin is required.');
                } else {
                    db_query('UPDATE admin_users SET role = ? WHERE id = ?', [$newRole, $targetId]);
                    flash('ok', "Updated {$target['email']} role to $newRole.");
                }
            } else {
                db_query('UPDATE admin_users SET role = ? WHERE id = ?', [$newRole, $targetId]);
                flash('ok', "Updated {$target['email']} role to $newRole.");
            }
        }
    } elseif ($act === 'delete_admin' && $me['role'] === 'master') {
        $targetId = (int)($_POST['admin_id'] ?? 0);
        $target = db_one('SELECT id, email, role FROM admin_users WHERE id = ?', [$targetId]);
        if (!$target) {
            flash('err', 'Admin account not found.');
        } elseif ($targetId === (int)$me['id']) {
            flash('err', 'You cannot delete your own account.');
        } elseif ($target['role'] === 'master' && (int)db_value("SELECT COUNT(*) FROM admin_users WHERE role = 'master' AND is_active = 1") <= 1) {
            flash('err', 'At least one master admin is required.');
        } else {
            db_query('DELETE FROM admin_users WHERE id = ?', [$targetId]);
            flash('ok', "Removed admin user {$target['email']}.");
        }
    }
    redirect('/admin/settings.php');
}

$admins = db_all('SELECT id, name, email, role, is_active, last_login_at FROM admin_users ORDER BY id ASC');
$masterCount = 0;
foreach ($admins as $adm) {
    if ($adm['role'] === 'master' && (int)$adm['is_active'] === 1) {
        $masterCount++;
    }
}
ob_start(); ?>
<div class="topbar"><h1>Settings</h1></div>

<div class="split">
  <form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="save_store">
    <h2 style="margin-top:0;font-size:1.1rem;">Storefront &amp; Contact Settings</h2>
    <div class="grid-2">
      <div class="field"><label>Store Name</label><input class="input" type="text" name="site_name" value="<?= e(setting('site_name')) ?>"></div>
      <div class="field"><label>Tagline</label><input class="input" type="text" name="site_tagline" value="<?= e(setting('site_tagline')) ?>"></div>
    </div>
    <div class="field"><label>Top Announcement Bar</label><input class="input" type="text" name="announcement_bar" value="<?= e(setting('announcement_bar')) ?>"></div>
    <div class="field"><label>Homepage Hero Title</label><input class="input" type="text" name="hero_title" value="<?= e(setting('hero_title')) ?>"></div>
    <div class="field"><label>Homepage Hero Subtitle</label><textarea name="hero_subtitle" rows="2"><?= e(setting('hero_subtitle')) ?></textarea></div>
    <div class="grid-2">
      <div class="field"><label>Public Store Email</label><input class="input" type="email" name="store_email" value="<?= e(setting('store_email')) ?>"></div>
      <div class="field"><label>Order Notification Email</label><input class="input" type="email" name="admin_email" value="<?= e(setting('admin_email')) ?>"></div>
    </div>
    <div class="grid-3">
      <div class="field"><label>Phone Display</label><input class="input" type="text" name="store_phone" value="<?= e(setting('store_phone')) ?>"></div>
      <div class="field"><label>WhatsApp Number (62...)</label><input class="input" type="text" name="store_whatsapp" value="<?= e(setting('store_whatsapp')) ?>"></div>
      <div class="field"><label>Instagram</label><input class="input" type="text" name="store_instagram" value="<?= e(setting('store_instagram')) ?>"></div>
    </div>
    <div class="field"><label>Store Address</label><textarea name="store_address" rows="2"><?= e(setting('store_address')) ?></textarea></div>
    <div class="field"><label>Bank Transfer Instructions (shown in Invoice Email &amp; Order Page)</label><textarea name="bank_instructions" rows="5"><?= e(setting('bank_instructions')) ?></textarea></div>
    <button class="btn" type="submit">Save Store Settings</button>
  </form>

  <div>
    <form method="post" class="card">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="test_email">
      <h3 style="margin-top:0;">Test Outgoing Email</h3>
      <div class="field"><label>Send Test To</label><input class="input" type="email" name="test_to" value="<?= e(setting('admin_email')) ?>" required></div>
      <button class="btn btn-ghost" type="submit">Send Test Email</button>
    </form>

    <form method="post" class="card">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="change_password">
      <h3 style="margin-top:0;">Change Your Password</h3>
      <div class="field"><label>Current Password</label><input class="input" type="password" name="current_password" required></div>
      <div class="field"><label>New Password (min 8 chars)</label><input class="input" type="password" name="new_password" minlength="8" required></div>
      <button class="btn" type="submit">Update Password</button>
    </form>

    <div class="card">
      <h3 style="margin-top:0;">Admin Accounts</h3>
      <div class="table-wrap" style="margin-bottom:14px;">
        <table class="tbl">
          <thead>
            <tr>
              <th>Account</th>
              <th>Role</th>
              <?php if ($me['role'] === 'master'): ?><th>Actions</th><?php endif; ?>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($admins as $a):
              $isSelf = (int)$a['id'] === (int)$me['id'];
              $isMaster = $a['role'] === 'master';
            ?>
              <tr>
                <td>
                  <strong><?= e($a['name']) ?></strong><?php if ($isSelf): ?> <span class="muted small">(you)</span><?php endif; ?>
                  <div class="small muted"><?= e($a['email']) ?></div>
                </td>
                <td>
                  <span class="badge <?= $isMaster ? 'badge-paid' : '' ?>"><?= e($a['role']) ?></span>
                </td>
                <?php if ($me['role'] === 'master'): ?>
                  <td>
                    <div class="admin-actions">
                      <?php if (!$isMaster): ?>
                        <form method="post" onsubmit="return confirm(<?= e(json_encode('Promote ' . $a['email'] . ' to master admin?')) ?>);">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="set_admin_role">
                          <input type="hidden" name="admin_id" value="<?= (int)$a['id'] ?>">
                          <input type="hidden" name="role" value="master">
                          <button class="btn btn-ghost btn-xs" type="submit">Make Master</button>
                        </form>
                      <?php elseif ($masterCount > 1): ?>
                        <form method="post" onsubmit="return confirm(<?= e(json_encode('Change ' . $a['email'] . ' from master to regular admin?')) ?>);">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="set_admin_role">
                          <input type="hidden" name="admin_id" value="<?= (int)$a['id'] ?>">
                          <input type="hidden" name="role" value="admin">
                          <button class="btn btn-ghost btn-xs" type="submit">Set Admin</button>
                        </form>
                      <?php endif; ?>
                      <?php if (!$isSelf && (!$isMaster || $masterCount > 1)): ?>
                        <form method="post" onsubmit="return confirm(<?= e(json_encode('Remove admin account ' . $a['email'] . '? This cannot be undone.')) ?>);">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete_admin">
                          <input type="hidden" name="admin_id" value="<?= (int)$a['id'] ?>">
                          <button class="btn btn-danger-ghost btn-xs" type="submit">Remove</button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if ($me['role'] === 'master'): ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="add_admin">
          <div class="field"><label>New Admin Name</label><input class="input" type="text" name="name" required></div>
          <div class="field"><label>Email</label><input class="input" type="email" name="email" required></div>
          <div class="grid-2">
            <div class="field"><label>Password</label><input class="input" type="password" name="password" minlength="8" required></div>
            <div class="field">
              <label>Role</label>
              <select name="role">
                <option value="admin">admin</option>
                <option value="master">master</option>
              </select>
            </div>
          </div>
          <button class="btn btn-ghost btn-sm" type="submit">Add Admin</button>
        </form>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php
admin_render('Settings', 'settings', (string)ob_get_clean());
