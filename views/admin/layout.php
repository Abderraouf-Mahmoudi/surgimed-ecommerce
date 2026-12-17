<?php $a = admin(); $nav = [
  ['admin', 'grid', 'Tableau de bord', null],
  ['admin/produits', 'box', 'Articles', null],
  ['admin/categories', 'folder', 'Catégories', null],
  ['admin/commandes', 'cart', 'Commandes', $counts['orders']],
  ['admin/devis', 'doc', 'Devis', $counts['quotes']],
  ['admin/clients', 'users', 'Clients', null],
  ['admin/messages', 'inbox', 'Messages', $counts['messages']],
  ['admin/parametres', 'settings', 'Paramètres', null],
]; $cp = current_path(); ?><!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Administration') ?> · SurgiMed Admin</title>
<meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="adm" data-notif-url="<?= url('admin/notifications') ?>" data-base="<?= url('admin') ?>">
<aside class="sidebar" id="sidebar">
  <a href="<?= url('admin') ?>" class="sb-brand"><img src="<?= asset('img/logo-icon.png') ?>" alt=""><span><strong>SurgiMed</strong><small>Administration</small></span></a>
  <nav class="sb-nav">
    <?php foreach ($nav as [$href, $ic, $label, $badge]): $active = $href === 'admin' ? $cp === '/admin' : str_starts_with($cp, '/' . $href); ?>
    <a href="<?= url($href) ?>" class="<?= $active ? 'active' : '' ?>"><?= icon($ic, 'ico sm') ?><span><?= $label ?></span><?php if ($badge): ?><em><?= $badge ?></em><?php endif; ?></a>
    <?php endforeach; ?>
  </nav>
  <div class="sb-foot">
    <a href="<?= url('/') ?>" target="_blank"><?= icon('external', 'ico sm') ?><span>Voir le site</span></a>
  </div>
</aside>
<div class="sb-overlay" id="sbOverlay"></div>
<div class="main">
  <header class="topbar">
    <button class="icon-btn burger" id="sbToggle" aria-label="Menu"><?= icon('menu') ?></button>
    <h1><?= e($title ?? '') ?></h1>
    <div class="tb-right">
      <a href="<?= url('admin/produits/nouveau') ?>" class="btn btn-grad btn-sm hide-sm"><?= icon('plus', 'ico sm') ?> Nouvel article</a>
      <button class="icon-btn notif-btn" id="notifBtn" title="Activer les notifications du navigateur"><?= icon('inbox', 'ico sm') ?><em id="notifCount" hidden></em></button>
      <div class="tb-user">
        <a href="<?= url('admin/compte') ?>" class="avatar-sm" title="Mon compte"><?= e(mb_strtoupper(mb_substr($a['name'] ?: 'A', 0, 1))) ?></a>
        <form action="<?= url('admin/logout') ?>" method="post"><?= csrf_field() ?><button class="icon-btn" title="Déconnexion"><?= icon('logout', 'ico sm') ?></button></form>
      </div>
    </div>
  </header>
  <?php foreach (['success', 'error', 'info'] as $ft): if ($m = flash($ft)): ?>
  <div class="flash flash-<?= $ft ?>"><?= icon($ft === 'error' ? 'x' : 'check', 'ico sm') ?> <?= e($m) ?></div>
  <?php endif; endforeach; ?>
  <div class="content"><?= $content ?></div>
</div>
<div class="toasts" id="toasts"></div>
<script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
