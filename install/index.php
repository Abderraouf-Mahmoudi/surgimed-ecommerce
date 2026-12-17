<?php
/**
 * Installeur SurgiMed
 * Navigateur : https://votre-site.tn/install/
 * Ligne de commande : php install/index.php --host=localhost --db=surgimed --user=root --pass= --admin-email=... --admin-pass=... [--demo]
 */
declare(strict_types=1);
$root = dirname(__DIR__);
$cli = PHP_SAPI === 'cli';

function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }

function slug_of(string $s): string
{
    if (function_exists('transliterator_transliterate')) $s = transliterator_transliterate('Any-Latin; Latin-ASCII; Lower()', $s);
    else $s = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $s) ?: $s);
    return trim(preg_replace('/[^a-z0-9]+/', '-', $s), '-');
}

function run_install(array $in, string $root): array
{
    // Crée la base si elle n'existe pas (utile en local / XAMPP ; ignoré si l'hébergeur l'interdit)
    try {
        $tmp = new PDO(sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $in['host'], (int)$in['port']), $in['user'], $in['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $tmp->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '', $in['db']) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $tmp = null;
    } catch (Throwable $e) {
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $in['host'], (int)$in['port'], $in['db']);
    $pdo = new PDO($dsn, $in['user'], $in['pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    // Schéma
    $sql = preg_replace('/^--.*$/m', '', (string)file_get_contents(__DIR__ . '/schema.sql'));
    foreach (explode(';', $sql) as $stmt) {
        if (trim($stmt) !== '') $pdo->exec($stmt);
    }
    $seed = require __DIR__ . '/seed.php';
    $log = [];

    // Admin
    $st = $pdo->prepare('INSERT INTO admins (name, email, password_hash) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), name = VALUES(name)');
    $st->execute([$in['admin_name'] ?: 'Administrateur', $in['admin_email'], password_hash($in['admin_pass'], PASSWORD_DEFAULT)]);
    $log[] = 'Compte administrateur prêt (' . $in['admin_email'] . ')';

    // Paramètres (sans écraser l'existant)
    $st = $pdo->prepare('INSERT IGNORE INTO settings (`key`, `value`) VALUES (?, ?)');
    foreach ($seed['settings'] as $k => $v) $st->execute([$k, $v]);
    if (!empty($in['admin_email'])) $pdo->prepare('UPDATE settings SET `value` = ? WHERE `key` = "notify_email" AND (`value` = "" OR `value` IS NULL)')->execute([$in['admin_email']]);
    $log[] = 'Paramètres par défaut enregistrés';

    // Catégories
    $catIds = [];
    if ((int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn() === 0) {
        $ins = $pdo->prepare('INSERT INTO categories (parent_id, name, slug, description, icon, image, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)');
        foreach ($seed['categories'] as $i => [$name, $icon, $img, $desc, $subs]) {
            $ins->execute([null, $name, slug_of($name), $desc, $icon, $img, $i]);
            $pid = (int)$pdo->lastInsertId();
            foreach ($subs as $j => $sub) {
                $slug = slug_of($sub);
                if ($pdo->query('SELECT COUNT(*) FROM categories WHERE slug = ' . $pdo->quote($slug))->fetchColumn()) $slug .= '-' . slug_of($name);
                $ins->execute([$pid, $sub, $slug, null, null, null, $j]);
                $catIds[$sub] = (int)$pdo->lastInsertId();
            }
        }
        $log[] = count($seed['categories']) . ' catégories créées avec leurs sous-catégories';
    } else {
        foreach ($pdo->query('SELECT id, name FROM categories') as $r) $catIds[$r['name']] = (int)$r['id'];
    }

    // Produits de démonstration
    if (!empty($in['demo']) && (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn() === 0) {
        $ins = $pdo->prepare('INSERT INTO products (category_id, name, slug, brand, reference, price_mode, price, on_sale, sale_price, stock_status, featured, short_description, description, specifications, length_cm, width_cm, height_cm, weight_kg)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
        $img = $pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (?, ?, ?)');
        foreach ($seed['products'] as [$cat, $name, $brand, $ref, $mode, $price, $sale, $stock, $feat, $imgs, $short, $desc, $specs, $L, $W, $H, $kg]) {
            $ins->execute([$catIds[$cat] ?? null, $name, slug_of($name), $brand, $ref, $mode, $price, $sale ? 1 : 0, $sale, $stock, $feat, $short, $desc, $specs, $L, $W, $H, $kg]);
            $pid = (int)$pdo->lastInsertId();
            foreach ($imgs as $k => $f) $img->execute([$pid, 'products/demo/' . $f . '.jpg', $k]);
        }
        $log[] = count($seed['products']) . ' produits de démonstration ajoutés';
    }

    // config.php
    $config = "<?php\nreturn " . var_export([
        'db' => ['host' => $in['host'], 'port' => (int)$in['port'], 'name' => $in['db'], 'user' => $in['user'], 'pass' => $in['pass'], 'charset' => 'utf8mb4'],
        'base_url' => rtrim($in['base_url'] ?? '', '/'),
        'debug' => false,
    ], true) . ";\n";
    if (file_put_contents($root . '/config.php', $config) === false) throw new RuntimeException('Impossible d\'écrire config.php (droits en écriture ?)');
    @chmod($root . '/config.php', 0640);
    file_put_contents(__DIR__ . '/.lock', date('c'));
    $log[] = 'Fichier config.php créé';
    return $log;
}

/* ---------------- CLI ---------------- */
if ($cli) {
    $o = getopt('', ['host::', 'port::', 'db::', 'user::', 'pass::', 'admin-name::', 'admin-email:', 'admin-pass:', 'base-url::', 'demo']);
    try {
        $log = run_install([
            'host' => $o['host'] ?? 'localhost', 'port' => $o['port'] ?? 3306, 'db' => $o['db'] ?? 'surgimed', 'user' => $o['user'] ?? 'root', 'pass' => $o['pass'] ?? '',
            'admin_name' => $o['admin-name'] ?? 'Administrateur', 'admin_email' => $o['admin-email'], 'admin_pass' => $o['admin-pass'],
            'base_url' => $o['base-url'] ?? '', 'demo' => isset($o['demo']),
        ], $root);
        echo implode(PHP_EOL, $log), PHP_EOL, "Installation terminée.", PHP_EOL;
    } catch (Throwable $e) {
        fwrite(STDERR, 'Erreur : ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
    exit;
}

/* ---------------- Web ---------------- */
$locked = is_file(__DIR__ . '/.lock') && is_file($root . '/config.php');
$errors = [];
$log = null;
$in = ['host' => 'localhost', 'port' => '3306', 'db' => '', 'user' => '', 'pass' => '', 'admin_name' => 'Administrateur', 'admin_email' => '', 'admin_pass' => '', 'base_url' => '', 'demo' => '1'];
if (!$locked && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    foreach ($in as $k => $_) $in[$k] = trim((string)($_POST[$k] ?? ''));
    $in['demo'] = isset($_POST['demo']) ? '1' : '';
    if ($in['db'] === '' || $in['user'] === '') $errors[] = 'Base de données et utilisateur obligatoires.';
    if (!filter_var($in['admin_email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'E-mail administrateur invalide.';
    if (strlen($in['admin_pass']) < 8) $errors[] = 'Mot de passe administrateur : 8 caractères minimum.';
    if (!$errors) {
        try {
            $log = run_install($in, $root);
            $locked = true;
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
        }
    }
}
$base = rtrim(str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME']))), '/');
?><!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Installation SurgiMed</title>
<style>
body{font-family:system-ui,Segoe UI,Roboto,sans-serif;background:linear-gradient(135deg,#eaf6ff,#f1ebff);margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;color:#0b1437;padding:30px 14px}
.box{background:#fff;max-width:620px;width:100%;border-radius:22px;padding:36px;box-shadow:0 30px 70px -20px rgba(30,50,140,.3)}
h1{margin:0 0 6px;background:linear-gradient(90deg,#22c1f1,#3b5bfd,#b44cf2);-webkit-background-clip:text;background-clip:text;color:transparent}
h3{margin:26px 0 10px;font-size:15px;text-transform:uppercase;letter-spacing:.08em;color:#5d6b8a}
label{display:block;font-weight:600;font-size:14px;margin:10px 0 4px}
input[type=text],input[type=password],input[type=email]{width:100%;padding:11px 13px;border:1.5px solid #e5eaf3;border-radius:10px;font:inherit;box-sizing:border-box}
.row{display:grid;grid-template-columns:2fr 1fr;gap:12px}
button,.btn{display:inline-block;margin-top:24px;background:linear-gradient(120deg,#22c1f1,#3b5bfd 55%,#b44cf2);color:#fff;border:0;border-radius:99px;padding:13px 26px;font-weight:700;font-size:15px;cursor:pointer;text-decoration:none}
.err{background:#fff0f2;color:#c42841;padding:12px 14px;border-radius:10px;margin:10px 0}
.ok{background:#e8fbf4;color:#0b8a64;padding:12px 14px;border-radius:10px;margin:6px 0}
small{color:#5d6b8a}
</style></head><body><div class="box">
<h1>Installation SurgiMed</h1>
<?php if ($locked): ?>
  <?php if ($log): foreach ($log as $l): ?><div class="ok">✓ <?= h($l) ?></div><?php endforeach; endif; ?>
  <p><strong>Le site est installé.</strong> Pour des raisons de sécurité, <strong>supprimez maintenant le dossier <code>install/</code></strong> de votre hébergement (via FTP / FileZilla).</p>
  <a class="btn" href="<?= h($base) ?>/">Voir le site</a> &nbsp; <a class="btn" href="<?= h($base) ?>/admin">Administration</a>
<?php else: ?>
  <p><small>Renseignez les accès à la base MySQL créée dans votre espace client OVH (Hébergement → Bases de données).</small></p>
  <?php foreach ($errors as $er): ?><div class="err"><?= h($er) ?></div><?php endforeach; ?>
  <form method="post">
    <h3>Base de données</h3>
    <div class="row"><div><label>Serveur</label><input type="text" name="host" value="<?= h($in['host']) ?>" placeholder="xxxx.mysql.db"></div><div><label>Port</label><input type="text" name="port" value="<?= h($in['port']) ?>"></div></div>
    <label>Nom de la base</label><input type="text" name="db" value="<?= h($in['db']) ?>" required>
    <label>Utilisateur</label><input type="text" name="user" value="<?= h($in['user']) ?>" required>
    <label>Mot de passe</label><input type="password" name="pass" value="<?= h($in['pass']) ?>">
    <h3>Site</h3>
    <label>Adresse du site <small>(ex : https://www.surgimed.tn — facultatif)</small></label><input type="text" name="base_url" value="<?= h($in['base_url']) ?>">
    <h3>Compte administrateur</h3>
    <label>Nom</label><input type="text" name="admin_name" value="<?= h($in['admin_name']) ?>">
    <label>E-mail</label><input type="email" name="admin_email" value="<?= h($in['admin_email']) ?>" required>
    <label>Mot de passe <small>(8 caractères min.)</small></label><input type="password" name="admin_pass" required>
    <label style="display:flex;gap:8px;align-items:center;margin-top:16px"><input type="checkbox" name="demo" value="1" <?= $in['demo'] ? 'checked' : '' ?>> Importer les produits de démonstration (modifiables / supprimables ensuite)</label>
    <button type="submit">Installer SurgiMed</button>
  </form>
<?php endif; ?>
</div></body></html>
