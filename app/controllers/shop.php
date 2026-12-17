<?php
declare(strict_types=1);

function home(): void
{
    $featured = all(product_select() . ' WHERE p.active = 1 AND p.featured = 1 ORDER BY p.updated_at DESC LIMIT 8');
    if (count($featured) < 4) {
        $featured = all(product_select() . ' WHERE p.active = 1 ORDER BY p.created_at DESC LIMIT 8');
    }
    $sales = all(product_select() . ' WHERE p.active = 1 AND p.on_sale = 1 AND p.price_mode = "price" AND p.sale_price IS NOT NULL AND p.sale_price < p.price ORDER BY p.updated_at DESC LIMIT 8');
    $latest = all(product_select() . ' WHERE p.active = 1 ORDER BY p.created_at DESC LIMIT 8');
    $quoteProducts = all(product_select() . ' WHERE p.active = 1 AND p.price_mode = "quote" ORDER BY p.updated_at DESC LIMIT 4');
    render('home', [
        'title'    => setting('site_name', 'SurgiMed') . ' — Matériel médical & biomédical',
        'featured' => $featured,
        'sales'    => $sales,
        'latest'   => $latest,
        'quoteProducts' => $quoteProducts,
        'categories' => category_tree(),
        'stats' => [
            'products' => (int)val('SELECT COUNT(*) FROM products WHERE active = 1'),
            'categories' => (int)val('SELECT COUNT(*) FROM categories WHERE active = 1 AND parent_id IS NULL'),
        ],
    ]);
}

/** Liste produits filtrée (utilisée par boutique, catégorie, promotions) */
function product_listing(array $opts): array
{
    $where = ['p.active = 1'];
    $params = [];

    if (!empty($opts['category_ids'])) {
        $in = implode(',', array_fill(0, count($opts['category_ids']), '?'));
        $where[] = "p.category_id IN ($in)";
        array_push($params, ...$opts['category_ids']);
    }
    $qs = trim((string)($_GET['q'] ?? ''));
    if ($qs !== '') {
        $where[] = '(p.name LIKE ? OR p.short_description LIKE ? OR p.brand LIKE ? OR p.reference LIKE ? OR c.name LIKE ?)';
        $like = '%' . $qs . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }
    $type = $_GET['type'] ?? ($opts['type'] ?? '');
    if ($type === 'promo') {
        $where[] = 'p.on_sale = 1 AND p.price_mode = "price" AND p.sale_price IS NOT NULL AND p.sale_price < p.price';
    } elseif ($type === 'devis') {
        $where[] = 'p.price_mode = "quote"';
    } elseif ($type === 'prix') {
        $where[] = 'p.price_mode = "price"';
    }
    if (($_GET['stock'] ?? '') === '1') {
        $where[] = 'p.stock_status = "in_stock"';
    }
    $effective = 'CASE WHEN p.on_sale = 1 AND p.sale_price IS NOT NULL AND p.sale_price < p.price THEN p.sale_price ELSE p.price END';
    if (is_numeric($_GET['min'] ?? null)) {
        $where[] = "p.price_mode = 'price' AND $effective >= ?";
        $params[] = (float)$_GET['min'];
    }
    if (is_numeric($_GET['max'] ?? null)) {
        $where[] = "p.price_mode = 'price' AND $effective <= ?";
        $params[] = (float)$_GET['max'];
    }
    $brand = trim((string)($_GET['marque'] ?? ''));
    if ($brand !== '') {
        $where[] = 'p.brand = ?';
        $params[] = $brand;
    }

    $sort = match ($_GET['tri'] ?? '') {
        'prix-asc'  => "p.price_mode = 'quote', $effective ASC",
        'prix-desc' => "p.price_mode = 'quote', $effective DESC",
        'nom'       => 'p.name ASC',
        'populaire' => 'p.views DESC',
        default     => 'p.featured DESC, p.created_at DESC',
    };

    $w = implode(' AND ', $where);
    $total = (int)val("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id = p.category_id WHERE $w", $params);
    $pg = paginate($total, 12, (int)($_GET['page'] ?? 1));
    $products = all(product_select() . " WHERE $w ORDER BY $sort LIMIT {$pg['per']} OFFSET {$pg['offset']}", $params);

    $brandSql = 'SELECT DISTINCT p.brand FROM products p WHERE p.active = 1 AND p.brand IS NOT NULL AND p.brand <> ""';
    $bParams = [];
    if (!empty($opts['category_ids'])) {
        $in = implode(',', array_fill(0, count($opts['category_ids']), '?'));
        $brandSql .= " AND p.category_id IN ($in)";
        $bParams = $opts['category_ids'];
    }
    $brands = array_column(all($brandSql . " AND p.brand NOT LIKE '%surgimed%' ORDER BY p.brand", $bParams), 'brand');

    return ['products' => $products, 'pg' => $pg, 'brands' => $brands, 'q' => $qs];
}

function shop(): void
{
    $data = product_listing([]);
    $q = $data['q'];
    render('shop', $data + [
        'title' => $q !== '' ? 'Recherche : ' . $q : 'Catalogue',
        'heading' => $q !== '' ? 'Résultats pour « ' . $q . ' »' : 'Tout le catalogue',
        'intro' => 'Équipements, instruments et consommables médicaux sélectionnés pour les professionnels de santé.',
        'categories' => category_tree(),
        'current' => null,
    ]);
}

function promotions(): void
{
    $_GET['type'] = 'promo';
    $data = product_listing([]);
    render('shop', $data + [
        'title' => 'Promotions',
        'heading' => 'Promotions & offres',
        'intro' => 'Profitez de nos prix soldés sur une sélection d\'équipements médicaux.',
        'categories' => category_tree(),
        'current' => null,
    ]);
}

function category(string $slug): void
{
    $cat = one('SELECT * FROM categories WHERE slug = ? AND active = 1', [$slug]);
    if (!$cat) not_found();
    $parent = $cat['parent_id'] ? one('SELECT * FROM categories WHERE id = ?', [$cat['parent_id']]) : null;
    $ids = category_ids_with_children((int)$cat['id']);
    $data = product_listing(['category_ids' => $ids]);
    $children = all('SELECT * FROM categories WHERE parent_id = ? AND active = 1 ORDER BY sort_order, name', [$cat['id']]);
    if (!$children && $parent) {
        $children = all('SELECT * FROM categories WHERE parent_id = ? AND active = 1 ORDER BY sort_order, name', [$parent['id']]);
    }
    render('shop', $data + [
        'title' => $cat['name'],
        'heading' => $cat['name'],
        'intro' => $cat['description'] ?: 'Découvrez notre sélection ' . mb_strtolower($cat['name']) . '.',
        'categories' => category_tree(),
        'current' => $cat,
        'parent' => $parent,
        'children' => $children,
    ]);
}

function product(string $slug): void
{
    $p = one(product_select() . ' WHERE p.slug = ? AND p.active = 1', [$slug]);
    if (!$p) not_found();
    q('UPDATE products SET views = views + 1 WHERE id = ?', [$p['id']]);
    $images = all('SELECT * FROM product_images WHERE product_id = ? ORDER BY sort_order, id', [$p['id']]);
    $parentCat = null;
    if ($p['category_id']) {
        $c = one('SELECT * FROM categories WHERE id = ?', [$p['category_id']]);
        if ($c && $c['parent_id']) $parentCat = one('SELECT * FROM categories WHERE id = ?', [$c['parent_id']]);
    }
    $related = $p['category_id']
        ? all(product_select() . ' WHERE p.active = 1 AND p.category_id = ? AND p.id <> ? ORDER BY RAND() LIMIT 4', [$p['category_id'], $p['id']])
        : [];
    if (count($related) < 4) {
        $exclude = array_merge([$p['id']], array_column($related, 'id'));
        $in = implode(',', array_fill(0, count($exclude), '?'));
        $more = all(product_select() . " WHERE p.active = 1 AND p.id NOT IN ($in) ORDER BY RAND() LIMIT " . (4 - count($related)), $exclude);
        $related = array_merge($related, $more);
    }
    render('product', [
        'title' => $p['name'],
        'meta_description' => $p['short_description'],
        'p' => $p,
        'images' => $images,
        'specs' => parse_specs($p['specifications']),
        'related' => $related,
        'parentCat' => $parentCat,
    ]);
}

/* ---------------- Panier ---------------- */
function cart_page(): void
{
    render('cart', ['title' => 'Mon panier', 'cart' => cart_details()]);
}

function cart_add_action(): void
{
    csrf_check();
    $id = (int)input('product_id');
    $qty = (int)input('qty', '1');
    $ok = cart_add($id, $qty);
    if (is_ajax()) {
        $p = one(product_select() . ' WHERE p.id = ?', [$id]);
        json_out([
            'ok' => $ok,
            'count' => cart_count(),
            'message' => $ok ? 'Ajouté au panier' : 'Ce produit ne peut pas être ajouté au panier.',
            'product' => $p ? ['name' => $p['name'], 'image' => product_main_image($p), 'price' => $ok ? money(product_price($p)) : ''] : null,
        ], $ok ? 200 : 422);
    }
    flash($ok ? 'success' : 'error', $ok ? 'Produit ajouté au panier.' : 'Ce produit ne peut pas être ajouté au panier.');
    back('/panier');
}

function cart_update_action(): void
{
    csrf_check();
    if (isset($_POST['remove'])) {
        cart_set((int)$_POST['remove'], 0);
    } elseif (isset($_POST['clear'])) {
        cart_clear();
    } else {
        foreach ((array)($_POST['qty'] ?? []) as $id => $qty) {
            cart_set((int)$id, (int)$qty);
        }
    }
    if (is_ajax()) {
        $c = cart_details();
        json_out(['ok' => true, 'count' => cart_count(), 'subtotal' => money($c['subtotal']), 'shipping' => $c['shipping'] > 0 ? money($c['shipping']) : 'Offerte', 'total' => money($c['total'])]);
    }
    redirect('panier');
}

/* ---------------- Commande ---------------- */
function checkout(): void
{
    $cart = cart_details();
    if (!$cart['items']) {
        flash('info', 'Votre panier est vide.');
        redirect('panier');
    }
    $methods = payment_methods();
    $u = user();
    $errors = [];

    if (is_post()) {
        csrf_check();
        $f = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'company', 'address', 'city', 'postal_code', 'notes', 'payment_method'] as $k) {
            $f[$k] = trim((string)($_POST[$k] ?? ''));
        }
        foreach (['first_name' => 'Prénom', 'last_name' => 'Nom', 'email' => 'E-mail', 'phone' => 'Téléphone', 'address' => 'Adresse', 'city' => 'Ville'] as $k => $label) {
            if ($f[$k] === '') $errors[$k] = "$label obligatoire.";
        }
        if ($f['email'] !== '' && !valid_email($f['email'])) $errors['email'] = 'E-mail invalide.';
        if (!isset($methods[$f['payment_method']])) $errors['payment_method'] = 'Choisissez un mode de paiement.';
        if (empty($_POST['accept_terms'])) $errors['accept_terms'] = 'Veuillez accepter les conditions générales de vente.';

        $createAccount = !$u && !empty($_POST['create_account']);
        if ($createAccount) {
            if (strlen((string)($_POST['password'] ?? '')) < 8) $errors['password'] = 'Mot de passe : 8 caractères minimum.';
            elseif (one('SELECT id FROM users WHERE email = ?', [$f['email']])) $errors['email'] = 'Un compte existe déjà avec cet e-mail. Connectez-vous.';
        }

        if (!$errors) {
            $pdo = db();
            $pdo->beginTransaction();
            try {
                $userId = $u['id'] ?? null;
                if ($createAccount) {
                    q('INSERT INTO users (first_name,last_name,email,phone,company,address,city,postal_code,password_hash) VALUES (?,?,?,?,?,?,?,?,?)', [
                        $f['first_name'], $f['last_name'], $f['email'], $f['phone'], $f['company'] ?: null, $f['address'], $f['city'], $f['postal_code'] ?: null,
                        password_hash((string)$_POST['password'], PASSWORD_DEFAULT),
                    ]);
                    $userId = (int)$pdo->lastInsertId();
                }
                $number = generate_number('CMD');
                $token = bin2hex(random_bytes(16));
                q('INSERT INTO orders (order_number,user_id,first_name,last_name,email,phone,company,address,city,postal_code,notes,subtotal,shipping,total,payment_method,access_token)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [
                    $number, $userId, $f['first_name'], $f['last_name'], $f['email'], $f['phone'], $f['company'] ?: null, $f['address'], $f['city'], $f['postal_code'] ?: null,
                    $f['notes'] ?: null, $cart['subtotal'], $cart['shipping'], $cart['total'], $f['payment_method'], $token,
                ]);
                $orderId = (int)$pdo->lastInsertId();
                foreach ($cart['items'] as $it) {
                    q('INSERT INTO order_items (order_id,product_id,product_name,reference,unit_price,quantity,line_total) VALUES (?,?,?,?,?,?,?)', [
                        $orderId, $it['product']['id'], $it['product']['name'], $it['product']['reference'], $it['unit'], $it['qty'], $it['line'],
                    ]);
                }
                $pdo->commit();
            } catch (Throwable $ex) {
                $pdo->rollBack();
                throw $ex;
            }
            if ($createAccount) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $userId;
            }
            cart_clear();
            $order = one('SELECT * FROM orders WHERE id = ?', [$orderId]);
            notify_new_order($order);

            if ($f['payment_method'] === 'konnect') {
                $payUrl = konnect_init($order);
                if ($payUrl) {
                    header('Location: ' . $payUrl);
                    exit;
                }
                flash('error', 'Le paiement en ligne est momentanément indisponible. Votre commande est enregistrée : nous vous contacterons.');
            }
            redirect('commande/confirmation/' . $number, ['t' => $token]);
        }
        keep_old();
    }

    $prefill = $u ?: [];
    render('checkout', [
        'title' => 'Finaliser la commande',
        'cart' => $cart,
        'methods' => $methods,
        'errors' => $errors,
        'u' => $u,
        'prefill' => $prefill,
    ]);
    clear_old();
}

function notify_new_order(array $order): void
{
    $items = all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]);
    $rows = '';
    foreach ($items as $it) {
        $rows .= '<tr><td style="padding:6px 0">' . e($it['product_name']) . ' × ' . (int)$it['quantity'] . '</td><td align="right">' . e(money($it['line_total'])) . '</td></tr>';
    }
    $body = '<p>Bonjour ' . e($order['first_name']) . ',</p><p>Merci pour votre commande <strong>' . e($order['order_number']) . '</strong>. Voici le récapitulatif :</p>'
        . '<table width="100%" style="font-size:14px">' . $rows
        . '<tr><td style="padding-top:10px">Livraison</td><td align="right">' . e(money($order['shipping'])) . '</td></tr>'
        . '<tr><td><strong>Total</strong></td><td align="right"><strong>' . e(money($order['total'])) . '</strong></td></tr></table>'
        . '<p>Mode de paiement : ' . e(payment_method_label($order['payment_method'])) . '</p>';
    if ($order['payment_method'] === 'bank' && setting('bank_details')) {
        $body .= '<p><strong>Coordonnées bancaires :</strong><br>' . nl2br(e(setting('bank_details'))) . '<br>Référence à indiquer : ' . e($order['order_number']) . '</p>';
    }
    $body .= '<p>Notre équipe vous contactera pour confirmer la livraison.</p>';
    send_mail($order['email'], 'Confirmation de commande ' . $order['order_number'], $body);
    if (admin_email()) {
        send_mail(admin_email(), 'Nouvelle commande ' . $order['order_number'],
            '<p>Nouvelle commande de ' . e($order['first_name'] . ' ' . $order['last_name']) . ' (' . e($order['phone']) . ') — total ' . e(money($order['total'])) . '.</p>'
            . '<p><a href="' . e(abs_url('admin/commandes/' . $order['id'])) . '">Voir dans l\'administration</a></p>', $order['email']);
    }
}

function order_success(string $number): void
{
    $order = one('SELECT * FROM orders WHERE order_number = ?', [$number]);
    $u = user();
    if (!$order || (!hash_equals($order['access_token'], (string)($_GET['t'] ?? '')) && (!$u || (int)$order['user_id'] !== (int)$u['id']))) {
        not_found();
    }
    render('order-success', [
        'title' => 'Commande confirmée',
        'order' => $order,
        'items' => all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]),
    ]);
}

function konnect_return(): void
{
    $order = one('SELECT * FROM orders WHERE order_number = ?', [(string)($_GET['o'] ?? '')]);
    if (!$order || !hash_equals($order['access_token'], (string)($_GET['t'] ?? ''))) not_found();
    $ref = (string)($_GET['payment_ref'] ?? $order['payment_ref'] ?? '');
    if ($ref !== '' && $order['payment_status'] !== 'paid') {
        $status = konnect_status($ref);
        if ($status === 'completed') {
            q('UPDATE orders SET payment_status = "paid", payment_ref = ?, status = IF(status = "new", "confirmed", status) WHERE id = ?', [$ref, $order['id']]);
            flash('success', 'Paiement reçu, merci !');
        } elseif ($status !== null && $status !== 'pending') {
            q('UPDATE orders SET payment_status = "failed" WHERE id = ?', [$order['id']]);
            flash('error', 'Le paiement n\'a pas abouti. Vous pouvez nous contacter pour finaliser votre commande.');
        }
    }
    redirect('commande/confirmation/' . $order['order_number'], ['t' => $order['access_token']]);
}

/* ---------------- Devis ---------------- */
function quote_add_action(): void
{
    csrf_check();
    $ok = quote_add((int)input('product_id'), (int)input('qty', '1'));
    if (is_ajax()) {
        json_out(['ok' => $ok, 'count' => quote_count(), 'message' => $ok ? 'Ajouté à votre demande de devis' : 'Produit introuvable']);
    }
    flash($ok ? 'success' : 'error', $ok ? 'Produit ajouté à votre demande de devis.' : 'Produit introuvable.');
    redirect('devis');
}

function quote_update_action(): void
{
    csrf_check();
    if (isset($_POST['remove'])) {
        quote_set((int)$_POST['remove'], 0);
    } else {
        foreach ((array)($_POST['qty'] ?? []) as $id => $qty) quote_set((int)$id, (int)$qty);
    }
    redirect('devis');
}

function quote_page(): void
{
    $u = user();
    $errors = [];
    // Ajout direct via ?produit=slug
    if (!is_post() && !empty($_GET['produit'])) {
        $p = one('SELECT id FROM products WHERE slug = ? AND active = 1', [(string)$_GET['produit']]);
        if ($p && !isset(quote_raw()[$p['id']])) quote_add((int)$p['id']);
        redirect('devis');
    }
    if (is_post()) {
        csrf_check();
        $f = [];
        foreach (['name', 'company', 'email', 'phone', 'city', 'message'] as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
        if ($f['name'] === '') $errors['name'] = 'Nom obligatoire.';
        if (!valid_email($f['email'])) $errors['email'] = 'E-mail invalide.';
        if ($f['phone'] === '') $errors['phone'] = 'Téléphone obligatoire.';
        $items = quote_details();
        if (!$items && $f['message'] === '') $errors['message'] = 'Ajoutez des produits ou décrivez votre besoin.';
        if (!empty($_POST['website'])) $errors['name'] = 'Erreur.'; // honeypot
        if (!$errors && !throttle('quote', 15)) $errors['message'] = 'Merci de patienter quelques secondes avant de renvoyer.';
        if (!$errors) {
            $number = generate_number('DEV');
            q('INSERT INTO quotes (quote_number,user_id,name,company,email,phone,city,message) VALUES (?,?,?,?,?,?,?,?)', [
                $number, $u['id'] ?? null, $f['name'], $f['company'] ?: null, $f['email'], $f['phone'], $f['city'] ?: null, $f['message'] ?: null,
            ]);
            $qid = (int)db()->lastInsertId();
            $list = '';
            foreach ($items as $it) {
                q('INSERT INTO quote_items (quote_id,product_id,product_name,quantity) VALUES (?,?,?,?)', [$qid, $it['product']['id'], $it['product']['name'], $it['qty']]);
                $list .= '<li>' . e($it['product']['name']) . ' × ' . (int)$it['qty'] . '</li>';
            }
            $_SESSION['quote'] = [];
            send_mail($f['email'], 'Votre demande de devis ' . $number,
                '<p>Bonjour ' . e($f['name']) . ',</p><p>Nous avons bien reçu votre demande de devis <strong>' . e($number) . '</strong>. Un conseiller vous répondra sous 24 à 48 h ouvrées.</p>' . ($list ? '<ul>' . $list . '</ul>' : ''));
            if (admin_email()) {
                send_mail(admin_email(), 'Nouvelle demande de devis ' . $number,
                    '<p><strong>' . e($f['name']) . '</strong> ' . e($f['company']) . ' — ' . e($f['phone']) . ' — ' . e($f['email']) . '</p>' . ($list ? '<ul>' . $list . '</ul>' : '')
                    . '<p>' . nl2br(e($f['message'])) . '</p><p><a href="' . e(abs_url('admin/devis/' . $qid)) . '">Voir dans l\'administration</a></p>', $f['email']);
            }
            clear_old();
            redirect('devis/merci/' . $number);
        }
        keep_old();
    }
    render('quote', [
        'title' => 'Demande de devis',
        'items' => quote_details(),
        'errors' => $errors,
        'u' => $u,
    ]);
    clear_old();
}

function quote_thanks(string $number): void
{
    render('quote-thanks', ['title' => 'Demande envoyée', 'number' => $number]);
}

function search_suggest(): void
{
    $qs = trim((string)($_GET['q'] ?? ''));
    if (mb_strlen($qs) < 2) json_out(['items' => []]);
    $like = '%' . $qs . '%';
    $rows = all(product_select() . ' WHERE p.active = 1 AND (p.name LIKE ? OR p.brand LIKE ? OR p.reference LIKE ?) ORDER BY p.featured DESC, p.views DESC LIMIT 6', [$like, $like, $like]);
    $items = array_map(fn($p) => [
        'name'  => $p['name'],
        'url'   => product_url($p),
        'image' => product_main_image($p),
        'price' => product_is_quote($p) ? 'Sur devis' : money(product_price($p)),
        'cat'   => $p['category_name'],
    ], $rows);
    json_out(['items' => $items, 'all' => url('boutique', ['q' => $qs])]);
}
