<?php
declare(strict_types=1);

function site_render(string $view, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require APP_DIR . '/views/' . $view . '.php';
    $content = (string)ob_get_clean();
    require APP_DIR . '/views/layout.php';
}

function site_dispatch(): void
{
    $uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = '/' . trim($uriPath, '/');
    if ($path !== '/' && str_ends_with($uriPath, '/') && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $qs = !empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '';
        redirect($path . $qs, 301);
    }

    // Dynamic robots.txt: block crawlers on staging subdomains
    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=UTF-8');
        if (is_staging_host()) {
            echo "User-agent: *\nDisallow: /\n";
        } else {
            echo "User-agent: *\nAllow: /\nDisallow: /admin/\nDisallow: /cart\nDisallow: /checkout\nDisallow: /account\nDisallow: /order/\nSitemap: " . site_url('/sitemap.xml') . "\n";
        }
        return;
    }

    if ($path === '/sitemap.xml') {
        site_sitemap();
        return;
    }

    if ($path === '/') {
        site_home();
        return;
    }
    if ($path === '/books') {
        site_books();
        return;
    }
    if (preg_match('#^/book/([a-z0-9\-]+)$#i', $path, $m)) {
        site_book($m[1]);
        return;
    }
    if ($path === '/blog') {
        site_blog();
        return;
    }
    if (preg_match('#^/blog/([a-z0-9\-]+)$#i', $path, $m)) {
        site_post($m[1]);
        return;
    }
    if ($path === '/cart') {
        site_cart();
        return;
    }
    if ($path === '/checkout') {
        site_checkout();
        return;
    }
    if ($path === '/order/thank-you') {
        site_thank_you();
        return;
    }
    if (preg_match('#^/order/([A-Z0-9\-]+)$#i', $path, $m)) {
        site_order_view(strtoupper($m[1]));
        return;
    }
    if ($path === '/login') {
        site_login();
        return;
    }
    if ($path === '/register') {
        site_register();
        return;
    }
    if ($path === '/logout') {
        customer_logout();
        flash('ok', 'You have been signed out.');
        redirect('/');
    }
    if ($path === '/auth/google') {
        if (!google_auth_enabled()) {
            flash('err', 'Google Sign-In is not enabled yet.');
            redirect('/login');
        }
        header('Location: ' . google_auth_url($_GET['next'] ?? '/account'));
        exit;
    }
    if ($path === '/auth/google/callback') {
        $res = google_handle_callback((string)($_GET['code'] ?? ''), (string)($_GET['state'] ?? ''));
        if ($res['ok']) {
            flash('ok', 'Signed in with Google.');
            redirect($res['next']);
        }
        flash('err', $res['error'] ?? 'Google Sign-In failed.');
        redirect('/login');
    }
    if ($path === '/account') {
        site_account();
        return;
    }
    if ($path === '/contact') {
        site_contact();
        return;
    }

    // Static CMS pages (/about, /privacy-policy, /refund-and-returns-policy)
    $pageSlug = ltrim($path, '/');
    if (preg_match('#^[a-z0-9\-]+$#', $pageSlug)) {
        $page = db_one('SELECT * FROM pages WHERE slug = ?', [$pageSlug]);
        if ($page) {
            site_render('page', [
                'page' => $page,
                'title' => $page['title'] . ' – ' . setting('site_name', 'Natnickids'),
                'description' => $page['meta_description'] ?: setting('site_tagline'),
                'active' => $pageSlug,
            ]);
            return;
        }
    }

    // Legacy WordPress / WooCommerce redirects
    $redir = db_one('SELECT new_path FROM redirects WHERE old_path = ?', [$path]);
    if ($redir) {
        redirect($redir['new_path'], 301);
    }

    http_response_code(404);
    site_render('404', [
        'title' => 'Page Not Found – ' . setting('site_name', 'Natnickids'),
        'description' => 'The page you were looking for could not be found.',
        'active' => '',
    ]);
}

function site_home(): void
{
    $categories = categories_with_counts();
    $heroBooks = hero_showcase_books();
    $featured = query_books(['featured' => 1, 'in_stock' => 1], 8, 0)['items'];
    if (count($featured) < 8) {
        $featured = query_books(['in_stock' => 1], 8, 0)['items'];
    }
    $posts = db_all('SELECT * FROM posts WHERE is_visible = 1 ORDER BY post_date DESC, id DESC LIMIT 3');
    $postImages = post_images_map(array_column($posts, 'id'));

    site_render('home', [
        'categories' => $categories,
        'heroBooks' => $heroBooks,
        'featured' => $featured,
        'posts' => $posts,
        'postImages' => $postImages,
        'ages' => distinct_age_ranges(),
        'title' => setting('site_name', 'Natnickids') . ' – ' . setting('site_tagline', "Children's Bookstore in Bali"),
        'description' => setting('hero_subtitle'),
        'active' => 'home',
    ]);
}

function site_books(): void
{
    $filters = [
        'category' => trim((string)($_GET['category'] ?? '')),
        'age' => trim((string)($_GET['age'] ?? '')),
        'format' => trim((string)($_GET['format'] ?? '')),
        'q' => trim((string)($_GET['q'] ?? '')),
        'sort' => trim((string)($_GET['sort'] ?? '')),
        'in_stock' => !empty($_GET['in_stock']) ? 1 : 0,
    ];
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 24;
    $res = query_books($filters, $perPage, ($page - 1) * $perPage);
    $totalPages = max(1, (int)ceil($res['total'] / $perPage));
    $categories = categories_with_counts();
    $currentCat = null;
    foreach ($categories as $c) {
        if ($c['slug'] === $filters['category']) {
            $currentCat = $c;
            break;
        }
    }

    $heading = $currentCat ? $currentCat['name'] : ($filters['age'] ? 'Books for ' . $filters['age'] : 'All Children’s Books');
    site_render('books', [
        'books' => $res['items'],
        'total' => $res['total'],
        'page' => $page,
        'totalPages' => $totalPages,
        'filters' => $filters,
        'categories' => $categories,
        'currentCat' => $currentCat,
        'ages' => distinct_age_ranges(),
        'formats' => distinct_formats(),
        'heading' => $heading,
        'title' => $heading . ' – ' . setting('site_name', 'Natnickids'),
        'description' => $currentCat['description'] ?? 'Browse curated baby board books, picture books, early readers, and illustrated stories.',
        'active' => 'books',
    ]);
}

function site_book(string $slug): void
{
    $book = db_one('SELECT * FROM products WHERE slug = ? AND is_visible = 1', [$slug]);
    if (!$book) {
        http_response_code(404);
        site_render('404', ['title' => 'Book Not Found', 'description' => '', 'active' => 'books']);
        return;
    }
    $images = product_images_all((int)$book['id']);
    $cats = product_categories_list((int)$book['id']);
    $catId = $cats[0]['id'] ?? null;
    $related = [];
    if ($catId) {
        $related = attach_covers(db_all(
            'SELECT p.* FROM products p
             JOIN product_categories pc ON pc.product_id = p.id
             WHERE pc.category_id = ? AND p.id <> ? AND p.is_visible = 1
             ORDER BY (p.stock_qty > 0) DESC, p.is_featured DESC, p.id DESC LIMIT 4',
            [$catId, $book['id']]
        ));
    }

    site_render('book', [
        'book' => $book,
        'images' => $images,
        'cats' => $cats,
        'related' => $related,
        'title' => $book['name'] . ' – ' . setting('site_name', 'Natnickids'),
        'description' => $book['short_description'] ?: mb_substr(trim((string)$book['description']), 0, 155),
        'active' => 'books',
    ]);
}

function site_blog(): void
{
    $posts = db_all('SELECT * FROM posts WHERE is_visible = 1 ORDER BY post_date DESC, id DESC');
    $postImages = post_images_map(array_column($posts, 'id'));
    site_render('blog', [
        'posts' => $posts,
        'postImages' => $postImages,
        'title' => 'Book Reviews & Stories – ' . setting('site_name', 'Natnickids'),
        'description' => 'Curated children’s book reviews, reading guides, and stories from Natnickids Bali.',
        'active' => 'blog',
    ]);
}

function site_post(string $slug): void
{
    $post = db_one('SELECT * FROM posts WHERE slug = ? AND is_visible = 1', [$slug]);
    if (!$post) {
        http_response_code(404);
        site_render('404', ['title' => 'Article Not Found', 'description' => '', 'active' => 'blog']);
        return;
    }
    $images = post_images_map([(int)$post['id']])[(int)$post['id']] ?? [];
    $relatedBooks = attach_covers(db_all(
        'SELECT p.* FROM products p
         JOIN post_products pp ON pp.product_id = p.id
         WHERE pp.post_id = ? AND p.is_visible = 1
         ORDER BY pp.sort_order, p.id',
        [$post['id']]
    ));
    site_render('post', [
        'post' => $post,
        'images' => $images,
        'relatedBooks' => $relatedBooks,
        'title' => $post['title'] . ' – ' . setting('site_name', 'Natnickids'),
        'description' => $post['excerpt'] ?: mb_substr(trim((string)$post['body']), 0, 155),
        'active' => 'blog',
    ]);
}

function site_cart(): void
{
    if (is_post()) {
        verify_csrf();
        $action = post_str('action', 20);
        $pid = post_int('product_id');
        if ($action === 'add') {
            $qty = max(1, post_int('qty', 1));
            $res = cart_add($pid, $qty);
            flash($res['ok'] ? 'ok' : 'err', $res['ok'] ? 'Added to your book bag.' : $res['error']);
            $back = post_str('redirect', 200);
            redirect(safe_next($back, '/cart'));
        } elseif ($action === 'update') {
            foreach ($_POST['qty'] ?? [] as $k => $q) {
                cart_set((int)$k, max(0, (int)$q));
            }
            flash('ok', 'Your cart has been updated.');
            redirect('/cart');
        } elseif ($action === 'remove') {
            cart_set($pid, 0);
            flash('ok', 'Item removed from cart.');
            redirect('/cart');
        }
    }

    $cart = cart_detailed();
    site_render('cart', [
        'cart' => $cart,
        'title' => 'Your Cart – ' . setting('site_name', 'Natnickids'),
        'description' => 'Review your selected children’s books before checkout.',
        'active' => 'cart',
    ]);
}

function site_checkout(): void
{
    $cart = cart_detailed();
    if (!$cart['items']) {
        flash('err', 'Your cart is empty. Pick a few books first!');
        redirect('/books');
    }

    $customer = current_customer();
    $addresses = $customer ? customer_addresses((int)$customer['id']) : [];
    $errors = [];
    $form = [
        'name' => $customer['name'] ?? '',
        'email' => $customer['email'] ?? '',
        'phone' => $customer['phone'] ?? '',
        'address' => '',
        'district' => '',
        'city' => '',
        'province' => '',
        'postal_code' => '',
        'notes' => '',
        'save_address' => $customer ? '1' : '0',
        'address_label' => 'Home',
    ];
    if ($addresses) {
        $def = $addresses[0];
        $form['name'] = $def['recipient_name'];
        $form['phone'] = $def['phone'];
        $form['address'] = $def['address_line'];
        $form['district'] = $def['district'];
        $form['city'] = $def['city'];
        $form['province'] = $def['province'];
        $form['postal_code'] = $def['postal_code'];
    }

    if (is_post()) {
        verify_csrf();
        $form = [
            'name' => post_str('name', 150),
            'email' => strtolower(post_str('email', 190)),
            'phone' => post_str('phone', 50),
            'address' => post_str('address', 1000),
            'district' => post_str('district', 120),
            'city' => post_str('city', 120),
            'province' => post_str('province', 120),
            'postal_code' => post_str('postal_code', 20),
            'notes' => post_str('notes', 1000),
            'save_address' => post_str('save_address', 5),
            'address_label' => post_str('address_label', 60) ?: 'Home',
        ];

        if ($form['name'] === '') $errors[] = 'Please enter the recipient name.';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if ($form['phone'] === '') $errors[] = 'Please enter a WhatsApp or phone number.';
        if ($form['address'] === '') $errors[] = 'Please enter the full delivery street address.';
        if ($form['city'] === '' || $form['province'] === '') $errors[] = 'Please enter your city and province.';

        if (!$errors) {
            $res = order_create_from_cart($form, $customer ? (int)$customer['id'] : null);
            if ($res['ok']) {
                if ($customer && $form['save_address'] === '1') {
                    $hasAny = (int)db_value('SELECT COUNT(*) FROM customer_addresses WHERE customer_id = ?', [$customer['id']]);
                    db_query(
                        'INSERT INTO customer_addresses (customer_id, label, recipient_name, phone, address_line, district, city, province, postal_code, is_default)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [$customer['id'], $form['address_label'], $form['name'], $form['phone'], $form['address'], $form['district'], $form['city'], $form['province'], $form['postal_code'], $hasAny === 0 ? 1 : 0]
                    );
                }
                send_order_emails((int)$res['order_id']);
                redirect('/order/thank-you?code=' . rawurlencode($res['code']) . '&t=' . rawurlencode($res['token']));
            } else {
                $errors[] = $res['error'] ?? 'Could not create order.';
            }
        }
    }

    site_render('checkout', [
        'cart' => $cart,
        'customer' => $customer,
        'addresses' => $addresses,
        'form' => $form,
        'errors' => $errors,
        'title' => 'Checkout – ' . setting('site_name', 'Natnickids'),
        'description' => 'Submit your book order. Shipping & payment details will be sent to your email.',
        'active' => 'cart',
    ]);
}

function site_thank_you(): void
{
    $code = strtoupper(trim((string)($_GET['code'] ?? '')));
    $token = trim((string)($_GET['t'] ?? ''));
    $order = $code ? order_by_code($code) : null;
    if (!$order || !hash_equals((string)$order['access_token'], $token)) {
        redirect('/');
    }
    site_render('thank-you', [
        'order' => $order,
        'items' => order_items((int)$order['id']),
        'title' => 'Order Received ' . $order['order_code'] . ' – ' . setting('site_name', 'Natnickids'),
        'description' => 'Thank you for your order with Natnickids.',
        'active' => '',
    ]);
}

function site_order_view(string $code): void
{
    $token = trim((string)($_GET['t'] ?? ''));
    $order = order_by_code($code);
    $customer = current_customer();
    $allowed = $order && (
        ($token !== '' && hash_equals((string)$order['access_token'], $token))
        || ($customer && (int)$order['customer_id'] === (int)$customer['id'])
    );
    if (!$allowed) {
        http_response_code(404);
        site_render('404', ['title' => 'Order Not Found', 'description' => '', 'active' => '']);
        return;
    }

    if (is_post()) {
        verify_csrf();
        $msg = post_str('message', 2000);
        if ($msg !== '') {
            db_query('INSERT INTO order_messages (order_id, sender, body) VALUES (?, ?, ?)', [$order['id'], 'customer', $msg]);
            send_message_email((int)$order['id'], $msg, false);
            flash('ok', 'Your message has been sent to our team.');
        }
        redirect('/order/' . $order['order_code'] . '?t=' . rawurlencode($order['access_token']));
    }

    site_render('order-view', [
        'order' => $order,
        'items' => order_items((int)$order['id']),
        'money' => order_money($order),
        'messages' => db_all('SELECT * FROM order_messages WHERE order_id = ? ORDER BY id ASC', [$order['id']]),
        'payments' => db_all("SELECT * FROM payments WHERE order_id = ? ORDER BY paid_on ASC, id ASC", [$order['id']]),
        'title' => 'Order ' . $order['order_code'] . ' – ' . setting('site_name', 'Natnickids'),
        'description' => 'Track your Natnickids book order.',
        'active' => '',
    ]);
}

function site_login(): void
{
    if (current_customer()) {
        redirect('/account');
    }
    $next = safe_next($_GET['next'] ?? $_POST['next'] ?? '/account', '/account');
    $error = '';
    $email = '';
    if (is_post()) {
        verify_csrf();
        $email = post_str('email', 190);
        $pass = (string)($_POST['password'] ?? '');
        if (login_too_many_attempts()) {
            $error = 'Too many login attempts. Please wait 15 minutes and try again.';
        } elseif (customer_attempt_login($email, $pass)) {
            flash('ok', 'Welcome back!');
            redirect($next);
        } else {
            $error = 'Incorrect email or password.';
        }
    }
    site_render('login', [
        'next' => $next,
        'email' => $email,
        'error' => $error,
        'title' => 'Sign In – ' . setting('site_name', 'Natnickids'),
        'description' => 'Sign in to view your saved shipping addresses and order history.',
        'active' => 'account',
    ]);
}

function site_register(): void
{
    if (current_customer()) {
        redirect('/account');
    }
    $next = safe_next($_GET['next'] ?? $_POST['next'] ?? '/account', '/account');
    $error = '';
    $form = ['name' => '', 'email' => '', 'phone' => ''];
    if (is_post()) {
        verify_csrf();
        $form = [
            'name' => post_str('name', 150),
            'email' => post_str('email', 190),
            'phone' => post_str('phone', 50),
        ];
        $pass = (string)($_POST['password'] ?? '');
        $res = customer_register($form['name'], $form['email'], $form['phone'], $pass);
        if ($res['ok']) {
            flash('ok', 'Your account is ready!');
            redirect($next);
        }
        $error = $res['error'] ?? 'Could not create account.';
    }
    site_render('register', [
        'next' => $next,
        'form' => $form,
        'error' => $error,
        'title' => 'Create Account – ' . setting('site_name', 'Natnickids'),
        'description' => 'Create a Natnickids account to save delivery addresses and track orders.',
        'active' => 'account',
    ]);
}

function site_account(): void
{
    $c = require_customer();
    if (is_post()) {
        verify_csrf();
        $act = post_str('action', 30);
        if ($act === 'save_profile') {
            $name = post_str('name', 150);
            $phone = post_str('phone', 50);
            if ($name !== '') {
                db_query('UPDATE customers SET name = ?, phone = ? WHERE id = ?', [$name, $phone, $c['id']]);
                flash('ok', 'Profile updated.');
            }
        } elseif ($act === 'add_address') {
            $label = post_str('label', 60) ?: 'Home';
            $rname = post_str('recipient_name', 150);
            $phone = post_str('phone', 50);
            $addr = post_str('address_line', 1000);
            $dist = post_str('district', 120);
            $city = post_str('city', 120);
            $prov = post_str('province', 120);
            $zip = post_str('postal_code', 20);
            $isDef = !empty($_POST['is_default']) ? 1 : 0;
            if ($rname === '' || $phone === '' || $addr === '' || $city === '' || $prov === '') {
                flash('err', 'Please fill in all required address fields.');
            } else {
                if ($isDef) {
                    db_query('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?', [$c['id']]);
                }
                db_query(
                    'INSERT INTO customer_addresses (customer_id, label, recipient_name, phone, address_line, district, city, province, postal_code, is_default)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$c['id'], $label, $rname, $phone, $addr, $dist, $city, $prov, $zip, $isDef]
                );
                flash('ok', 'Shipping address saved.');
            }
        } elseif ($act === 'default_address') {
            $aid = post_int('address_id');
            db_query('UPDATE customer_addresses SET is_default = 0 WHERE customer_id = ?', [$c['id']]);
            db_query('UPDATE customer_addresses SET is_default = 1 WHERE id = ? AND customer_id = ?', [$aid, $c['id']]);
            flash('ok', 'Default address updated.');
        } elseif ($act === 'delete_address') {
            $aid = post_int('address_id');
            db_query('DELETE FROM customer_addresses WHERE id = ? AND customer_id = ?', [$aid, $c['id']]);
            flash('ok', 'Address removed.');
        }
        redirect('/account');
    }

    $c = db_one('SELECT id, name, email, phone, google_sub FROM customers WHERE id = ?', [$c['id']]);
    $addresses = customer_addresses((int)$c['id']);
    $orders = db_all('SELECT * FROM orders WHERE customer_id = ? OR customer_email = ? ORDER BY id DESC', [$c['id'], $c['email']]);

    site_render('account', [
        'customer' => $c,
        'addresses' => $addresses,
        'orders' => $orders,
        'title' => 'My Account – ' . setting('site_name', 'Natnickids'),
        'description' => 'Manage your saved shipping addresses and view your book orders.',
        'active' => 'account',
    ]);
}

function site_contact(): void
{
    $form = ['name' => '', 'email' => '', 'phone' => '', 'subject' => '', 'message' => ''];
    $errors = [];
    if (is_post()) {
        verify_csrf();
        $form = [
            'name' => post_str('name', 120),
            'email' => post_str('email', 190),
            'phone' => post_str('phone', 50),
            'subject' => post_str('subject', 190),
            'message' => post_str('message', 3000),
        ];
        if ($form['name'] === '') $errors[] = 'Please enter your name.';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if ($form['message'] === '') $errors[] = 'Please write your message.';

        if (!$errors) {
            $admin = (string)(setting('admin_email') ?: setting('store_email', 'info@natnickids.com'));
            $html = '<h3>New Contact Message</h3>'
                . '<p><strong>Name:</strong> ' . e($form['name']) . '<br>'
                . '<strong>Email:</strong> ' . e($form['email']) . '<br>'
                . '<strong>Phone/WA:</strong> ' . e($form['phone'] ?: '—') . '<br>'
                . '<strong>Subject:</strong> ' . e($form['subject'] ?: 'General inquiry') . '</p>'
                . '<hr>' . plain_to_html($form['message']);
            send_mail($admin, '[Contact] ' . ($form['subject'] ?: $form['name']), $html, null, null, $form['email']);
            flash('ok', 'Thank you! Your message has been sent and we will reply shortly.');
            redirect('/contact');
        }
    }

    site_render('contact', [
        'form' => $form,
        'errors' => $errors,
        'title' => 'Contact Us – ' . setting('site_name', 'Natnickids'),
        'description' => 'Get in touch with Natnickids in Bali for book recommendations, bulk orders, or questions.',
        'active' => 'contact',
    ]);
}

function site_sitemap(): void
{
    header('Content-Type: application/xml; charset=UTF-8');
    $urls = [
        site_url('/'),
        site_url('/books'),
        site_url('/blog'),
        site_url('/about'),
        site_url('/contact'),
    ];
    foreach (db_all('SELECT slug FROM products WHERE is_visible = 1') as $p) {
        $urls[] = site_url('/book/' . $p['slug']);
    }
    foreach (db_all('SELECT slug FROM posts WHERE is_visible = 1') as $po) {
        $urls[] = site_url('/blog/' . $po['slug']);
    }
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($urls as $u) {
        echo '  <url><loc>' . e($u) . "</loc></url>\n";
    }
    echo "</urlset>\n";
}
