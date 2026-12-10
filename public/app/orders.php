<?php
declare(strict_types=1);

const ORDER_STATUS_LABELS = [
    'new' => 'New Order',
    'awaiting_payment' => 'Awaiting Payment',
    'paid' => 'Paid',
    'shipped' => 'Shipped',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];

const PAYMENT_STATUS_LABELS = [
    'unpaid' => 'Unpaid',
    'pending' => 'Pending',
    'paid' => 'Paid',
    'refunded' => 'Refunded',
    'expired' => 'Expired',
];

function order_status_label(string $status): string
{
    return ORDER_STATUS_LABELS[$status] ?? ucfirst($status);
}

function order_by_id(int $id): ?array
{
    return db_one('SELECT * FROM orders WHERE id = ?', [$id]);
}

function order_by_code(string $code): ?array
{
    return db_one('SELECT * FROM orders WHERE order_code = ?', [$code]);
}

function order_items(int $orderId): array
{
    return db_all('SELECT * FROM order_items WHERE order_id = ? ORDER BY id', [$orderId]);
}

function generate_order_code(): string
{
    $prefix = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)setting('order_code_prefix', 'NNK')) ?: 'NNK');
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    do {
        $rand = '';
        for ($i = 0; $i < 4; $i++) {
            $rand .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        $code = $prefix . '-' . date('ym') . '-' . $rand;
    } while (db_value('SELECT 1 FROM orders WHERE order_code = ?', [$code]));
    return $code;
}

function order_money(array $order): array
{
    $paid = (int)db_value(
        "SELECT COALESCE(SUM(CASE WHEN direction='refund' THEN -amount ELSE amount END), 0) FROM payments WHERE order_id = ?",
        [$order['id']]
    );
    $total = (int)$order['total'];
    return [
        'subtotal' => (int)$order['subtotal'],
        'shipping_cost' => $order['shipping_cost'] === null ? null : (int)$order['shipping_cost'],
        'discount' => (int)$order['discount'],
        'total' => $total,
        'paid' => $paid,
        'balance' => max(0, $total - $paid),
        'shipping_pending' => $order['shipping_cost'] === null,
    ];
}

function order_recalc_total(int $orderId): void
{
    db_query(
        'UPDATE orders
         SET subtotal = COALESCE((SELECT SUM(line_total) FROM order_items WHERE order_id = ?), 0),
             total_weight_grams = COALESCE((SELECT SUM(weight_grams * qty) FROM order_items WHERE order_id = ?), 0)
         WHERE id = ?',
        [$orderId, $orderId, $orderId]
    );
    db_query(
        'UPDATE orders SET total = GREATEST(0, CAST(subtotal AS SIGNED) + COALESCE(shipping_cost, 0) - CAST(discount AS SIGNED)) WHERE id = ?',
        [$orderId]
    );
}

function order_set_status(array $order, string $to, ?int $adminId, ?string $note = null): void
{
    if (!isset(ORDER_STATUS_LABELS[$to]) || $order['status'] === $to) {
        return;
    }
    $extra = '';
    if ($to === 'paid' && empty($order['paid_at'])) {
        $extra .= ", paid_at = NOW(), payment_status = 'paid'";
    } elseif ($to === 'shipped' && empty($order['shipped_at'])) {
        $extra .= ', shipped_at = NOW()';
    } elseif ($to === 'cancelled') {
        $extra .= ', cancelled_at = NOW()';
        // Restore stock if cancelling from non-cancelled state
        foreach (order_items((int)$order['id']) as $it) {
            if (!empty($it['product_id'])) {
                db_query('UPDATE products SET stock_qty = stock_qty + ? WHERE id = ?', [(int)$it['qty'], (int)$it['product_id']]);
            }
        }
    } elseif ($order['status'] === 'cancelled') {
        // Re-opening a cancelled order: re-deduct stock
        foreach (order_items((int)$order['id']) as $it) {
            if (!empty($it['product_id'])) {
                db_query('UPDATE products SET stock_qty = GREATEST(0, stock_qty - ?) WHERE id = ?', [(int)$it['qty'], (int)$it['product_id']]);
            }
        }
    }

    db_query("UPDATE orders SET status = ?$extra WHERE id = ?", [$to, $order['id']]);
    db_query(
        'INSERT INTO order_status_log (order_id, from_status, to_status, note, admin_id) VALUES (?, ?, ?, ?, ?)',
        [$order['id'], $order['status'], $to, $note ?: null, $adminId]
    );
}

function order_create_from_cart(array $c, ?int $customerId = null): array
{
    $raw = cart_raw();
    if (!$raw) {
        return ['ok' => false, 'error' => 'Your cart is empty.', 'order_id' => null, 'code' => null, 'token' => null];
    }

    $pdo = db();
    $pdo->beginTransaction();
    try {
        $ids = array_map('intval', array_keys($raw));
        $in = implode(',', array_fill(0, count($ids), '?'));
        $locked = [];
        foreach (db_all("SELECT * FROM products WHERE id IN ($in) FOR UPDATE", $ids) as $p) {
            $locked[(int)$p['id']] = $p;
        }

        $lines = [];
        $subtotal = 0;
        $totalWeight = 0;
        foreach ($raw as $pid => $qty) {
            $pid = (int)$pid;
            $qty = (int)$qty;
            if ($qty <= 0) {
                continue;
            }
            $p = $locked[$pid] ?? null;
            if (!$p || (int)$p['is_visible'] !== 1) {
                throw new DomainException('One of the books in your cart is no longer available.');
            }
            if ((int)$p['stock_qty'] < $qty) {
                throw new DomainException('Not enough stock for "' . $p['name'] . '" (only ' . (int)$p['stock_qty'] . ' left).');
            }
            $unit = active_price($p);
            $weight = (int)$p['weight_grams'] ?: 350;
            $lineTotal = $unit * $qty;
            $subtotal += $lineTotal;
            $totalWeight += $weight * $qty;
            $lines[] = [
                'product_id' => $pid,
                'product_name' => $p['name'],
                'sku' => $p['sku'],
                'qty' => $qty,
                'unit_price' => $unit,
                'weight_grams' => $weight,
                'line_total' => $lineTotal,
            ];
        }
        if (!$lines) {
            throw new DomainException('Your cart is empty.');
        }

        $code = generate_order_code();
        $token = bin2hex(random_bytes(16));

        db_query(
            'INSERT INTO orders (order_code, access_token, customer_id, status, payment_status, customer_name, customer_email, customer_phone,
                shipping_address, shipping_district, shipping_city, shipping_province, shipping_postal_code,
                total_weight_grams, shipping_cost, subtotal, discount, total, customer_notes, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, ?, 0, ?, ?, ?)',
            [
                $code,
                $token,
                $customerId,
                'new',
                'unpaid',
                $c['name'],
                $c['email'],
                $c['phone'],
                $c['address'],
                $c['district'],
                $c['city'],
                $c['province'],
                $c['postal_code'],
                $totalWeight,
                $subtotal,
                $subtotal,
                $c['notes'] ?: null,
                client_ip(),
            ]
        );
        $orderId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare(
            'INSERT INTO order_items (order_id, product_id, product_name, sku, qty, unit_price, weight_grams, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $updStock = $pdo->prepare('UPDATE products SET stock_qty = stock_qty - ? WHERE id = ?');
        foreach ($lines as $ln) {
            $insItem->execute([
                $orderId, $ln['product_id'], $ln['product_name'], $ln['sku'],
                $ln['qty'], $ln['unit_price'], $ln['weight_grams'], $ln['line_total'],
            ]);
            $updStock->execute([$ln['qty'], $ln['product_id']]);
        }

        db_query(
            'INSERT INTO order_status_log (order_id, from_status, to_status, note) VALUES (?, NULL, ?, ?)',
            [$orderId, 'new', 'Order submitted by customer']
        );

        $pdo->commit();
        cart_clear();
        return ['ok' => true, 'error' => null, 'order_id' => $orderId, 'code' => $code, 'token' => $token];
    } catch (DomainException $ex) {
        $pdo->rollBack();
        return ['ok' => false, 'error' => $ex->getMessage(), 'order_id' => null, 'code' => null, 'token' => null];
    } catch (Throwable $ex) {
        $pdo->rollBack();
        error_log('Order create failed: ' . $ex->getMessage());
        return ['ok' => false, 'error' => 'Could not submit your order. Please try again.', 'order_id' => null, 'code' => null, 'token' => null];
    }
}
