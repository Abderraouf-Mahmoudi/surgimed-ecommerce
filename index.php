<?php
declare(strict_types=1);

require __DIR__ . '/app/bootstrap.php';
require APP . '/controllers/shop.php';
require APP . '/controllers/account.php';
require APP . '/controllers/pages.php';

$path = current_path();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($path === '/admin' || str_starts_with($path, '/admin/')) {
    require APP . '/controllers/admin.php';
    admin_dispatch(substr($path, 6) ?: '/', $method);
    exit;
}

$routes = [
    ['GET',  '#^/$#',                                   'home'],
    ['GET',  '#^/boutique$#',                           'shop'],
    ['GET',  '#^/promotions$#',                         'promotions'],
    ['GET',  '#^/api/recherche$#',                      'search_suggest'],
    ['GET',  '#^/categorie/([a-z0-9-]+)$#',             'category'],
    ['GET',  '#^/produit/([a-z0-9-]+)$#',               'product'],
    ['GET',  '#^/panier$#',                             'cart_page'],
    ['POST', '#^/panier/ajouter$#',                     'cart_add_action'],
    ['POST', '#^/panier/maj$#',                         'cart_update_action'],
    ['ANY',  '#^/commande$#',                           'checkout'],
    ['GET',  '#^/commande/confirmation/([A-Z0-9-]+)$#', 'order_success'],
    ['GET',  '#^/paiement/konnect/retour$#',            'konnect_return'],
    ['ANY',  '#^/devis$#',                              'quote_page'],
    ['POST', '#^/devis/ajouter$#',                      'quote_add_action'],
    ['POST', '#^/devis/maj$#',                          'quote_update_action'],
    ['GET',  '#^/devis/merci/([A-Z0-9-]+)$#',           'quote_thanks'],
    ['ANY',  '#^/connexion$#',                          'login'],
    ['ANY',  '#^/inscription$#',                        'register'],
    ['POST', '#^/deconnexion$#',                        'logout'],
    ['ANY',  '#^/mon-compte$#',                         'account'],
    ['GET',  '#^/mon-compte/commande/([A-Z0-9-]+)$#',   'account_order'],
    ['ANY',  '#^/contact$#',                            'contact'],
    ['POST', '#^/newsletter$#',                         'newsletter'],
    ['GET',  '#^/(a-propos|livraison|cgv|mentions-legales)$#', 'static_page'],
];

try {
    foreach ($routes as [$m, $re, $fn]) {
        if (($m === 'ANY' || $m === $method) && preg_match($re, $path, $mm)) {
            array_shift($mm);
            $fn(...$mm);
            exit;
        }
    }
    not_found();
} catch (Throwable $e) {
    error_log((string)$e);
    http_response_code(500);
    if (!empty($GLOBALS['config']['debug'])) {
        echo '<pre>' . e((string)$e) . '</pre>';
    } else {
        echo '<h1 style="font-family:sans-serif">Une erreur est survenue. Merci de réessayer plus tard.</h1>';
    }
}
