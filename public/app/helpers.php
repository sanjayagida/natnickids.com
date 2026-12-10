<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function site_url(string $path = ''): string
{
    $base = rtrim((string)config('site_url', ''), '/');
    if ($base === '') {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $base = $scheme . '://' . $host;
    }
    if ($path === '' || $path === '/') {
        return $base . '/';
    }
    return $base . '/' . ltrim($path, '/');
}

function url(string $path = ''): string
{
    if ($path === '' || $path === '/') {
        return '/';
    }
    return '/' . ltrim($path, '/');
}

function redirect(string $path, int $code = 302): never
{
    $target = preg_match('#^https?://#i', $path) ? $path : url($path);
    header('Location: ' . $target, true, $code);
    exit;
}

function is_staging_host(): bool
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $host = preg_replace('/:\d+$/', '', $host);
    return $host !== 'natnickids.com' && $host !== 'www.natnickids.com';
}

function idr(int|float|null $amount): string
{
    if ($amount === null) {
        return 'To be confirmed';
    }
    return 'Rp ' . number_format((float)$amount, 0, ',', '.');
}

function fmt_date(?string $date, string $format = 'j M Y'): string
{
    if (!$date) {
        return '—';
    }
    return (new DateTimeImmutable($date))->format($format);
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post_str(string $key, int $max = 2000): string
{
    $v = $_POST[$key] ?? '';
    if (!is_string($v)) {
        return '';
    }
    $v = trim($v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
}

function post_int(string $key, int $default = 0): int
{
    $v = $_POST[$key] ?? null;
    return is_numeric($v) ? (int)$v : $default;
}

function parse_money(mixed $v): ?int
{
    if (!is_string($v) && !is_int($v) && !is_float($v)) {
        return null;
    }
    $d = preg_replace('/\D/', '', (string)$v);
    return $d === '' ? null : (int)$d;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text === '' ? 'item' : substr($text, 0, 140);
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('nnk_sess');
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    start_session();
    $token = (string)($_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($token === '' || empty($_SESSION['_csrf']) || !hash_equals($_SESSION['_csrf'], $token)) {
        http_response_code(403);
        exit('Invalid security token. Please refresh the page and try again.');
    }
}

function flash(string $type, string $message): void
{
    start_session();
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    start_session();
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function client_ip(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db_all('SELECT k, v FROM settings') as $row) {
                $cache[$row['k']] = $row['v'];
            }
        } catch (Throwable) {
            return $default;
        }
    }
    return array_key_exists($key, $cache) && $cache[$key] !== null ? (string)$cache[$key] : $default;
}

function set_setting(string $key, ?string $value): void
{
    db_query('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$key, $value]);
}

function asset(string $path): string
{
    $clean = '/' . ltrim($path, '/');
    $full = PUBLIC_DIR . $clean;
    $v = is_file($full) ? (string)filemtime($full) : '1';
    return $clean . '?v=' . $v;
}

function plain_to_html(?string $text): string
{
    $text = trim((string)$text);
    if ($text === '') {
        return '';
    }
    $paras = preg_split('/\R{2,}/', $text) ?: [$text];
    $out = [];
    foreach ($paras as $p) {
        $p = trim($p);
        if ($p !== '') {
            $out[] = '<p>' . nl2br(e($p)) . '</p>';
        }
    }
    return implode("\n", $out);
}

function wa_link(string $text = ''): string
{
    $num = preg_replace('/\D/', '', (string)setting('store_whatsapp', '6281378561440'));
    return 'https://wa.me/' . $num . ($text !== '' ? '?text=' . rawurlencode($text) : '');
}
