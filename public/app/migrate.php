<?php
declare(strict_types=1);

const SCHEMA_VERSION = 3;

function migrate(PDO $pdo): void
{
    try {
        $v = (int)$pdo->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn();
    } catch (PDOException) {
        $v = 0;
    }
    if ($v >= SCHEMA_VERSION) {
        return;
    }

    $lock = (int)$pdo->query("SELECT GET_LOCK('natnickids_migrate', 30)")->fetchColumn();
    if (!$lock) {
        throw new RuntimeException('Database migration lock timeout.');
    }
    try {
        try {
            $v = (int)$pdo->query("SELECT v FROM settings WHERE k = 'schema_version'")->fetchColumn();
        } catch (PDOException) {
            $v = 0;
        }
        if ($v < 1) {
            $sql = (string)file_get_contents(APP_DIR . '/schema.sql');
            $sql = (string)preg_replace('/^--.*$/m', '', $sql);
            foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) {
                $pdo->exec($stmt);
            }
            seed_initial($pdo);
            $pdo->exec("INSERT INTO settings (k, v) VALUES ('schema_version', '1') ON DUPLICATE KEY UPDATE v = '1'");
        }
        if ($v < 2) {
            backfill_local_seed_images($pdo);
            $pdo->exec("INSERT INTO settings (k, v) VALUES ('schema_version', '2') ON DUPLICATE KEY UPDATE v = '2'");
        }
        if ($v < 3) {
            // Covers for 4 books were never localized from the old WordPress site.
            backfill_local_seed_images($pdo);
            $pdo->exec("INSERT INTO settings (k, v) VALUES ('schema_version', '3') ON DUPLICATE KEY UPDATE v = '3'");
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('natnickids_migrate')");
    }
}

function seed_initial(PDO $pdo): void
{
    // 1. Default settings
    $defaults = [
        'site_name' => 'Natnickids',
        'site_tagline' => "Curated Children's & Baby Bookstore in Bali",
        'store_email' => 'info@natnickids.com',
        'admin_email' => (string)config('admin_email', 'info@natnickids.com'),
        'store_phone' => '+62 813-7856-1440',
        'store_whatsapp' => '6281378561440',
        'store_instagram' => '@natnic_kids',
        'store_address' => 'The Royal Griya Loka Blok P No. 3, Samsam, Kerambitan, Tabanan, Bali, Indonesia',
        'order_code_prefix' => 'NNK',
        'bank_instructions' => "Bank BCA\nAccount No: (Update in Admin -> Settings)\nAccount Name: Natnickids\n\nPlease reply to your order email or WhatsApp us with your transfer receipt once paid.",
        'hero_title' => 'Bright Stories for Curious Little Minds',
        'hero_subtitle' => 'Thoughtfully curated baby board books, picture books, and early readers from our Bali bookstore to your family bookshelf.',
        'announcement_bar' => 'Ships across Indonesia from Tabanan, Bali — Personal book recommendations via WhatsApp!',
    ];
    $insSet = $pdo->prepare('INSERT IGNORE INTO settings (k, v) VALUES (?, ?)');
    foreach ($defaults as $k => $v) {
        $insSet->execute([$k, $v]);
    }

    // 2. Initial admin account from config
    $adminCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
    if ($adminCount === 0) {
        $email = strtolower(trim((string)config('admin_email', 'admin@natnickids.com')));
        $pass = (string)config('admin_password', 'ChangeMe123!');
        $insAdmin = $pdo->prepare('INSERT INTO admin_users (name, email, role, password_hash) VALUES (?, ?, ?, ?)');
        $insAdmin->execute(['Admin', $email, 'master', password_hash($pass, PASSWORD_DEFAULT)]);
    }

    // 3. Seed catalog, blog posts & pages
    $seedFile = APP_DIR . '/seed/seed.json';
    if (!is_file($seedFile)) {
        return;
    }
    $seed = json_decode((string)file_get_contents($seedFile), true);
    if (!is_array($seed)) {
        return;
    }

    $catIds = [];
    $insCat = $pdo->prepare('INSERT INTO categories (slug, name, age_range, description, sort_order) VALUES (?, ?, ?, ?, ?)');
    $insRedir = $pdo->prepare('INSERT IGNORE INTO redirects (old_path, new_path) VALUES (?, ?)');
    foreach ($seed['categories'] ?? [] as $c) {
        $insCat->execute([$c['slug'], $c['name'], $c['age'] ?? '', $c['desc'] ?? '', (int)($c['sort'] ?? 0)]);
        $catIds[$c['slug']] = (int)$pdo->lastInsertId();
        $insRedir->execute(['/product-category/' . $c['slug'], '/books?category=' . $c['slug']]);
    }

    $insImg = $pdo->prepare('INSERT INTO images (path, ext, width, height, source_url) VALUES (?, ?, ?, ?, ?)');
    $insProd = $pdo->prepare(
        'INSERT INTO products (slug, sku, name, author, illustrator, publisher, format, isbn, age_range, short_description, description, price, sale_price, stock_qty, weight_grams, is_featured, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insPC = $pdo->prepare('INSERT IGNORE INTO product_categories (product_id, category_id) VALUES (?, ?)');
    $insPI = $pdo->prepare('INSERT INTO product_images (product_id, image_id, sort_order) VALUES (?, ?, ?)');

    $prodIdsBySlug = [];
    foreach ($seed['products'] ?? [] as $idx => $p) {
        $insProd->execute([
            $p['slug'],
            $p['sku'] ?? '',
            $p['name'],
            $p['author'] ?? '',
            $p['illustrator'] ?? '',
            $p['publisher'] ?? '',
            $p['format'] ?? 'Board Book',
            $p['isbn'] ?? '',
            $p['age_range'] ?? '',
            $p['short_description'] ?? '',
            $p['description'] ?? '',
            (int)($p['price'] ?? 0),
            $p['sale_price'] !== null ? (int)$p['sale_price'] : null,
            (int)($p['stock_qty'] ?? 5),
            (int)($p['weight_grams'] ?? 350),
            (int)($p['is_featured'] ?? 0),
            ($idx + 1) * 10,
        ]);
        $pid = (int)$pdo->lastInsertId();
        $prodIdsBySlug[$p['slug']] = $pid;

        foreach ($p['categories'] ?? [] as $cs) {
            if (isset($catIds[$cs])) {
                $insPC->execute([$pid, $catIds[$cs]]);
            }
        }
        foreach ($p['images'] ?? [] as $k => $im) {
            $insImg->execute([$im['path'] ?? '', $im['ext'] ?? 'webp', (int)($im['w'] ?? 800), (int)($im['h'] ?? 800), $im['source_url'] ?? null]);
            $insPI->execute([$pid, (int)$pdo->lastInsertId(), $k]);
        }
        if (!empty($p['old_url'])) {
            $oldPath = '/' . trim((string)$p['old_url'], '/');
            $insRedir->execute([$oldPath, '/book/' . $p['slug']]);
        }
    }

    $insPost = $pdo->prepare('INSERT INTO posts (slug, title, post_date, excerpt, body) VALUES (?, ?, ?, ?, ?)');
    $insPoI = $pdo->prepare('INSERT INTO post_images (post_id, image_id, sort_order) VALUES (?, ?, ?)');
    $insPoP = $pdo->prepare('INSERT IGNORE INTO post_products (post_id, product_id, sort_order) VALUES (?, ?, ?)');
    foreach ($seed['posts'] ?? [] as $po) {
        $insPost->execute([
            $po['slug'],
            $po['title'],
            $po['post_date'] ?? date('Y-m-d'),
            $po['excerpt'] ?? '',
            $po['body'] ?? '',
        ]);
        $postId = (int)$pdo->lastInsertId();
        foreach ($po['images'] ?? [] as $k => $im) {
            $insImg->execute([$im['path'] ?? '', $im['ext'] ?? 'webp', (int)($im['w'] ?? 800), (int)($im['h'] ?? 600), $im['source_url'] ?? null]);
            $insPoI->execute([$postId, (int)$pdo->lastInsertId(), $k]);
        }
        foreach ($po['related_products'] ?? [] as $k => $ps) {
            if (isset($prodIdsBySlug[$ps])) {
                $insPoP->execute([$postId, $prodIdsBySlug[$ps], $k]);
            }
        }
        if (!empty($po['old_url'])) {
            $oldPath = '/' . trim((string)$po['old_url'], '/');
            if ($oldPath !== '/' && $oldPath !== '/blog/' . $po['slug']) {
                $insRedir->execute([$oldPath, '/blog/' . $po['slug']]);
            }
        }
    }

    $insPage = $pdo->prepare('INSERT IGNORE INTO pages (slug, title, body, meta_description) VALUES (?, ?, ?, ?)');
    foreach ($seed['pages'] ?? [] as $pg) {
        $insPage->execute([
            $pg['slug'],
            $pg['title'],
            $pg['body'],
            mb_substr(preg_replace('/\s+/', ' ', (string)$pg['body']), 0, 155),
        ]);
    }
    $insRedir->execute(['/shop', '/books']);
    $insRedir->execute(['/about-us', '/about']);
    $insRedir->execute(['/contact-us', '/contact']);
}

function backfill_local_seed_images(PDO $pdo): void
{
    $seedFile = APP_DIR . '/seed/seed.json';
    if (!is_file($seedFile)) {
        return;
    }
    $seed = json_decode((string)file_get_contents($seedFile), true);
    if (!is_array($seed)) {
        return;
    }
    $upd = $pdo->prepare("UPDATE images SET path = ?, ext = ?, width = ?, height = ? WHERE source_url = ? AND (path = '' OR path IS NULL)");
    $pdo->beginTransaction();
    try {
        foreach (array_merge($seed['products'] ?? [], $seed['posts'] ?? []) as $item) {
            foreach ($item['images'] ?? [] as $im) {
                if (!empty($im['path']) && !empty($im['source_url'])) {
                    $upd->execute([$im['path'], $im['ext'] ?? 'webp', (int)($im['w'] ?? 800), (int)($im['h'] ?? 800), $im['source_url']]);
                }
            }
        }
        $pdo->commit();
    } catch (Throwable $ex) {
        $pdo->rollBack();
        throw $ex;
    }
}
