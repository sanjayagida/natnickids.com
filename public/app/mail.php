<?php
declare(strict_types=1);

/**
 * Lightweight transactional email sender (SMTP via TLS/SSL socket, PHP mail() fallback,
 * or local HTML log in storage/logs/mail/ when mail.host is empty).
 */
function send_mail(string $to, string $subject, string $html, ?string $text = null, ?int $orderId = null, ?string $replyTo = null): bool
{
    $cfg = config('mail', []);
    $error = null;
    $smtpErr = null;
    $fromEmail = (string)($cfg['from_email'] ?? setting('store_email', 'info@natnickids.com'));
    $fromName  = (string)($cfg['from_name'] ?? setting('site_name', 'Natnickids'));

    try {
        if (empty($cfg['host'])) {
            $dir = STORAGE_DIR . '/logs/mail';
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $file = $dir . '/' . date('Ymd-His') . '-' . substr(md5($to . $subject . microtime()), 0, 6) . '.html';
            file_put_contents($file, "<!-- To: $to | Subject: " . htmlspecialchars($subject) . " -->\n" . $html);
        } else {
            $transport = (string)($cfg['transport'] ?? 'auto');
            $useSmtp = $transport === 'smtp' || ($transport === 'auto' && !empty($cfg['password']));
            $smtpErr = null;
            if ($useSmtp) {
                try {
                    smtp_send($cfg, $fromEmail, $fromName, $to, $subject, $html, $text, $replyTo);
                } catch (Throwable $ex) {
                    $smtpErr = $ex->getMessage();
                    if ($transport === 'smtp') {
                        throw $ex;
                    }
                }
            }
            if (!$useSmtp || $smtpErr !== null) {
                $boundary = 'bnd_' . bin2hex(random_bytes(8));
                $plain = $text ?? trim(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</tr>'], "\n", $html)));
                $headers = [
                    'MIME-Version: 1.0',
                    'From: ' . mail_encode_addr($fromEmail, $fromName),
                    'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
                ];
                if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
                    $headers[] = 'Reply-To: ' . $replyTo;
                }
                $body = "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                    . chunk_split(base64_encode($plain))
                    . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
                    . chunk_split(base64_encode($html))
                    . "--$boundary--\r\n";
                if (!@mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $headers), '-f' . $fromEmail)) {
                    throw new RuntimeException(($smtpErr ? "SMTP: $smtpErr | " : '') . 'PHP mail() failed.');
                }
            }
        }
    } catch (Throwable $ex) {
        $error = $ex->getMessage();
        $GLOBALS['mail_last_error'] = $error;
        error_log('Mail error to ' . $to . ': ' . $error);
    }
    $warning = null;
    if ($error === null && !empty($smtpErr)) {
        // Delivered only via PHP mail() fallback (unsigned, often spam-foldered): keep the SMTP reason visible.
        $warning = 'SMTP failed, sent via PHP mail() fallback: ' . $smtpErr;
        $GLOBALS['mail_last_warning'] = $warning;
        error_log('Mail warning to ' . $to . ': ' . $warning);
    }

    try {
        db_query(
            'INSERT INTO email_log (order_id, to_email, subject, status, error) VALUES (?, ?, ?, ?, ?)',
            [$orderId, $to, substr($subject, 0, 255), $error ? 'failed' : 'sent', $error ?? $warning]
        );
    } catch (Throwable) {
    }
    return $error === null;
}

function mail_encode_addr(string $email, string $name = ''): string
{
    if ($name === '') {
        return $email;
    }
    return '=?UTF-8?B?' . base64_encode($name) . '?= <' . $email . '>';
}

function smtp_send(array $cfg, string $fromEmail, string $fromName, string $to, string $subject, string $html, ?string $text, ?string $replyTo): void
{
    $host = (string)$cfg['host'];
    $port = (int)($cfg['port'] ?? 465);
    $enc  = strtolower((string)($cfg['encryption'] ?? 'ssl'));
    $target = ($enc === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $sock = @stream_socket_client($target, $errno, $errstr, 12);
    if (!$sock) {
        throw new RuntimeException("Connect failed: $errstr ($errno)");
    }
    stream_set_timeout($sock, 12);
    $read = function () use ($sock): string {
        $resp = '';
        while (($line = fgets($sock, 512)) !== false) {
            $resp .= $line;
            if (strlen($line) >= 4 && $line[3] === ' ') {
                break;
            }
        }
        return $resp;
    };
    $cmd = function (string $c, int|array $expect) use ($sock, $read): string {
        fwrite($sock, $c . "\r\n");
        $r = $read();
        $code = (int)substr($r, 0, 3);
        $ok = is_array($expect) ? in_array($code, $expect, true) : $code === $expect;
        if (!$ok) {
            throw new RuntimeException("SMTP error ($c): " . trim($r));
        }
        return $r;
    };

    try {
        $greet = $read();
        if ((int)substr($greet, 0, 3) !== 220) {
            throw new RuntimeException('SMTP greeting failed: ' . trim($greet));
        }
        $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost') ?: 'localhost';
        $cmd('EHLO ' . $ehloHost, 250);
        if ($enc === 'tls') {
            $cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new RuntimeException('STARTTLS handshake failed.');
            }
            $cmd('EHLO ' . $ehloHost, 250);
        }
        if (!empty($cfg['username'])) {
            $cmd('AUTH LOGIN', 334);
            $cmd(base64_encode((string)$cfg['username']), 334);
            $cmd(base64_encode((string)$cfg['password']), 235);
        }
        // Envelope sender must be the authenticated mailbox (Hostinger rejects others with 553).
        $envelope = filter_var((string)($cfg['username'] ?? ''), FILTER_VALIDATE_EMAIL) ? (string)$cfg['username'] : $fromEmail;
        $cmd('MAIL FROM:<' . $envelope . '>', 250);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', 354);

        $boundary = 'bnd_' . bin2hex(random_bytes(8));
        $plain = $text ?? trim(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</tr>'], "\n", $html)));
        $headers = [
            'Date: ' . date('r'),
            'From: ' . mail_encode_addr($fromEmail, $fromName),
            'To: <' . $to . '>',
            'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="' . $boundary . '"',
        ];
        if ($replyTo && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $headers[] = 'Reply-To: ' . $replyTo;
        }
        $msg = implode("\r\n", $headers) . "\r\n\r\n"
            . "--$boundary\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($plain))
            . "--$boundary\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
            . chunk_split(base64_encode($html))
            . "--$boundary--\r\n.";
        // Dot-stuffing safety
        $msg = str_replace("\r\n.", "\r\n..", $msg);
        $msg = preg_replace('/\.\.$/', '.', $msg);
        $cmd($msg, 250);
        $cmd('QUIT', 221);
    } finally {
        fclose($sock);
    }
}

function render_email(string $name, array $vars): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/views/email/' . $name . '.php';
    return (string)ob_get_clean();
}

function send_order_emails(int $orderId): void
{
    $order = order_by_id($orderId);
    if (!$order) {
        return;
    }
    $items = order_items($orderId);
    $adminEmail = setting('admin_email') ?: config('mail.from_email', 'info@natnickids.com');
    $vars = ['order' => $order, 'items' => $items];

    send_mail(
        $order['customer_email'],
        'Order Received ' . $order['order_code'] . ' – Natnickids',
        render_email('order', $vars + ['forAdmin' => false]),
        null,
        $orderId,
        $adminEmail
    );
    if ($adminEmail) {
        send_mail(
            $adminEmail,
            '[New Order] ' . $order['order_code'] . ' – ' . $order['customer_name'],
            render_email('order', $vars + ['forAdmin' => true]),
            null,
            $orderId,
            $order['customer_email']
        );
    }
}

function send_invoice_email(int $orderId, string $message = ''): bool
{
    $order = order_by_id($orderId);
    if (!$order) {
        return false;
    }
    return send_mail(
        $order['customer_email'],
        'Shipping & Payment Details for ' . $order['order_code'] . ' – Natnickids',
        render_email('invoice', ['order' => $order, 'items' => order_items($orderId), 'message' => $message]),
        null,
        $orderId,
        (string)setting('admin_email')
    );
}

function send_shipped_email(int $orderId): bool
{
    $order = order_by_id($orderId);
    if (!$order) {
        return false;
    }
    return send_mail(
        $order['customer_email'],
        'Your Books Are on the Way! ' . $order['order_code'] . ' – Natnickids',
        render_email('shipped', ['order' => $order, 'items' => order_items($orderId)]),
        null,
        $orderId,
        (string)setting('admin_email')
    );
}

function send_message_email(int $orderId, string $body, bool $toCustomer): bool
{
    $o = order_by_id($orderId);
    if (!$o) {
        return false;
    }
    $vars = ['order' => $o, 'body' => $body, 'toCustomer' => $toCustomer];
    if ($toCustomer) {
        return send_mail(
            $o['customer_email'],
            'Update on your order ' . $o['order_code'] . ' – Natnickids',
            render_email('message', $vars),
            $body,
            $orderId,
            (string)setting('admin_email')
        );
    }
    $admin = (string)(setting('admin_email') ?: config('mail.from_email', 'info@natnickids.com'));
    return send_mail(
        $admin,
        '[Customer Message] ' . $o['order_code'] . ' – ' . $o['customer_name'],
        render_email('message', $vars),
        $body,
        $orderId,
        $o['customer_email']
    );
}
