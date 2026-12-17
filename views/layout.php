<?php
$siteName = setting('site_name', 'SurgiMed');
$cats = category_tree();
$u = user();
$phone = setting('contact_phone', '+216 00 000 000');
$email = setting('contact_email', 'contact@surgimed.tn');
$pageTitle = isset($title) ? $title . (str_contains($title, $siteName) ? '' : ' | ' . $siteName) : $siteName;
$metaDesc = $meta_description ?? setting('meta_description', 'SurgiMed : vente de matériel médical et biomédical pour professionnels de santé. Diagnostic, mobilier médical, instrumentation, consommables, urgence. Devis rapide et livraison.');
?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e(mb_substr(strip_tags((string)$metaDesc), 0, 160)) ?>">
<meta name="theme-color" content="#3b5bfd">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e(mb_substr(strip_tags((string)$metaDesc), 0, 160)) ?>">
<meta property="og:type" content="website">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/style.css') ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
</head>
<body>
<div class="page-progress" id="pageProgress"></div>

<div class="topbar">
  <div class="container topbar-inner">
    <div class="topbar-left">
      <span><?= icon('truck', 'ico sm') ?> <?= e(setting('topbar_text', 'Livraison partout en Tunisie sous 24 à 72 h')) ?></span>
      <span class="hide-sm"><?= icon('shield', 'ico sm') ?> Paiement sécurisé</span>
    </div>
    <div class="topbar-right">
      <a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= icon('phone', 'ico sm') ?> <?= e($phone) ?></a>
      <a href="mailto:<?= e($email) ?>" class="hide-sm"><?= icon('mail', 'ico sm') ?> <?= e($email) ?></a>
    </div>
  </div>
</div>

<header class="header" id="header">
  <div class="container header-inner">
    <button class="icon-btn burger" id="burger" aria-label="Menu"><?= icon('menu') ?></button>
    <a href="<?= url('/') ?>" class="brand" aria-label="<?= e($siteName) ?> - accueil">
      <img src="<?= asset('img/logo-icon.png') ?>" alt="" width="42" height="47">
      <span class="brand-text"><strong>SurgiMed</strong><small>Medical Services</small></span>
    </a>

    <form class="search" action="<?= url('boutique') ?>" method="get" role="search" autocomplete="off">
      <?= icon('search') ?>
      <input type="search" name="q" placeholder="Rechercher un produit, une marque, une référence…" value="<?= e($_GET['q'] ?? '') ?>" id="searchInput">
      <button type="submit" class="btn btn-sm btn-grad">Rechercher</button>
      <div class="search-suggest" id="searchSuggest"></div>
    </form>

    <nav class="header-actions">
      <button type="button" class="hact search-toggle" id="searchToggle" aria-label="Rechercher"><?= icon('search') ?></button>
      <a href="<?= url('devis') ?>" class="hact" title="Ma demande de devis">
        <?= icon('doc') ?><span class="badge" data-quote-count <?= quote_count() ? '' : 'hidden' ?>><?= quote_count() ?></span>
        <em>Devis</em>
      </a>
      <a href="<?= url($u ? 'mon-compte' : 'connexion') ?>" class="hact" title="Mon compte">
        <?= icon('user') ?><em><?= $u ? e($u['first_name']) : 'Compte' ?></em>
      </a>
      <a href="<?= url('panier') ?>" class="hact cart-link" title="Mon panier">
        <?= icon('cart') ?><span class="badge" data-cart-count <?= cart_count() ? '' : 'hidden' ?>><?= cart_count() ?></span>
        <em>Panier</em>
      </a>
    </nav>
  </div>

  <nav class="mainnav" id="mainnav">
    <div class="container mainnav-inner">
      <div class="mainnav-head">
        <span>Menu</span>
        <button class="icon-btn" id="navClose" aria-label="Fermer"><?= icon('x') ?></button>
      </div>
      <ul class="menu">
        <li class="has-mega">
          <a href="<?= url('boutique') ?>" class="<?= is_active('/boutique') || is_active('/categorie') ? 'active' : '' ?>"><?= icon('grid', 'ico sm') ?> Catégories <?= icon('chev', 'ico xs chev') ?></a>
          <div class="mega">
            <div class="mega-grid">
              <?php foreach ($cats as $c): ?>
              <div class="mega-col">
                <a class="mega-title" href="<?= url('categorie/' . $c['slug']) ?>"><span class="mega-ico"><?= icon($c['icon'] ?: 'box') ?></span><?= e($c['name']) ?></a>
                <?php foreach ($c['children'] as $ch): ?>
                <a class="mega-link" href="<?= url('categorie/' . $ch['slug']) ?>"><?= e($ch['name']) ?></a>
                <?php endforeach; ?>
              </div>
              <?php endforeach; ?>
            </div>
          </div>
        </li>
        <li><a href="<?= url('boutique') ?>" class="<?= current_path() === '/boutique' && empty($_GET['type']) ? 'active' : '' ?>">Tous les produits</a></li>
        <li><a href="<?= url('promotions') ?>" class="promo-link <?= is_active('/promotions') ? 'active' : '' ?>"><?= icon('tag', 'ico sm') ?> Promotions</a></li>
        <li><a href="<?= url('boutique', ['type' => 'devis']) ?>" class="<?= ($_GET['type'] ?? '') === 'devis' ? 'active' : '' ?>">Équipements sur devis</a></li>
        <li><a href="<?= url('devis') ?>" class="<?= is_active('/devis') ? 'active' : '' ?>">Demande de devis</a></li>
        <li><a href="<?= url('a-propos') ?>" class="<?= is_active('/a-propos') ? 'active' : '' ?>">À propos</a></li>
        <li><a href="<?= url('contact') ?>" class="<?= is_active('/contact') ? 'active' : '' ?>">Contact</a></li>
      </ul>
      <div class="mobile-cats">
        <?php foreach ($cats as $c): ?>
        <details>
          <summary><span class="mega-ico"><?= icon($c['icon'] ?: 'box') ?></span><?= e($c['name']) ?></summary>
          <a href="<?= url('categorie/' . $c['slug']) ?>">Tout voir</a>
          <?php foreach ($c['children'] as $ch): ?><a href="<?= url('categorie/' . $ch['slug']) ?>"><?= e($ch['name']) ?></a><?php endforeach; ?>
        </details>
        <?php endforeach; ?>
      </div>
    </div>
  </nav>
</header>
<div class="nav-overlay" id="navOverlay"></div>

<?php foreach (['success', 'error', 'info'] as $ft): if ($m = flash($ft)): ?>
<div class="toast toast-<?= $ft ?> show" role="status"><?= icon($ft === 'error' ? 'x' : 'check') ?><span><?= e($m) ?></span><button class="toast-close" aria-label="Fermer">&times;</button></div>
<?php endif; endforeach; ?>

<main id="main">
<?= $content ?>
</main>

<section class="newsletter">
  <div class="container newsletter-inner reveal">
    <div>
      <h3>Restez informé de nos nouveautés</h3>
      <p>Offres professionnelles, nouveaux équipements et promotions exclusives.</p>
    </div>
    <form action="<?= url('newsletter') ?>" method="post" class="newsletter-form" data-ajax>
      <?= csrf_field() ?>
      <input type="email" name="email" placeholder="Votre adresse e-mail" required>
      <button class="btn btn-light" type="submit">S'inscrire <?= icon('arrow', 'ico sm') ?></button>
    </form>
  </div>
</section>

<footer class="footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a href="<?= url('/') ?>" class="brand brand-light">
        <img src="<?= asset('img/logo-icon.png') ?>" alt="" width="42" height="47">
        <span class="brand-text"><strong>SurgiMed</strong><small>Medical Services</small></span>
      </a>
      <p><?= e(setting('footer_text', 'Votre partenaire en équipements médicaux et biomédicaux : cliniques, hôpitaux, cabinets et laboratoires.')) ?></p>
      <div class="socials">
        <?php foreach (['facebook', 'instagram', 'linkedin', 'whatsapp'] as $s): if ($link = setting('social_' . $s)): ?>
        <a href="<?= e($s === 'whatsapp' && !str_starts_with($link, 'http') ? 'https://wa.me/' . preg_replace('/\D/', '', $link) : $link) ?>" target="_blank" rel="noopener" aria-label="<?= $s ?>"><?= icon($s) ?></a>
        <?php endif; endforeach; ?>
      </div>
    </div>
    <div>
      <h4>Catégories</h4>
      <ul>
        <?php foreach ($cats as $c): ?><li><a href="<?= url('categorie/' . $c['slug']) ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h4>Informations</h4>
      <ul>
        <li><a href="<?= url('a-propos') ?>">À propos</a></li>
        <li><a href="<?= url('livraison') ?>">Livraison &amp; retours</a></li>
        <li><a href="<?= url('cgv') ?>">Conditions générales de vente</a></li>
        <li><a href="<?= url('mentions-legales') ?>">Mentions légales</a></li>
        <li><a href="<?= url('devis') ?>">Demande de devis</a></li>
        <li><a href="<?= url('mon-compte') ?>">Mon compte</a></li>
      </ul>
    </div>
    <div>
      <h4>Contact</h4>
      <ul class="contact-list">
        <li><?= icon('pin', 'ico sm') ?> <?= e(setting('contact_address', 'Tunis, Tunisie')) ?></li>
        <li><?= icon('phone', 'ico sm') ?> <a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a></li>
        <li><?= icon('mail', 'ico sm') ?> <a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
        <li><?= icon('clock', 'ico sm') ?> <?= e(setting('opening_hours', 'Lun – Sam : 8h30 – 18h00')) ?></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <span>© <?= date('Y') ?> <?= e($siteName) ?> — Tous droits réservés.</span>
    <span class="pay-icons"><?= icon('cash', 'ico sm') ?> À la livraison <?= icon('bank', 'ico sm') ?> Virement <?= icon('card', 'ico sm') ?> Carte bancaire</span>
  </div>
</footer>

<?php if ($wa = setting('social_whatsapp')): ?>
<a class="wa-float" href="<?= e(str_starts_with($wa, 'http') ? $wa : 'https://wa.me/' . preg_replace('/\D/', '', $wa)) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= icon('whatsapp') ?></a>
<?php endif; ?>
<button class="to-top" id="toTop" aria-label="Haut de page"><?= icon('chev', 'ico') ?></button>

<div class="mini-cart" id="miniCart" aria-live="polite">
  <img src="" alt="" id="miniCartImg">
  <div><strong id="miniCartTitle">Ajouté au panier</strong><span id="miniCartName"></span></div>
  <a href="<?= url('panier') ?>" class="btn btn-sm btn-grad" id="miniCartLink">Voir le panier</a>
</div>

<script>window.SURGIMED = { base: <?= json_encode(base_path()) ?>, csrf: <?= json_encode(csrf_token()) ?> };</script>
<script src="<?= asset('js/app.js') ?>" defer></script>
</body>
</html>
