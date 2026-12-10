<?php
declare(strict_types=1);

function cart_raw(): array
{
    start_session();
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int
{
    $sum = 0;
    foreach (cart_raw() as $qty) {
        $sum += (int)$qty;
    }
    return $sum;
}

function cart_add(int $productId, int $qty = 1): array
{
    start_session();
    $p = db_one('SELECT id, name, stock_qty, is_visible FROM products WHERE id = ? AND is_visible = 1', [$productId]);
    if (!$p) {
        return ['ok' => false, 'error' => 'Book not found.'];
    }
    if ((int)$p['stock_qty'] <= 0) {
        return ['ok' => false, 'error' => 'Sorry, "' . $p['name'] . '" is currently out of stock.'];
    }
    $current = (int)($_SESSION['cart'][$productId] ?? 0);
    $newQty = min((int)$p['stock_qty'], max(1, $current + $qty));
    $_SESSION['cart'][$productId] = $newQty;
    return ['ok' => true, 'qty' => $newQty];
}

function cart_set(int $productId, int $qty): void
{
    start_session();
    if ($qty <= 0) {
        unset($_SESSION['cart'][$productId]);
        return;
    }
    $stock = (int)(db_value('SELECT stock_qty FROM products WHERE id = ? AND is_visible = 1', [$productId]) ?? 0);
    if ($stock <= 0) {
        unset($_SESSION['cart'][$productId]);
        return;
    }
    $_SESSION['cart'][$productId] = min($stock, $qty);
}

function cart_clear(): void
{
    start_session();
    unset($_SESSION['cart']);
}

function cart_detailed(): array
{
    $raw = cart_raw();
    if (!$raw) {
        return ['items' => [], 'subtotal' => 0, 'total_weight' => 0, 'count' => 0];
    }
    $ids = array_map('intval', array_keys($raw));
    $in = implode(',', array_fill(0, count($ids), '?'));
    $rows = attach_covers(db_all("SELECT * FROM products WHERE id IN ($in) AND is_visible = 1", $ids));
    $byId = [];
    foreach ($rows as $r) {
        $byId[(int)$r['id']] = $r;
    }

    $items = [];
    $subtotal = 0;
    $weight = 0;
    $count = 0;
    foreach ($raw as $pid => $qty) {
        $pid = (int)$pid;
        $qty = (int)$qty;
        $p = $byId[$pid] ?? null;
        if (!$p || (int)$p['stock_qty'] <= 0 || $qty <= 0) {
            unset($_SESSION['cart'][$pid]);
            continue;
        }
        $qty = min($qty, (int)$p['stock_qty']);
        $_SESSION['cart'][$pid] = $qty;
        $unit = active_price($p);
        $line = $unit * $qty;
        $lineWeight = ((int)$p['weight_grams'] ?: 350) * $qty;
        $subtotal += $line;
        $weight += $lineWeight;
        $count += $qty;
        $items[] = [
            'product' => $p,
            'qty' => $qty,
            'unit_price' => $unit,
            'line_total' => $line,
            'line_weight' => $lineWeight,
        ];
    }
    return ['items' => $items, 'subtotal' => $subtotal, 'total_weight' => $weight, 'count' => $count];
}
