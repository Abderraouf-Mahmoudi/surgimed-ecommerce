<?php
declare(strict_types=1);

function admin_dispatch(string $path, string $method): void
{
    $routes = [
        ['ANY',  '#^/login$#',                          'adm_login', false],
        ['POST', '#^/logout$#',                         'adm_logout'],
        ['GET',  '#^/?$#',                              'adm_dashboard'],
        ['GET',  '#^/produits$#',                       'adm_products'],
        ['ANY',  '#^/produits/nouveau$#',               'adm_product_form'],
        ['ANY',  '#^/produits/(\d+)$#',                 'adm_product_form'],
        ['POST', '#^/produits/(\d+)/supprimer$#',       'adm_product_delete'],
        ['POST', '#^/produits/(\d+)/dupliquer$#',       'adm_product_duplicate'],
        ['POST', '#^/produits/(\d+)/basculer$#',        'adm_product_toggle'],
        ['ANY',  '#^/categories$#',                     'adm_categories'],
        ['ANY',  '#^/categories/(\d+)$#',               'adm_category_form'],
        ['POST', '#^/categories/(\d+)/supprimer$#',     'adm_category_delete'],
        ['GET',  '#^/commandes$#',                      'adm_orders'],
        ['ANY',  '#^/commandes/(\d+)$#',                'adm_order'],
        ['GET',  '#^/devis$#',                          'adm_quotes'],
        ['ANY',  '#^/devis/(\d+)$#',                    'adm_quote'],
        ['GET',  '#^/clients$#',                        'adm_customers'],
        ['GET',  '#^/messages$#',                       'adm_messages'],
        ['ANY',  '#^/messages/(\d+)$#',                 'adm_message'],
        ['ANY',  '#^/parametres$#',                     'adm_settings'],
        ['ANY',  '#^/compte$#',                         'adm_account'],
        ['GET',  '#^/notifications$#',                  'adm_notifications'],
    ];
    foreach ($routes as $r) {
        [$m, $re, $fn] = $r;
        $protected = $r[3] ?? true;
        if (($m === 'ANY' || $m === $method) && preg_match($re, $path, $mm)) {
            array_shift($mm);
            if ($protected) require_admin();
            header('X-Robots-Tag: noindex, nofollow');
            $fn(...array_map('intval', $mm));
            return;
        }
    }
    require_admin();
    http_response_code(404);
    adm_render('admin/404', ['title' => 'Introuvable']);
}

function adm_render(string $view, array $data = []): void
{
    $data['counts'] = [
        'orders' => (int)val('SELECT COUNT(*) FROM orders WHERE status = "new"'),
        'quotes' => (int)val('SELECT COUNT(*) FROM quotes WHERE status = "new"'),
        'messages' => (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0'),
    ];
    render($view, $data, 'admin/layout');
}

/* ---------------- Auth ---------------- */
function adm_login(): void
{
    if (admin()) redirect('admin');
    $error = null;
    if (is_post()) {
        csrf_check();
        $_SESSION['_adm_attempts'] = ($_SESSION['_adm_attempts'] ?? 0) + 1;
        if ($_SESSION['_adm_attempts'] > 6 && time() - ($_SESSION['_adm_last'] ?? 0) < 300) {
            $error = 'Trop de tentatives. Patientez 5 minutes.';
        } else {
            $_SESSION['_adm_last'] = time();
            $a = one('SELECT * FROM admins WHERE email = ?', [trim((string)($_POST['email'] ?? ''))]);
            if ($a && password_verify((string)($_POST['password'] ?? ''), $a['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$a['id'];
                $_SESSION['_adm_attempts'] = 0;
                redirect('admin');
            }
            usleep(400000);
            $error = 'Identifiants incorrects.';
        }
    }
    render('admin/login', ['title' => 'Administration', 'error' => $error], null);
}

function adm_logout(): void
{
    csrf_check();
    unset($_SESSION['admin_id']);
    session_regenerate_id(true);
    redirect('admin/login');
}

/* ---------------- Dashboard ---------------- */
function adm_dashboard(): void
{
    $since = date('Y-m-d', strtotime('-29 days'));
    $daily = all('SELECT DATE(created_at) d, COUNT(*) n, SUM(total) t FROM orders WHERE created_at >= ? AND status <> "cancelled" GROUP BY DATE(created_at)', [$since]);
    $byDay = [];
    foreach ($daily as $r) $byDay[$r['d']] = $r;
    $chart = [];
    for ($i = 29; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days"));
        $chart[] = ['d' => $d, 'n' => (int)($byDay[$d]['n'] ?? 0), 't' => (float)($byDay[$d]['t'] ?? 0)];
    }
    adm_render('admin/dashboard', [
        'title' => 'Tableau de bord',
        'stats' => [
            'revenue' => (float)val('SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> "cancelled" AND created_at >= ?', [$since]),
            'orders' => (int)val('SELECT COUNT(*) FROM orders WHERE created_at >= ?', [$since]),
            'quotes' => (int)val('SELECT COUNT(*) FROM quotes WHERE created_at >= ?', [$since]),
            'customers' => (int)val('SELECT COUNT(*) FROM users'),
            'products' => (int)val('SELECT COUNT(*) FROM products'),
            'on_sale' => (int)val('SELECT COUNT(*) FROM products WHERE on_sale = 1'),
            'quote_products' => (int)val('SELECT COUNT(*) FROM products WHERE price_mode = "quote"'),
        ],
        'chart' => $chart,
        'recentOrders' => all('SELECT * FROM orders ORDER BY created_at DESC LIMIT 6'),
        'recentQuotes' => all('SELECT q.*, (SELECT COUNT(*) FROM quote_items i WHERE i.quote_id = q.id) nb FROM quotes q ORDER BY created_at DESC LIMIT 6'),
        'topProducts' => all(product_select() . ' ORDER BY p.views DESC LIMIT 5'),
    ]);
}

/* ---------------- Produits ---------------- */
function adm_products(): void
{
    $where = ['1=1'];
    $params = [];
    if (($s = trim((string)($_GET['q'] ?? ''))) !== '') {
        $where[] = '(p.name LIKE ? OR p.reference LIKE ? OR p.brand LIKE ?)';
        array_push($params, "%$s%", "%$s%", "%$s%");
    }
    if (!empty($_GET['cat'])) {
        $ids = category_ids_with_children((int)$_GET['cat']);
        $where[] = 'p.category_id IN (' . implode(',', $ids) . ')';
    }
    match ($_GET['f'] ?? '') {
        'promo' => $where[] = 'p.on_sale = 1',
        'devis' => $where[] = 'p.price_mode = "quote"',
        'inactif' => $where[] = 'p.active = 0',
        'rupture' => $where[] = 'p.stock_status = "out_of_stock"',
        default => null,
    };
    $w = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM products p WHERE $w", $params);
    $pg = paginate($total, 25, (int)($_GET['page'] ?? 1));
    adm_render('admin/products', [
        'title' => 'Articles',
        'products' => all(product_select() . " WHERE $w ORDER BY p.updated_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params),
        'pg' => $pg,
        'cats' => category_tree(false),
    ]);
}

function adm_product_form(int $id = 0): void
{
    $p = $id ? one('SELECT * FROM products WHERE id = ?', [$id]) : null;
    if ($id && !$p) not_found();
    $errors = [];

    if (is_post()) {
        csrf_check();
        $num = function (string $k): ?float {
            $v = str_replace([' ', ','], ['', '.'], trim((string)($_POST[$k] ?? '')));
            return $v === '' || !is_numeric($v) ? null : (float)$v;
        };
        $f = [
            'name' => trim((string)($_POST['name'] ?? '')),
            'category_id' => (int)($_POST['category_id'] ?? 0) ?: null,
            'reference' => trim((string)($_POST['reference'] ?? '')) ?: null,
            'brand' => trim((string)($_POST['brand'] ?? '')) ?: null,
            'short_description' => trim((string)($_POST['short_description'] ?? '')) ?: null,
            'description' => trim((string)($_POST['description'] ?? '')) ?: null,
            'specifications' => trim((string)($_POST['specifications'] ?? '')) ?: null,
            'length_cm' => $num('length_cm'), 'width_cm' => $num('width_cm'), 'height_cm' => $num('height_cm'), 'weight_kg' => $num('weight_kg'),
            'dimensions_note' => trim((string)($_POST['dimensions_note'] ?? '')) ?: null,
            'price_mode' => ($_POST['price_mode'] ?? 'price') === 'quote' ? 'quote' : 'price',
            'price' => $num('price'),
            'on_sale' => !empty($_POST['on_sale']) ? 1 : 0,
            'sale_price' => $num('sale_price'),
            'stock_status' => in_array($_POST['stock_status'] ?? '', ['in_stock', 'on_order', 'out_of_stock'], true) ? $_POST['stock_status'] : 'in_stock',
            'featured' => !empty($_POST['featured']) ? 1 : 0,
            'active' => !empty($_POST['active']) ? 1 : 0,
        ];
        if ($f['name'] === '') $errors['name'] = 'Le nom est obligatoire.';
        if ($f['price_mode'] === 'price' && ($f['price'] === null || $f['price'] < 0)) $errors['price'] = 'Indiquez un prix (ou choisissez « Sur devis »).';
        if ($f['on_sale'] && $f['price_mode'] === 'price') {
            if ($f['sale_price'] === null) $errors['sale_price'] = 'Indiquez le prix soldé.';
            elseif ($f['price'] !== null && $f['sale_price'] >= $f['price']) $errors['sale_price'] = 'Le prix soldé doit être inférieur au prix normal.';
        }
        if ($f['price_mode'] === 'quote') {
            $f['on_sale'] = 0;
        }
        if (!$f['on_sale']) $f['sale_price'] = null;

        if (!$errors) {
            $slugInput = trim((string)($_POST['slug'] ?? ''));
            $f['slug'] = unique_slug('products', $slugInput !== '' ? $slugInput : $f['name'], $id ?: null);
            $cols = array_keys($f);
            if ($id) {
                q('UPDATE products SET ' . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . ' WHERE id = ?', [...array_values($f), $id]);
            } else {
                q('INSERT INTO products (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($f));
                $id = (int)db()->lastInsertId();
            }
            // Images : suppression, ordre, ajout
            foreach ((array)($_POST['delete_images'] ?? []) as $imgId) {
                $img = one('SELECT * FROM product_images WHERE id = ? AND product_id = ?', [(int)$imgId, $id]);
                if ($img) {
                    if (!str_starts_with($img['path'], 'products/demo/')) delete_upload($img['path']);
                    q('DELETE FROM product_images WHERE id = ?', [$img['id']]);
                }
            }
            foreach ((array)($_POST['image_order'] ?? []) as $pos => $imgId) {
                q('UPDATE product_images SET sort_order = ? WHERE id = ? AND product_id = ?', [(int)$pos, (int)$imgId, $id]);
            }
            $next = (int)val('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM product_images WHERE product_id = ?', [$id]);
            $failed = 0;
            foreach (files_list('images') as $file) {
                if (($file['error'] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
                $path = save_uploaded_image($file, 'products');
                if ($path) q('INSERT INTO product_images (product_id, path, sort_order) VALUES (?, ?, ?)', [$id, $path, $next++]);
                else $failed++;
            }
            flash($failed ? 'error' : 'success', $failed ? "Article enregistré, mais $failed image(s) refusée(s) (format JPG/PNG/WEBP, 8 Mo max)." : 'Article enregistré avec succès.');
            redirect('admin/produits/' . $id);
        }
        $p = array_merge($p ?? [], $f, ['id' => $id ?: null]);
    }

    adm_render('admin/product-form', [
        'title' => $id ? 'Modifier l\'article' : 'Nouvel article',
        'p' => $p ?? ['active' => 1, 'price_mode' => 'price', 'stock_status' => 'in_stock'],
        'images' => $id ? all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$id]) : [],
        'cats' => category_tree(false),
        'errors' => $errors,
        'brands' => array_column(all('SELECT DISTINCT brand FROM products WHERE brand IS NOT NULL AND brand <> "" ORDER BY brand'), 'brand'),
    ]);
}

function adm_product_delete(int $id): void
{
    csrf_check();
    foreach (all('SELECT path FROM product_images WHERE product_id = ?', [$id]) as $img) {
        if (!str_starts_with($img['path'], 'products/demo/')) delete_upload($img['path']);
    }
    q('DELETE FROM products WHERE id = ?', [$id]);
    flash('success', 'Article supprimé.');
    redirect('admin/produits');
}

function adm_product_duplicate(int $id): void
{
    csrf_check();
    $p = one('SELECT * FROM products WHERE id = ?', [$id]);
    if (!$p) not_found();
    unset($p['id'], $p['created_at'], $p['updated_at']);
    $p['name'] .= ' (copie)';
    $p['slug'] = unique_slug('products', $p['name']);
    $p['active'] = 0;
    $p['views'] = 0;
    $cols = array_keys($p);
    q('INSERT INTO products (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($p));
    $new = (int)db()->lastInsertId();
    foreach (all('SELECT * FROM product_images WHERE product_id = ?', [$id]) as $img) {
        q('INSERT INTO product_images (product_id, path, sort_order) VALUES (?, ?, ?)', [$new, $img['path'], $img['sort_order']]);
    }
    flash('success', 'Article dupliqué (désactivé par défaut). Pensez à modifier ses photos si nécessaire.');
    redirect('admin/produits/' . $new);
}

function adm_product_toggle(int $id): void
{
    csrf_check();
    $field = ($_POST['field'] ?? '') === 'featured' ? 'featured' : 'active';
    q("UPDATE products SET $field = 1 - $field WHERE id = ?", [$id]);
    if (is_ajax()) json_out(['ok' => true, 'value' => (int)val("SELECT $field FROM products WHERE id = ?", [$id])]);
    back('/admin/produits');
}

/* ---------------- Catégories ---------------- */
function adm_category_save(?int $id): array
{
    $f = [
        'name' => trim((string)($_POST['name'] ?? '')),
        'parent_id' => (int)($_POST['parent_id'] ?? 0) ?: null,
        'description' => trim((string)($_POST['description'] ?? '')) ?: null,
        'icon' => trim((string)($_POST['icon'] ?? '')) ?: null,
        'sort_order' => (int)($_POST['sort_order'] ?? 0),
        'active' => isset($_POST['active']) ? 1 : 0,
    ];
    if ($f['name'] === '') return ['name' => 'Nom obligatoire.'];
    if ($id && $f['parent_id'] === $id) $f['parent_id'] = null;
    $f['slug'] = unique_slug('categories', trim((string)($_POST['slug'] ?? '')) ?: $f['name'], $id);
    $img = !empty($_FILES['image']) ? save_uploaded_image($_FILES['image'], 'categories', 1200) : null;
    if ($img) {
        if ($id) delete_upload(val('SELECT image FROM categories WHERE id = ?', [$id]));
        $f['image'] = $img;
    }
    $cols = array_keys($f);
    if ($id) {
        q('UPDATE categories SET ' . implode(', ', array_map(fn($c) => "$c = ?", $cols)) . ' WHERE id = ?', [...array_values($f), $id]);
    } else {
        q('INSERT INTO categories (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($f));
    }
    return [];
}

function adm_categories(): void
{
    $errors = [];
    if (is_post()) {
        csrf_check();
        $errors = adm_category_save(null);
        if (!$errors) {
            flash('success', 'Catégorie ajoutée.');
            redirect('admin/categories');
        }
    }
    adm_render('admin/categories', ['title' => 'Catégories', 'tree' => category_tree(false), 'errors' => $errors, 'c' => null]);
}

function adm_category_form(int $id): void
{
    $c = one('SELECT * FROM categories WHERE id = ?', [$id]);
    if (!$c) not_found();
    $errors = [];
    if (is_post()) {
        csrf_check();
        $errors = adm_category_save($id);
        if (!$errors) {
            flash('success', 'Catégorie mise à jour.');
            redirect('admin/categories');
        }
    }
    adm_render('admin/categories', ['title' => 'Modifier la catégorie', 'tree' => category_tree(false), 'errors' => $errors, 'c' => $c]);
}

function adm_category_delete(int $id): void
{
    csrf_check();
    $n = (int)val('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
    $c = one('SELECT * FROM categories WHERE id = ?', [$id]);
    if ($c) {
        // Les sous-catégories remontent au niveau parent, les produits deviennent "sans catégorie"
        q('UPDATE categories SET parent_id = ? WHERE parent_id = ?', [$c['parent_id'], $id]);
        q('DELETE FROM categories WHERE id = ?', [$id]);
        delete_upload($c['image']);
        flash('success', 'Catégorie supprimée' . ($n ? " ($n article(s) désormais sans catégorie)." : '.'));
    }
    redirect('admin/categories');
}

/* ---------------- Commandes ---------------- */
function adm_orders(): void
{
    $where = ['1=1'];
    $params = [];
    if (!empty($_GET['status'])) { $where[] = 'status = ?'; $params[] = $_GET['status']; }
    if (($s = trim((string)($_GET['q'] ?? ''))) !== '') {
        $where[] = '(order_number LIKE ? OR email LIKE ? OR last_name LIKE ? OR phone LIKE ?)';
        array_push($params, "%$s%", "%$s%", "%$s%", "%$s%");
    }
    $w = implode(' AND ', $where);
    $pg = paginate((int)val("SELECT COUNT(*) FROM orders WHERE $w", $params), 25, (int)($_GET['page'] ?? 1));
    adm_render('admin/orders', ['title' => 'Commandes', 'orders' => all("SELECT o.*, (SELECT SUM(quantity) FROM order_items i WHERE i.order_id = o.id) nb FROM orders o WHERE $w ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params), 'pg' => $pg]);
}

function adm_order(int $id): void
{
    $o = one('SELECT * FROM orders WHERE id = ?', [$id]);
    if (!$o) not_found();
    if (is_post()) {
        csrf_check();
        $st = in_array($_POST['status'] ?? '', ['new', 'confirmed', 'shipped', 'delivered', 'cancelled'], true) ? $_POST['status'] : $o['status'];
        $ps = in_array($_POST['payment_status'] ?? '', ['pending', 'paid', 'failed', 'refunded'], true) ? $_POST['payment_status'] : $o['payment_status'];
        q('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?', [$st, $ps, $id]);
        if (!empty($_POST['notify']) && $st !== $o['status']) {
            [$label] = order_status_label($st);
            send_mail($o['email'], 'Votre commande ' . $o['order_number'] . ' : ' . $label,
                '<p>Bonjour ' . e($o['first_name']) . ',</p><p>Le statut de votre commande <strong>' . e($o['order_number']) . '</strong> est désormais : <strong>' . e($label) . '</strong>.</p><p>Merci de votre confiance.</p>');
        }
        flash('success', 'Commande mise à jour.');
        redirect('admin/commandes/' . $id);
    }
    adm_render('admin/order', ['title' => 'Commande ' . $o['order_number'], 'o' => $o, 'items' => all('SELECT * FROM order_items WHERE order_id = ?', [$id])]);
}

/* ---------------- Devis ---------------- */
function adm_quotes(): void
{
    $where = ['1=1'];
    $params = [];
    if (!empty($_GET['status'])) { $where[] = 'status = ?'; $params[] = $_GET['status']; }
    $w = implode(' AND ', $where);
    $pg = paginate((int)val("SELECT COUNT(*) FROM quotes WHERE $w", $params), 25, (int)($_GET['page'] ?? 1));
    adm_render('admin/quotes', ['title' => 'Demandes de devis', 'quotes' => all("SELECT q.*, (SELECT COUNT(*) FROM quote_items i WHERE i.quote_id = q.id) nb FROM quotes q WHERE $w ORDER BY created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params), 'pg' => $pg]);
}

function adm_quote(int $id): void
{
    $qt = one('SELECT * FROM quotes WHERE id = ?', [$id]);
    if (!$qt) not_found();
    if (is_post()) {
        csrf_check();
        $st = in_array($_POST['status'] ?? '', ['new', 'in_progress', 'sent', 'accepted', 'closed'], true) ? $_POST['status'] : $qt['status'];
        q('UPDATE quotes SET status = ?, admin_note = ? WHERE id = ?', [$st, trim((string)($_POST['admin_note'] ?? '')) ?: null, $id]);
        $reply = trim((string)($_POST['reply'] ?? ''));
        if ($reply !== '') {
            $ok = send_mail($qt['email'], 'Votre devis ' . $qt['quote_number'] . ' - ' . setting('site_name', 'SurgiMed'), '<p>Bonjour ' . e($qt['name']) . ',</p>' . format_text($reply), admin_email() ?: null);
            flash($ok ? 'success' : 'error', $ok ? 'Réponse envoyée par e-mail au client.' : 'Devis mis à jour, mais l\'e-mail n\'a pas pu être envoyé (vérifiez la configuration e-mail).');
        } else {
            flash('success', 'Devis mis à jour.');
        }
        redirect('admin/devis/' . $id);
    }
    $items = all('SELECT qi.*, p.price, p.sale_price, p.on_sale, p.price_mode, p.reference, p.slug FROM quote_items qi LEFT JOIN products p ON p.id = qi.product_id WHERE qi.quote_id = ?', [$id]);
    adm_render('admin/quote', ['title' => 'Devis ' . $qt['quote_number'], 'qt' => $qt, 'items' => $items]);
}

/* ---------------- Clients & messages ---------------- */
function adm_customers(): void
{
    $params = [];
    $w = '1=1';
    if (($s = trim((string)($_GET['q'] ?? ''))) !== '') {
        $w = '(u.email LIKE ? OR u.last_name LIKE ? OR u.company LIKE ? OR u.phone LIKE ?)';
        $params = ["%$s%", "%$s%", "%$s%", "%$s%"];
    }
    $pg = paginate((int)val("SELECT COUNT(*) FROM users u WHERE $w", $params), 30, (int)($_GET['page'] ?? 1));
    adm_render('admin/customers', ['title' => 'Clients', 'pg' => $pg, 'customers' => all("SELECT u.*, (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) nb, (SELECT COALESCE(SUM(total),0) FROM orders o WHERE o.user_id = u.id AND o.status <> 'cancelled') spent FROM users u WHERE $w ORDER BY u.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params)]);
}

function adm_messages(): void
{
    adm_render('admin/messages', ['title' => 'Messages', 'messages' => all('SELECT * FROM messages ORDER BY created_at DESC LIMIT 200'), 'subscribers' => (int)val('SELECT COUNT(*) FROM newsletter')]);
}

function adm_message(int $id): void
{
    $m = one('SELECT * FROM messages WHERE id = ?', [$id]);
    if (!$m) not_found();
    if (is_post()) {
        csrf_check();
        q('DELETE FROM messages WHERE id = ?', [$id]);
        flash('success', 'Message supprimé.');
        redirect('admin/messages');
    }
    q('UPDATE messages SET is_read = 1 WHERE id = ?', [$id]);
    adm_render('admin/message', ['title' => 'Message', 'm' => $m]);
}

/* ---------------- Paramètres ---------------- */
function adm_settings(): void
{
    $keys = ['site_name', 'contact_phone', 'contact_email', 'notify_email', 'mail_from', 'contact_address', 'opening_hours', 'topbar_text', 'footer_text',
        'hero_eyebrow', 'hero_title', 'hero_subtitle', 'meta_description',
        'currency_symbol', 'currency_decimals', 'shipping_fee', 'free_shipping_from',
        'pay_cod', 'pay_bank', 'pay_konnect', 'bank_details', 'konnect_mode', 'konnect_api_key', 'konnect_wallet_id',
        'social_facebook', 'social_instagram', 'social_linkedin', 'social_whatsapp', 'map_embed_url',
        'page_a_propos', 'page_livraison', 'page_cgv', 'page_mentions_legales',
        'smtp_enabled', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'smtp_pass'];
    if (is_post()) {
        csrf_check();
        foreach ($keys as $k) {
            if (in_array($k, ['pay_cod', 'pay_bank', 'pay_konnect', 'smtp_enabled'], true)) {
                save_setting($k, !empty($_POST[$k]) ? '1' : '0');
            } elseif (in_array($k, ['konnect_api_key', 'smtp_pass'], true) && trim((string)($_POST[$k] ?? '')) === '') {
                continue; // ne pas effacer la clé si laissée vide
            } else {
                save_setting($k, trim((string)($_POST[$k] ?? '')));
            }
        }
        $msg = 'Paramètres enregistrés.';
        $type = 'success';
        if (!empty($_POST['_test_mail'])) {
            $to = admin_email();
            if (!$to) {
                [$type, $msg] = ['error', 'Paramètres enregistrés, mais aucune adresse de réception n\'est définie (onglet Général).'];
            } else {
                $r = setting('smtp_enabled') === '1' ? smtp_send($to, 'Test d\'envoi - ' . setting('site_name', 'SurgiMed'), mail_template('Test réussi', '<p>Les e-mails du site fonctionnent correctement.</p>'), setting('mail_from', setting('smtp_user')), setting('site_name', 'SurgiMed'))
                    : send_mail($to, 'Test d\'envoi - ' . setting('site_name', 'SurgiMed'), '<p>Les e-mails du site fonctionnent correctement.</p>');
                if ($r === true) $msg = "Paramètres enregistrés. E-mail de test envoyé à $to : vérifiez votre boîte (et les spams).";
                else [$type, $msg] = ['error', 'Échec de l\'envoi du test' . (is_string($r) ? ' : ' . $r : '.')];
            }
        }
        flash($type, $msg);
        redirect('admin/parametres', ['onglet' => $_POST['_tab'] ?? 'general']);
    }
    adm_render('admin/settings', ['title' => 'Paramètres', 's' => settings(), 'tab' => $_GET['onglet'] ?? 'general']);
}

function adm_account(): void
{
    $a = admin();
    $errors = [];
    if (is_post()) {
        csrf_check();
        if (($_POST['action'] ?? '') === 'add') {
            $email = trim((string)($_POST['email'] ?? ''));
            if (!valid_email($email)) $errors['email'] = 'E-mail invalide.';
            elseif (strlen((string)($_POST['password'] ?? '')) < 8) $errors['password_new'] = '8 caractères minimum.';
            elseif (one('SELECT id FROM admins WHERE email = ?', [$email])) $errors['email'] = 'Cet administrateur existe déjà.';
            if (!$errors) {
                q('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?)', [trim((string)($_POST['name'] ?? '')) ?: 'Administrateur', $email, password_hash((string)$_POST['password'], PASSWORD_DEFAULT)]);
                flash('success', 'Administrateur ajouté.');
                redirect('admin/compte');
            }
        } elseif (($_POST['action'] ?? '') === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id !== (int)$a['id']) q('DELETE FROM admins WHERE id = ?', [$id]);
            flash('success', 'Administrateur supprimé.');
            redirect('admin/compte');
        } else {
            if (!password_verify((string)($_POST['current'] ?? ''), $a['password_hash'])) $errors['current'] = 'Mot de passe actuel incorrect.';
            elseif (strlen((string)($_POST['password'] ?? '')) < 8) $errors['password'] = '8 caractères minimum.';
            if (!$errors) {
                q('UPDATE admins SET password_hash = ?, name = ? WHERE id = ?', [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), trim((string)($_POST['name'] ?? $a['name'])), $a['id']]);
                flash('success', 'Mot de passe modifié.');
                redirect('admin/compte');
            }
        }
    }
    adm_render('admin/account', ['title' => 'Mon compte admin', 'a' => $a, 'admins' => all('SELECT id, name, email, created_at FROM admins ORDER BY id'), 'errors' => $errors]);
}

/* ---------------- Notifications temps réel (polling) ---------------- */
function adm_notifications(): void
{
    json_out([
        'orders' => (int)val("SELECT COUNT(*) FROM orders WHERE status = 'new'"),
        'quotes' => (int)val("SELECT COUNT(*) FROM quotes WHERE status = 'new'"),
        'messages' => (int)val('SELECT COUNT(*) FROM messages WHERE is_read = 0'),
        'last_order' => one('SELECT id, order_number, first_name, last_name, total FROM orders ORDER BY id DESC LIMIT 1'),
        'last_quote' => one('SELECT id, quote_number, name, company FROM quotes ORDER BY id DESC LIMIT 1'),
        'last_message' => one('SELECT id, name, subject FROM messages ORDER BY id DESC LIMIT 1'),
    ]);
}
