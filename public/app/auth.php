<?php
declare(strict_types=1);

const LOGIN_MAX_ATTEMPTS = 8;
const LOGIN_WINDOW_MINUTES = 15;

// ======================== ADMIN AUTH ========================

function admin_user(): ?array
{
    start_session();
    if (empty($_SESSION['admin_id'])) {
        return null;
    }
    static $user = false;
    if ($user === false) {
        $user = db_one('SELECT id, name, email, role FROM admin_users WHERE id = ? AND is_active = 1', [(int)$_SESSION['admin_id']]);
    }
    return $user;
}

function require_admin(): array
{
    $user = admin_user();
    if (!$user) {
        $back = $_SERVER['REQUEST_URI'] ?? '/admin/';
        redirect('/admin/login.php?next=' . rawurlencode($back));
    }
    return $user;
}

function login_too_many_attempts(): bool
{
    $n = (int)db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . LOGIN_WINDOW_MINUTES . ' MINUTE)',
        [client_ip()]
    );
    return $n >= LOGIN_MAX_ATTEMPTS;
}

function admin_attempt_login(string $email, string $password): bool
{
    $user = db_one('SELECT id, password_hash FROM admin_users WHERE email = ? AND is_active = 1', [strtolower(trim($email))]);
    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        db_query('INSERT INTO login_attempts (ip, email) VALUES (?, ?)', [client_ip(), substr($email, 0, 190)]);
        return false;
    }
    if (password_needs_rehash((string)$user['password_hash'], PASSWORD_DEFAULT)) {
        db_query('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    db_query('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
    db_query('UPDATE admin_users SET last_login_at = NOW() WHERE id = ?', [$user['id']]);
    start_session();
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$user['id'];
    return true;
}

function admin_logout(): void
{
    start_session();
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
}

function safe_next(?string $next, string $default = '/admin/'): string
{
    if (!$next || !str_starts_with($next, '/') || str_starts_with($next, '//')) {
        return $default;
    }
    return $next;
}

// ======================== CUSTOMER AUTH ========================

function current_customer(): ?array
{
    start_session();
    if (empty($_SESSION['customer_id'])) {
        return null;
    }
    static $cust = false;
    if ($cust === false) {
        $cust = db_one('SELECT id, name, email, phone, google_sub FROM customers WHERE id = ?', [(int)$_SESSION['customer_id']]);
    }
    return $cust;
}

function require_customer(): array
{
    $c = current_customer();
    if (!$c) {
        $back = $_SERVER['REQUEST_URI'] ?? '/account';
        redirect('/login?next=' . rawurlencode($back));
    }
    return $c;
}

function customer_set_session(int $customerId): void
{
    start_session();
    session_regenerate_id(true);
    $_SESSION['customer_id'] = $customerId;
    db_query('UPDATE customers SET last_login_at = NOW() WHERE id = ?', [$customerId]);
}

function customer_logout(): void
{
    start_session();
    unset($_SESSION['customer_id']);
    session_regenerate_id(true);
}

function customer_attempt_login(string $email, string $password): bool
{
    $email = strtolower(trim($email));
    $c = db_one('SELECT id, password_hash FROM customers WHERE email = ?', [$email]);
    if (!$c || empty($c['password_hash']) || !password_verify($password, (string)$c['password_hash'])) {
        db_query('INSERT INTO login_attempts (ip, email) VALUES (?, ?)', [client_ip(), substr($email, 0, 190)]);
        return false;
    }
    db_query('DELETE FROM login_attempts WHERE ip = ?', [client_ip()]);
    customer_set_session((int)$c['id']);
    return true;
}

function customer_register(string $name, string $email, string $phone, string $password): array
{
    $email = strtolower(trim($email));
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'Please enter a valid name and email address.'];
    }
    if (strlen($password) < 6) {
        return ['ok' => false, 'error' => 'Password must be at least 6 characters.'];
    }
    $existing = db_one('SELECT id, password_hash, google_sub FROM customers WHERE email = ?', [$email]);
    if ($existing) {
        if (empty($existing['password_hash']) && !empty($existing['google_sub'])) {
            // Link manual password to existing Google account
            db_query('UPDATE customers SET name = ?, phone = COALESCE(NULLIF(?, ""), phone), password_hash = ? WHERE id = ?',
                [$name, $phone, password_hash($password, PASSWORD_DEFAULT), $existing['id']]);
            customer_set_session((int)$existing['id']);
            return ['ok' => true, 'id' => (int)$existing['id']];
        }
        return ['ok' => false, 'error' => 'An account with this email already exists. Please sign in instead.'];
    }
    db_query(
        'INSERT INTO customers (name, email, phone, password_hash) VALUES (?, ?, ?, ?)',
        [$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]
    );
    $id = (int)db()->lastInsertId();
    customer_set_session($id);
    return ['ok' => true, 'id' => $id];
}

function google_auth_enabled(): bool
{
    return trim((string)config('google_client_id', '')) !== ''
        && trim((string)config('google_client_secret', '')) !== '';
}

function google_auth_url(string $next = '/account'): string
{
    start_session();
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    $_SESSION['oauth_next'] = safe_next($next, '/account');
    $params = [
        'client_id' => config('google_client_id'),
        'redirect_uri' => site_url('/auth/google/callback'),
        'response_type' => 'code',
        'scope' => 'openid email profile',
        'state' => $state,
        'prompt' => 'select_account',
    ];
    return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
}

function google_handle_callback(string $code, string $state): array
{
    start_session();
    if (!google_auth_enabled()) {
        return ['ok' => false, 'error' => 'Google Sign-In is not configured.'];
    }
    if ($state === '' || empty($_SESSION['oauth_state']) || !hash_equals($_SESSION['oauth_state'], $state)) {
        return ['ok' => false, 'error' => 'Invalid OAuth state. Please try signing in again.'];
    }
    unset($_SESSION['oauth_state']);
    $next = safe_next($_SESSION['oauth_next'] ?? '/account', '/account');
    unset($_SESSION['oauth_next']);

    // Exchange authorization code for tokens
    $ch = curl_init('https://oauth2.googleapis.com/token');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_POSTFIELDS => http_build_query([
            'code' => $code,
            'client_id' => config('google_client_id'),
            'client_secret' => config('google_client_secret'),
            'redirect_uri' => site_url('/auth/google/callback'),
            'grant_type' => 'authorization_code',
        ]),
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $tok = json_decode((string)$raw, true);
    if ($httpCode !== 200 || empty($tok['access_token'])) {
        return ['ok' => false, 'error' => 'Could not verify Google sign-in.'];
    }

    // Fetch user profile
    $ch2 = curl_init('https://www.googleapis.com/oauth2/v3/userinfo');
    curl_setopt_array($ch2, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tok['access_token']],
    ]);
    $uRaw = curl_exec($ch2);
    curl_close($ch2);
    $info = json_decode((string)$uRaw, true);
    $email = strtolower(trim((string)($info['email'] ?? '')));
    $sub = (string)($info['sub'] ?? '');
    $name = trim((string)($info['name'] ?? 'Reader'));
    if ($email === '' || $sub === '' || empty($info['email_verified'])) {
        return ['ok' => false, 'error' => 'Google account email is not verified.'];
    }

    $c = db_one('SELECT id FROM customers WHERE google_sub = ? OR email = ? LIMIT 1', [$sub, $email]);
    if ($c) {
        db_query('UPDATE customers SET google_sub = ?, name = IF(name = "", ?, name) WHERE id = ?', [$sub, $name, $c['id']]);
        $cid = (int)$c['id'];
    } else {
        db_query('INSERT INTO customers (name, email, google_sub) VALUES (?, ?, ?)', [$name, $email, $sub]);
        $cid = (int)db()->lastInsertId();
    }
    customer_set_session($cid);
    return ['ok' => true, 'next' => $next];
}

function customer_addresses(int $customerId): array
{
    return db_all('SELECT * FROM customer_addresses WHERE customer_id = ? ORDER BY is_default DESC, id DESC', [$customerId]);
}
