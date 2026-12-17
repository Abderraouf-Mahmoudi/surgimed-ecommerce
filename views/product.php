<?php
$isQuote = product_is_quote($p);
$onSale = product_on_sale($p);
[$stockLabel, $stockClass] = stock_label($p['stock_status']);
$hasDims = $p['length_cm'] || $p['width_cm'] || $p['height_cm'] || $p['weight_kg'] || $p['dimensions_note'];
$fmt = fn($v) => rtrim(rtrim(number_format((float)$v, 2, ',', ' '), '0'), ',');
?>
<section class="section pt-3 product-page">
  <div class="container">
    <nav class="breadcrumb">
      <a href="<?= url('/') ?>">Accueil</a><?= icon('chev', 'ico xs') ?>
      <a href="<?= url('boutique') ?>">Catalogue</a>
      <?php if ($parentCat): ?><?= icon('chev', 'ico xs') ?><a href="<?= url('categorie/' . $parentCat['slug']) ?>"><?= e($parentCat['name']) ?></a><?php endif; ?>
      <?php if ($p['category_slug']): ?><?= icon('chev', 'ico xs') ?><a href="<?= url('categorie/' . $p['category_slug']) ?>"><?= e($p['category_name']) ?></a><?php endif; ?>
      <?= icon('chev', 'ico xs') ?><span><?= e($p['name']) ?></span>
    </nav>

    <div class="pdp">
      <div class="gallery fade-in">
        <div class="gallery-main" id="galleryMain">
          <?php if ($images): foreach ($images as $i => $img): ?>
          <img src="<?= upload_url($img['path']) ?>" alt="<?= e($p['name']) ?>" class="<?= $i === 0 ? 'active' : '' ?>" data-index="<?= $i ?>">
          <?php endforeach; else: ?>
          <img src="<?= upload_url(null) ?>" alt="" class="active">
          <?php endif; ?>
          <div class="pcard-badges lg">
            <?php if ($onSale): ?><span class="pbadge sale">-<?= product_discount($p) ?>%</span><?php endif; ?>
            <?php if ($isQuote): ?><span class="pbadge quote">Sur devis</span><?php endif; ?>
          </div>
          <?php if (count($images) > 1): ?>
          <button class="gal-nav prev" data-gal="-1" aria-label="Précédente">‹</button>
          <button class="gal-nav next" data-gal="1" aria-label="Suivante">›</button>
          <?php endif; ?>
          <span class="zoom-hint"><?= icon('search', 'ico xs') ?> Cliquer pour agrandir</span>
        </div>
        <?php if (count($images) > 1): ?>
        <div class="gallery-thumbs">
          <?php foreach ($images as $i => $img): ?>
          <button class="thumb <?= $i === 0 ? 'active' : '' ?>" data-thumb="<?= $i ?>"><img src="<?= upload_url($img['path']) ?>" alt=""></button>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>

      <div class="pdp-info fade-up d1">
        <div class="pdp-meta">
          <?php if ($p['brand']): ?><span class="brand-chip"><?= e($p['brand']) ?></span><?php endif; ?>
          <?php if ($p['reference']): ?><span class="muted">Réf. <?= e($p['reference']) ?></span><?php endif; ?>
        </div>
        <h1><?= e($p['name']) ?></h1>
        <?php if ($p['short_description']): ?><p class="pdp-short"><?= e($p['short_description']) ?></p><?php endif; ?>

        <div class="pdp-price-box">
          <?php if ($isQuote): ?>
            <div class="pdp-price"><span class="price-quote lg">Prix sur demande de devis</span></div>
            <p class="muted small">Cet équipement est proposé sur devis : tarif selon configuration, quantité et installation.</p>
          <?php else: ?>
            <div class="pdp-price">
              <strong><?= money(product_price($p)) ?></strong>
              <?php if ($onSale): ?><del><?= money($p['price']) ?></del><span class="save">Économisez <?= money((float)$p['price'] - (float)$p['sale_price']) ?></span><?php endif; ?>
            </div>
            <p class="muted small">Prix TTC</p>
          <?php endif; ?>
          <span class="stock stock-<?= $stockClass ?>"><i></i><?= $stockLabel ?></span>
        </div>

        <?php if (!$isQuote && $p['stock_status'] !== 'out_of_stock'): ?>
        <form action="<?= url('panier/ajouter') ?>" method="post" class="pdp-buy" data-cart-form>
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <div class="qty"><button type="button" data-qty="-1">−</button><input type="number" name="qty" value="1" min="1" max="999"><button type="button" data-qty="1">+</button></div>
          <button class="btn btn-grad btn-lg grow" type="submit"><?= icon('cart', 'ico sm') ?> Ajouter au panier</button>
        </form>
        <form action="<?= url('devis/ajouter') ?>" method="post" data-quote-form class="mt-2">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-link" type="submit"><?= icon('doc', 'ico sm') ?> Besoin d'un devis pour une grande quantité ?</button>
        </form>
        <?php else: ?>
        <form action="<?= url('devis/ajouter') ?>" method="post" class="pdp-buy" data-quote-form data-redirect="<?= url('devis') ?>">
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <div class="qty"><button type="button" data-qty="-1">−</button><input type="number" name="qty" value="1" min="1" max="9999"><button type="button" data-qty="1">+</button></div>
          <button class="btn btn-grad btn-lg grow" type="submit"><?= icon('doc', 'ico sm') ?> Demander un devis</button>
        </form>
        <?php endif; ?>

        <ul class="pdp-assur">
          <li><?= icon('truck', 'ico sm') ?> Livraison 24–72 h partout en Tunisie</li>
          <li><?= icon('shield', 'ico sm') ?> Garantie constructeur &amp; produits certifiés</li>
          <li><?= icon('headset', 'ico sm') ?> Conseil : <a href="tel:<?= e(preg_replace('/\s+/', '', setting('contact_phone', ''))) ?>"><?= e(setting('contact_phone', '')) ?></a></li>
        </ul>

        <?php if ($hasDims): ?>
        <div class="dims">
          <h4><?= icon('ruler', 'ico sm') ?> Dimensions</h4>
          <div class="dims-grid">
            <?php if ($p['length_cm']): ?><div><span>Longueur</span><strong><?= $fmt($p['length_cm']) ?> cm</strong></div><?php endif; ?>
            <?php if ($p['width_cm']): ?><div><span>Largeur</span><strong><?= $fmt($p['width_cm']) ?> cm</strong></div><?php endif; ?>
            <?php if ($p['height_cm']): ?><div><span>Hauteur</span><strong><?= $fmt($p['height_cm']) ?> cm</strong></div><?php endif; ?>
            <?php if ($p['weight_kg']): ?><div><span>Poids</span><strong><?= $fmt($p['weight_kg']) ?> kg</strong></div><?php endif; ?>
          </div>
          <?php if ($p['dimensions_note']): ?><p class="muted small"><?= e($p['dimensions_note']) ?></p><?php endif; ?>
        </div>
        <?php endif; ?>
      </div>
    </div>

    <div class="pdp-tabs reveal">
      <div class="tabs" role="tablist">
        <button class="tab active" data-tab="d-desc">Description</button>
        <?php if ($specs): ?><button class="tab" data-tab="d-specs">Caractéristiques</button><?php endif; ?>
        <button class="tab" data-tab="d-ship">Livraison &amp; paiement</button>
      </div>
      <div class="tab-panel active prose" id="d-desc">
        <?= format_text($p['description']) ?: '<p>' . e($p['short_description'] ?: 'Description à venir.') . '</p>' ?>
      </div>
      <?php if ($specs): ?>
      <div class="tab-panel" id="d-specs">
        <table class="specs">
          <?php foreach ($specs as [$k, $v]): ?><tr><th><?= e($k) ?></th><td><?= e($v) ?></td></tr><?php endforeach; ?>
        </table>
      </div>
      <?php endif; ?>
      <div class="tab-panel prose" id="d-ship">
        <p><strong>Livraison :</strong> expédition sous 24 à 72 h après confirmation de la commande. Frais de livraison : <?= money(setting('shipping_fee', '8')) ?>, offerts dès <?= money(setting('free_shipping_from', '300')) ?> d'achat.</p>
        <p><strong>Paiement :</strong> <?= e(implode(', ', array_map(fn($m) => $m[0], payment_methods()))) ?>.</p>
        <p><strong>Retours :</strong> vous disposez de 10 jours pour retourner un produit non utilisé dans son emballage d'origine (hors consommables stériles ouverts).</p>
      </div>
    </div>

    <?php if ($related): ?>
    <div class="section-head mt-6 reveal"><div><span class="kicker">Vous aimerez aussi</span><h2>Produits similaires</h2></div></div>
    <div class="product-grid"><?php foreach ($related as $r) partial('product-card', ['p' => $r]); ?></div>
    <?php endif; ?>
  </div>
</section>

<div class="lightbox" id="lightbox" aria-hidden="true">
  <button class="lb-close" aria-label="Fermer">&times;</button>
  <button class="lb-nav prev" aria-label="Précédente">‹</button>
  <img src="" alt="">
  <button class="lb-nav next" aria-label="Suivante">›</button>
</div>

<?php if (!$isQuote && $p['stock_status'] !== 'out_of_stock'): ?>
<div class="sticky-buy" id="stickyBuy">
  <div class="container sticky-buy-inner">
    <img src="<?= product_main_image($p) ?>" alt="">
    <div class="grow"><strong><?= e($p['name']) ?></strong><span><?= money(product_price($p)) ?></span></div>
    <form action="<?= url('panier/ajouter') ?>" method="post" data-cart-form><?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>"><button class="btn btn-grad" type="submit"><?= icon('cart', 'ico sm') ?> Ajouter</button></form>
  </div>
</div>
<?php endif; ?>
