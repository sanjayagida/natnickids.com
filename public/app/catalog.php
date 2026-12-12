<?php
declare(strict_types=1);

function active_price(array $p): int
{
    $sale = $p['sale_price'] ?? null;
    if ($sale !== null && (int)$sale > 0 && (int)$sale < (int)$p['price']) {
        return (int)$sale;
    }
    return (int)$p['price'];
}

function categories_with_counts(): array
{
    return db_all(
        'SELECT c.*, COUNT(DISTINCT p.id) AS book_count
         FROM categories c
         LEFT JOIN product_categories pc ON pc.category_id = c.id
         LEFT JOIN products p ON p.id = pc.product_id AND p.is_visible = 1
         WHERE c.is_visible = 1
         GROUP BY c.id
         ORDER BY c.sort_order, c.name'
    );
}

function product_covers_map(array $productIds): array
{
    if (!$productIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($productIds), '?'));
    $rows = db_all(
        "SELECT pi.product_id, i.*
         FROM product_images pi
         JOIN images i ON i.id = pi.image_id
         WHERE pi.product_id IN ($in)
         ORDER BY pi.sort_order, i.id",
        array_values($productIds)
    );
    $out = [];
    foreach ($rows as $r) {
        $pid = (int)$r['product_id'];
        if (!isset($out[$pid])) {
            $out[$pid] = $r;
        }
    }
    return $out;
}

function product_images_all(int $productId): array
{
    return db_all(
        'SELECT i.*, pi.sort_order
         FROM product_images pi
         JOIN images i ON i.id = pi.image_id
         WHERE pi.product_id = ?
         ORDER BY pi.sort_order, i.id',
        [$productId]
    );
}

function product_categories_list(int $productId): array
{
    return db_all(
        'SELECT c.* FROM categories c
         JOIN product_categories pc ON pc.category_id = c.id
         WHERE pc.product_id = ? ORDER BY c.sort_order, c.name',
        [$productId]
    );
}

function attach_covers(array $products): array
{
    $ids = array_map(fn($p) => (int)$p['id'], $products);
    $covers = product_covers_map($ids);
    foreach ($products as &$p) {
        $p['cover'] = $covers[(int)$p['id']] ?? null;
    }
    return $products;
}

function distinct_age_ranges(): array
{
    $rows = db_all("SELECT DISTINCT age_range FROM products WHERE is_visible = 1 AND age_range <> '' ORDER BY age_range");
    return array_column($rows, 'age_range');
}

function distinct_formats(): array
{
    $rows = db_all("SELECT DISTINCT format FROM products WHERE is_visible = 1 AND format <> '' ORDER BY format");
    return array_column($rows, 'format');
}

function query_books(array $filters = [], int $limit = 24, int $offset = 0): array
{
    $where = ['p.is_visible = 1'];
    $params = [];
    $join = '';

    if (!empty($filters['category'])) {
        $join .= ' JOIN product_categories pc ON pc.product_id = p.id JOIN categories c ON c.id = pc.category_id ';
        $where[] = 'c.slug = ?';
        $params[] = $filters['category'];
    }
    if (!empty($filters['age'])) {
        $where[] = 'p.age_range = ?';
        $params[] = $filters['age'];
    }
    if (!empty($filters['format'])) {
        $where[] = 'p.format = ?';
        $params[] = $filters['format'];
    }
    if (!empty($filters['q'])) {
        $q = '%' . $filters['q'] . '%';
        $where[] = '(p.name LIKE ? OR p.author LIKE ? OR p.publisher LIKE ? OR p.isbn LIKE ?)';
        array_push($params, $q, $q, $q, $q);
    }
    if (!empty($filters['in_stock'])) {
        $where[] = 'p.stock_qty > 0';
    }
    if (!empty($filters['featured'])) {
        $where[] = 'p.is_featured = 1';
    }

    $orderBy = match ($filters['sort'] ?? '') {
        'price_asc'  => 'COALESCE(NULLIF(p.sale_price, 0), p.price) ASC, p.id DESC',
        'price_desc' => 'COALESCE(NULLIF(p.sale_price, 0), p.price) DESC, p.id DESC',
        'newest'     => 'p.id DESC',
        default      => 'p.is_featured DESC, (p.stock_qty > 0) DESC, p.sort_order ASC, p.id DESC',
    };

    $whereSql = implode(' AND ', $where);
    $total = (int)db_value("SELECT COUNT(DISTINCT p.id) FROM products p $join WHERE $whereSql", $params);

    $sql = "SELECT DISTINCT p.* FROM products p $join WHERE $whereSql ORDER BY $orderBy LIMIT $limit OFFSET $offset";
    $rows = attach_covers(db_all($sql, $params));

    return ['items' => $rows, 'total' => $total];
}

function hero_showcase_books(): array
{
    $mode = (string)setting('hero_books_mode', 'newest');
    $picked = [];
    $usedIds = [];

    if ($mode === 'manual') {
        $ids = [];
        for ($i = 1; $i <= 4; $i++) {
            $id = (int)setting('hero_book_' . $i, '0');
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        if ($ids) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $rows = attach_covers(db_all("SELECT * FROM products WHERE is_visible = 1 AND id IN ($in)", $ids));
            $byId = [];
            foreach ($rows as $r) {
                $byId[(int)$r['id']] = $r;
            }
            foreach ($ids as $id) {
                if (isset($byId[$id])) {
                    $picked[] = $byId[$id];
                    $usedIds[] = $id;
                }
            }
        }
    } elseif ($mode === 'featured') {
        $rows = query_books(['featured' => 1, 'in_stock' => 1, 'sort' => 'newest'], 4, 0)['items'];
        foreach ($rows as $r) {
            $picked[] = $r;
            $usedIds[] = (int)$r['id'];
        }
    }

    if (count($picked) < 4) {
        $latest = query_books(['in_stock' => 1, 'sort' => 'newest'], 8, 0)['items'];
        foreach ($latest as $r) {
            if (count($picked) >= 4) {
                break;
            }
            if (!in_array((int)$r['id'], $usedIds, true)) {
                $picked[] = $r;
                $usedIds[] = (int)$r['id'];
            }
        }
    }

    if (count($picked) < 4) {
        $latestAny = query_books(['sort' => 'newest'], 8, 0)['items'];
        foreach ($latestAny as $r) {
            if (count($picked) >= 4) {
                break;
            }
            if (!in_array((int)$r['id'], $usedIds, true)) {
                $picked[] = $r;
                $usedIds[] = (int)$r['id'];
            }
        }
    }

    return array_slice($picked, 0, 4);
}

function post_images_map(array $postIds): array
{
    if (!$postIds) {
        return [];
    }
    $in = implode(',', array_fill(0, count($postIds), '?'));
    $rows = db_all(
        "SELECT poi.post_id, i.*
         FROM post_images poi
         JOIN images i ON i.id = poi.image_id
         WHERE poi.post_id IN ($in)
         ORDER BY poi.sort_order, i.id",
        array_values($postIds)
    );
    $out = [];
    foreach ($rows as $r) {
        $out[(int)$r['post_id']][] = $r;
    }
    return $out;
}
