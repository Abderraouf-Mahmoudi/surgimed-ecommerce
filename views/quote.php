<?php
$v = fn($k, $d = '') => e(old($k, $d));
$err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$uName = $u ? trim($u['first_name'] . ' ' . $u['last_name']) : '';
?>
<section class="page-hero">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container">
    <nav class="breadcrumb"><a href="<?= url('/') ?>">Accueil</a><?= icon('chev', 'ico xs') ?><span>Demande de devis</span></nav>
    <h1 class="fade-up">Demande de devis</h1>
    <p class="fade-up d1">Équipement sur mesure, commande en volume ou projet d'aménagement : décrivez votre besoin, un conseiller SurgiMed vous répond sous 24 h ouvrées.</p>
  </div>
</section>

<section class="section pt-3">
  <div class="container quote-layout">
    <div class="quote-items card reveal">
      <h3><?= icon('doc', 'ico') ?> Produits de ma demande</h3>
      <?php if ($items): ?>
      <form action="<?= url('devis/maj') ?>" method="post">
        <?= csrf_field() ?>
        <?php foreach ($items as $it): $p = $it['product']; ?>
        <div class="qitem">
          <img src="<?= product_main_image($p) ?>" alt="">
          <div class="grow">
            <a href="<?= product_url($p) ?>"><strong><?= e($p['name']) ?></strong></a>
            <span class="muted small"><?= e($p['category_name']) ?><?= $p['reference'] ? ' · Réf. ' . e($p['reference']) : '' ?></span>
          </div>
          <div class="qty sm"><button type="button" data-qty="-1">−</button><input type="number" name="qty[<?= (int)$p['id'] ?>]" value="<?= $it['qty'] ?>" min="0"><button type="button" data-qty="1">+</button></div>
          <button class="icon-btn danger" name="remove" value="<?= (int)$p['id'] ?>" aria-label="Retirer"><?= icon('trash', 'ico sm') ?></button>
        </div>
        <?php endforeach; ?>
        <div class="cart-actions"><a href="<?= url('boutique') ?>" class="btn btn-link">+ Ajouter d'autres produits</a><button class="btn btn-outline btn-sm" type="submit">Mettre à jour</button></div>
      </form>
      <?php else: ?>
      <div class="empty sm">
        <p>Aucun produit sélectionné. Vous pouvez <a href="<?= url('boutique') ?>">parcourir le catalogue</a> et cliquer sur « Devis », ou simplement décrire votre besoin dans le formulaire.</p>
      </div>
      <?php endif; ?>
      <div class="quote-why">
        <div><?= icon('clock') ?><span>Réponse sous 24 h</span></div>
        <div><?= icon('tag') ?><span>Tarifs professionnels</span></div>
        <div><?= icon('award') ?><span>Sans engagement</span></div>
      </div>
    </div>

    <form method="post" class="card reveal" novalidate>
      <?= csrf_field() ?>
      <h3>Vos coordonnées</h3>
      <?php if ($errors): ?><div class="alert alert-error">Merci de vérifier le formulaire.</div><?php endif; ?>
      <div class="form-grid">
        <label class="field"><span>Nom complet *</span><input name="name" value="<?= $v('name', $uName) ?>" required><?= $err('name') ?></label>
        <label class="field"><span>Établissement / Société</span><input name="company" value="<?= $v('company', $u['company'] ?? '') ?>"></label>
        <label class="field"><span>E-mail *</span><input type="email" name="email" value="<?= $v('email', $u['email'] ?? '') ?>" required><?= $err('email') ?></label>
        <label class="field"><span>Téléphone *</span><input type="tel" name="phone" value="<?= $v('phone', $u['phone'] ?? '') ?>" required><?= $err('phone') ?></label>
        <label class="field col-2"><span>Ville</span><input name="city" value="<?= $v('city', $u['city'] ?? '') ?>"></label>
        <label class="field col-2"><span>Votre besoin <?= $items ? '(facultatif)' : '*' ?></span><textarea name="message" rows="5" placeholder="Quantités, configuration souhaitée, délai, budget, installation…"><?= e(old('message')) ?></textarea><?= $err('message') ?></label>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
      </div>
      <button class="btn btn-grad btn-lg btn-block mt-2" type="submit">Envoyer ma demande <?= icon('arrow', 'ico sm') ?></button>
      <p class="muted small center mt-2">Vos données sont uniquement utilisées pour traiter votre demande.</p>
    </form>
  </div>
</section>
