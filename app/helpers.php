<?php
declare(strict_types=1);

/* ---------- URLs ---------- */
function base_path(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '/');
    }
    return $b;
}

function url(string $path = '', array $query = []): string
{
    $u = base_path() . '/' . ltrim($path, '/');
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

function abs_url(string $path = '', array $query = []): string
{
    $base = rtrim((string)($GLOBALS['config']['base_url'] ?? ''), '/');
    if ($base === '') {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        $base = ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . base_path();
    }
    $u = $base . '/' . ltrim($path, '/');
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}

function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return base_path() . '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function upload_url(?string $path): string
{
    if (!$path) {
        return base_path() . '/assets/img/placeholder.svg';
    }
    if (preg_match('#^https?://#', $path)) {
        return $path;
    }
    return base_path() . '/uploads/' . ltrim($path, '/');
}

function current_path(): string
{
    $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $b = base_path();
    if ($b !== '' && str_starts_with($uri, $b)) {
        $uri = substr($uri, strlen($b));
    }
    $uri = '/' . trim(rawurldecode($uri), '/');
    return $uri;
}

function is_active(string $prefix): bool
{
    $p = current_path();
    return $prefix === '/' ? $p === '/' : str_starts_with($p, $prefix);
}

function redirect(string $path, array $query = []): never
{
    $to = preg_match('#^https?://#', $path) ? $path : url($path, $query);
    header('Location: ' . $to);
    exit;
}

function back(string $fallback = '/'): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($ref && parse_url($ref, PHP_URL_HOST) === $host) {
        header('Location: ' . $ref);
        exit;
    }
    redirect($fallback);
}

/* ---------- Output ---------- */
function e($v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function render(string $view, array $data = [], ?string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require VIEWS . '/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
        return;
    }
    require VIEWS . '/' . $layout . '.php';
}

function partial(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require VIEWS . '/partials/' . $view . '.php';
}

/** Texte simple -> HTML : paragraphes, listes "- ", titres "## ", **gras** */
function format_text(?string $txt): string
{
    $txt = trim((string)$txt);
    if ($txt === '') {
        return '';
    }
    $lines = preg_split('/\r\n|\r|\n/', $txt);
    $html = '';
    $para = [];
    $list = [];
    $flushP = function () use (&$para, &$html) {
        if ($para) {
            $html .= '<p>' . implode('<br>', $para) . '</p>';
            $para = [];
        }
    };
    $flushL = function () use (&$list, &$html) {
        if ($list) {
            $html .= '<ul>' . implode('', array_map(fn($l) => "<li>$l</li>", $list)) . '</ul>';
            $list = [];
        }
    };
    foreach ($lines as $line) {
        $t = trim($line);
        $inline = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($t));
        if ($t === '') {
            $flushP();
            $flushL();
        } elseif (preg_match('/^[-•*]\s+(.*)$/u', $t, $m)) {
            $flushP();
            $list[] = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($m[1]));
        } elseif (preg_match('/^#{1,3}\s+(.*)$/u', $t, $m)) {
            $flushP();
            $flushL();
            $html .= '<h3>' . e($m[1]) . '</h3>';
        } else {
            $flushL();
            $para[] = $inline;
        }
    }
    $flushP();
    $flushL();
    return $html;
}

/** "Clé: valeur" par ligne -> tableau */
function parse_specs(?string $txt): array
{
    $out = [];
    foreach (preg_split('/\r\n|\r|\n/', (string)$txt) as $line) {
        $line = trim($line);
        if ($line === '') continue;
        if (str_contains($line, ':')) {
            [$k, $v] = array_map('trim', explode(':', $line, 2));
            $out[] = [$k, $v];
        } else {
            $out[] = [$line, ''];
        }
    }
    return $out;
}

function slugify(string $s): string
{
    $s = trim($s);
    if (function_exists('transliterator_transliterate')) {
        $s = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
    } else {
        $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
    }
    $s = preg_replace('/[^a-z0-9]+/', '-', $s);
    return trim($s, '-') ?: 'item';
}

function unique_slug(string $table, string $name, ?int $ignoreId = null): string
{
    $base = slugify($name);
    $slug = $base;
    $i = 2;
    while (true) {
        $params = [$slug];
        $sql = "SELECT id FROM $table WHERE slug = ?";
        if ($ignoreId) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        if (!one($sql, $params)) {
            return $slug;
        }
        $slug = $base . '-' . $i++;
    }
}

/* ---------- Settings ---------- */
function settings(): array
{
    static $s = null;
    if ($s === null) {
        $s = [];
        try {
            foreach (all('SELECT `key`, `value` FROM settings') as $r) {
                $s[$r['key']] = $r['value'];
            }
        } catch (Throwable $e) {
        }
    }
    return $s;
}

function setting(string $key, $default = '')
{
    $s = settings();
    return (isset($s[$key]) && $s[$key] !== '') ? $s[$key] : $default;
}

function save_setting(string $key, ?string $value): void
{
    q('INSERT INTO settings (`key`, `value`) VALUES (?, ?) ON DUPLICATE KEY UPDATE `value` = VALUES(`value`)', [$key, $value]);
}

/* ---------- Money ---------- */
function money($amount): string
{
    $dec = (int)setting('currency_decimals', '3');
    $sym = setting('currency_symbol', 'DT');
    return number_format((float)$amount, $dec, ',', ' ') . ' ' . $sym;
}

function product_is_quote(array $p): bool
{
    return ($p['price_mode'] ?? 'price') === 'quote' || $p['price'] === null;
}

function product_on_sale(array $p): bool
{
    return !product_is_quote($p) && !empty($p['on_sale']) && $p['sale_price'] !== null && (float)$p['sale_price'] < (float)$p['price'];
}

function product_price(array $p): ?float
{
    if (product_is_quote($p)) return null;
    return product_on_sale($p) ? (float)$p['sale_price'] : (float)$p['price'];
}

function product_discount(array $p): int
{
    if (!product_on_sale($p) || (float)$p['price'] <= 0) return 0;
    return (int)round(100 - ((float)$p['sale_price'] / (float)$p['price']) * 100);
}

function stock_label(string $s): array
{
    return match ($s) {
        'on_order'     => ['Sur commande', 'warn'],
        'out_of_stock' => ['Rupture de stock', 'danger'],
        default        => ['En stock', 'ok'],
    };
}

function product_url(array $p): string
{
    return url('produit/' . $p['slug']);
}

function product_main_image(array $p): string
{
    return upload_url($p['image'] ?? null);
}

/** Requête produits avec image principale + catégorie */
function product_select(): string
{
    return "SELECT p.*, c.name AS category_name, c.slug AS category_slug,
            (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort_order, i.id LIMIT 1) AS image,
            (SELECT path FROM product_images i WHERE i.product_id = p.id ORDER BY i.sort_order, i.id LIMIT 1 OFFSET 1) AS image2
            FROM products p LEFT JOIN categories c ON c.id = p.category_id";
}

/* ---------- Catégories ---------- */
function category_tree(bool $onlyActive = true): array
{
    static $cache = [];
    $k = (int)$onlyActive;
    if (isset($cache[$k])) return $cache[$k];
    $rows = all('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.active = 1) AS product_count
                 FROM categories c ' . ($onlyActive ? 'WHERE c.active = 1 ' : '') . 'ORDER BY c.sort_order, c.name');
    $byParent = [];
    foreach ($rows as $r) {
        $byParent[(int)($r['parent_id'] ?? 0)][] = $r;
    }
    $tree = [];
    foreach ($byParent[0] ?? [] as $root) {
        $root['children'] = $byParent[(int)$root['id']] ?? [];
        $root['total'] = (int)$root['product_count'] + array_sum(array_column($root['children'], 'product_count'));
        $tree[] = $root;
    }
    return $cache[$k] = $tree;
}

function category_ids_with_children(int $id): array
{
    $ids = [$id];
    foreach (all('SELECT id FROM categories WHERE parent_id = ?', [$id]) as $r) {
        $ids[] = (int)$r['id'];
    }
    return $ids;
}

/** Icônes SVG (trait) pour les catégories */
function icon(string $name, string $class = 'ico'): string
{
    $p = [
        'stethoscope' => '<path d="M6 3v6a5 5 0 0 0 10 0V3"/><path d="M11 14v2a5 5 0 0 0 10 0v-3"/><circle cx="21" cy="11" r="2"/><path d="M4 3h4M14 3h4"/>',
        'bed'         => '<path d="M2 18V6"/><path d="M2 14h20v4"/><path d="M22 14v-2a3 3 0 0 0-3-3h-8v5"/><circle cx="6.5" cy="11" r="2"/><path d="M2 18h20"/>',
        'scale'       => '<rect x="3" y="4" width="18" height="16" rx="4"/><path d="M8 9a5 5 0 0 1 8 0"/><path d="M12 9l1.5-2"/>',
        'scissors'    => '<circle cx="6" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M20 4 8.1 15.9M14.5 14.5 20 20M8.1 8.1 12 12"/>',
        'box'         => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
        'siren'       => '<path d="M7 18v-6a5 5 0 0 1 10 0v6"/><path d="M5 21h14v-3H5z"/><path d="M12 2v2M4.2 5.2l1.4 1.4M19.8 5.2l-1.4 1.4M2 12h2M20 12h2"/>',
        'heart'       => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 0 0-7.8 7.8l8.8 8.8 8.8-8.8a5.5 5.5 0 0 0 0-7.8z"/><path d="M3.5 12h4l2-3 3 6 2-3h6"/>',
        'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'drop'        => '<path d="M12 2.7s7 7.3 7 12.3a7 7 0 0 1-14 0c0-5 7-12.3 7-12.3z"/>',
        'truck'       => '<path d="M1 3h15v13H1z"/><path d="M16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'cart'        => '<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/>',
        'doc'         => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>',
        'user'        => '<path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'search'      => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>',
        'phone'       => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2z"/>',
        'mail'        => '<path d="M4 4h16a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z"/><path d="m22 6-10 7L2 6"/>',
        'pin'         => '<path d="M21 10c0 7-9 13-9 13S3 17 3 10a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/>',
        'clock'       => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
        'check'       => '<path d="M20 6 9 17l-5-5"/>',
        'arrow'       => '<path d="M5 12h14M12 5l7 7-7 7"/>',
        'chev'        => '<path d="m9 18 6-6-6-6"/>',
        'x'           => '<path d="M18 6 6 18M6 6l12 12"/>',
        'menu'        => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'trash'       => '<path d="M3 6h18M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
        'card'        => '<rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/>',
        'cash'        => '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
        'bank'        => '<path d="M3 21h18M3 10h18M5 6l7-3 7 3M4 10v11M20 10v11M8 14v3M12 14v3M16 14v3"/>',
        'tag'         => '<path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L2 12V2h10l8.6 8.6a2 2 0 0 1 0 2.8z"/><circle cx="7" cy="7" r="1.5"/>',
        'ruler'       => '<path d="M21.3 15.3 8.7 2.7a1 1 0 0 0-1.4 0L2.7 7.3a1 1 0 0 0 0 1.4l12.6 12.6a1 1 0 0 0 1.4 0l4.6-4.6a1 1 0 0 0 0-1.4z"/><path d="m7.5 10.5 2-2M10.5 13.5l2-2M13.5 16.5l2-2"/>',
        'award'       => '<circle cx="12" cy="8" r="7"/><path d="M8.2 13.9 7 23l5-3 5 3-1.2-9.1"/>',
        'headset'     => '<path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>',
        'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'grid'        => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'settings'    => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 0 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 0 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 0 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 0 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
        'inbox'       => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1z"/>',
        'plus'        => '<path d="M12 5v14M5 12h14"/>',
        'edit'        => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/>',
        'eye'         => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'users'       => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8"/>',
        'folder'      => '<path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/>',
        'external'    => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6M15 3h6v6M10 14 21 3"/>',
        'facebook'    => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram'   => '<rect x="2" y="2" width="20" height="20" rx="5"/><circle cx="12" cy="12" r="4"/><path d="M17.5 6.5h.01"/>',
        'linkedin'    => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-4 0v7h-4v-7a6 6 0 0 1 6-6zM2 9h4v12H2z"/><circle cx="4" cy="4" r="2"/>',
        'whatsapp'    => '<path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l2.1-5.5A8.4 8.4 0 1 1 21 11.5z"/><path d="M9 9.5c0 3 2.5 5.5 5.5 5.5l1.2-1.2-1.7-.9-.8.6a4 4 0 0 1-2.2-2.2l.6-.8-.9-1.7z"/>',
    ];
    $d = $p[$name] ?? $p['box'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/* ---------- Sécurité ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $t = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(419);
        flash('error', 'Session expirée, veuillez réessayer.');
        back();
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function flash(string $type, ?string $msg = null)
{
    if ($msg === null) {
        $m = $_SESSION['_flash'][$type] ?? null;
        unset($_SESSION['_flash'][$type]);
        return $m;
    }
    $_SESSION['_flash'][$type] = $msg;
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function keep_old(): void
{
    $data = $_POST;
    unset($data['password'], $data['password_confirm'], $data['_csrf']);
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

function valid_email(string $e): bool
{
    return (bool)filter_var($e, FILTER_VALIDATE_EMAIL);
}

/** Limitation simple par session (anti-spam formulaires) */
function throttle(string $key, int $seconds = 20): bool
{
    $now = time();
    $last = $_SESSION['_throttle'][$key] ?? 0;
    if ($now - $last < $seconds) return false;
    $_SESSION['_throttle'][$key] = $now;
    return true;
}

/* ---------- Auth client ---------- */
function user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = !empty($_SESSION['user_id']) ? one('SELECT * FROM users WHERE id = ?', [$_SESSION['user_id']]) : null;
    }
    return $u;
}

function require_user(): array
{
    $u = user();
    if (!$u) {
        flash('info', 'Connectez-vous pour accéder à votre espace.');
        redirect('connexion', ['retour' => current_path()]);
    }
    return $u;
}

/* ---------- Auth admin ---------- */
function admin(): ?array
{
    static $a = false;
    if ($a === false) {
        $a = !empty($_SESSION['admin_id']) ? one('SELECT * FROM admins WHERE id = ?', [$_SESSION['admin_id']]) : null;
    }
    return $a;
}

function require_admin(): array
{
    $a = admin();
    if (!$a) {
        redirect('admin/login');
    }
    return $a;
}

/* ---------- Uploads ---------- */
/**
 * Enregistre une image uploadée (jpg/png/webp/gif), la redimensionne si GD dispo.
 * Retourne le chemin relatif à /uploads ou null.
 */
function save_uploaded_image(array $file, string $dir, int $maxW = 1600): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return null;
    }
    if ($file['size'] > 8 * 1024 * 1024) {
        return null;
    }
    $info = @getimagesize($file['tmp_name']);
    $map = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($map[$info[2]])) {
        return null;
    }
    $ext = $map[$info[2]];
    $sub = trim($dir, '/') . '/' . date('Y/m');
    $abs = UPLOADS . '/' . $sub;
    if (!is_dir($abs) && !mkdir($abs, 0755, true)) {
        return null;
    }
    $name = bin2hex(random_bytes(10)) . '.' . $ext;
    $dest = $abs . '/' . $name;

    $resized = false;
    if (function_exists('imagecreatefromstring') && $info[0] > $maxW && $ext !== 'gif') {
        $src = @imagecreatefromstring((string)file_get_contents($file['tmp_name']));
        if ($src) {
            $w = $maxW;
            $h = (int)round($info[1] * $maxW / $info[0]);
            $dst = imagecreatetruecolor($w, $h);
            if ($ext === 'png' || $ext === 'webp') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $w, $h, $info[0], $info[1]);
            $resized = match ($ext) {
                'jpg'  => imagejpeg($dst, $dest, 85),
                'png'  => imagepng($dst, $dest, 7),
                'webp' => imagewebp($dst, $dest, 85),
            };
            imagedestroy($src);
            imagedestroy($dst);
        }
    }
    if (!$resized && !move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }
    @chmod($dest, 0644);
    return $sub . '/' . $name;
}

/** Normalise $_FILES['x'] multiple en liste */
function files_list(string $key): array
{
    if (empty($_FILES[$key])) return [];
    $f = $_FILES[$key];
    if (!is_array($f['name'])) return [$f];
    $out = [];
    foreach ($f['name'] as $i => $n) {
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

function delete_upload(?string $path): void
{
    if (!$path || preg_match('#^https?://#', $path) || str_contains($path, '..')) return;
    $abs = UPLOADS . '/' . ltrim($path, '/');
    if (is_file($abs)) @unlink($abs);
}

/* ---------- Divers ---------- */
function paginate(int $total, int $perPage, int $page): array
{
    $pages = max(1, (int)ceil($total / $perPage));
    $page = max(1, min($page, $pages));
    return ['page' => $page, 'pages' => $pages, 'offset' => ($page - 1) * $perPage, 'per' => $perPage, 'total' => $total];
}

function page_link(int $page): string
{
    $q = $_GET;
    $q['page'] = $page;
    return url(current_path(), $q);
}

function generate_number(string $prefix): string
{
    return $prefix . date('ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
}

function fr_date(?string $dt, bool $time = false): string
{
    if (!$dt) return '';
    $ts = strtotime($dt);
    $m = ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
    $s = date('j', $ts) . ' ' . $m[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
    return $time ? $s . ' à ' . date('H:i', $ts) : $s;
}

function order_status_label(string $s): array
{
    return match ($s) {
        'confirmed' => ['Confirmée', 'info'],
        'shipped'   => ['Expédiée', 'violet'],
        'delivered' => ['Livrée', 'ok'],
        'cancelled' => ['Annulée', 'danger'],
        default     => ['Nouvelle', 'warn'],
    };
}

function payment_status_label(string $s): array
{
    return match ($s) {
        'paid'     => ['Payée', 'ok'],
        'failed'   => ['Échec', 'danger'],
        'refunded' => ['Remboursée', 'info'],
        default    => ['En attente', 'warn'],
    };
}

function quote_status_label(string $s): array
{
    return match ($s) {
        'in_progress' => ['En traitement', 'info'],
        'sent'        => ['Devis envoyé', 'violet'],
        'accepted'    => ['Accepté', 'ok'],
        'closed'      => ['Clôturé', 'muted'],
        default       => ['Nouvelle', 'warn'],
    };
}

function payment_method_label(string $m): string
{
    return match ($m) {
        'cod'     => 'Paiement à la livraison',
        'bank'    => 'Virement bancaire',
        'konnect' => 'Carte bancaire / e-DINAR (en ligne)',
        default   => $m,
    };
}

function payment_methods(): array
{
    $m = [];
    if (setting('pay_cod', '1') === '1') $m['cod'] = ['Paiement à la livraison', 'Espèces ou chèque à la réception de votre commande.', 'cash'];
    if (setting('pay_bank', '1') === '1') $m['bank'] = ['Virement bancaire', 'Le RIB vous est communiqué après la commande.', 'bank'];
    if (setting('pay_konnect', '0') === '1' && setting('konnect_api_key') && setting('konnect_wallet_id')) {
        $m['konnect'] = ['Carte bancaire / e-DINAR', 'Paiement en ligne sécurisé via Konnect.', 'card'];
    }
    return $m;
}

function not_found(): never
{
    http_response_code(404);
    render('404', ['title' => 'Page introuvable']);
    exit;
}

function json_out(array $data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_ajax(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest' || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}
