<section class="page-hero slim">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container">
    <div class="checkout-steps">
      <span class="active"><b>1</b> Panier</span><i></i><span><b>2</b> Coordonnées &amp; paiement</span><i></i><span><b>3</b> Confirmation</span>
    </div>
    <h1>Mon panier</h1>
  </div>
</section>

<section class="section pt-3">
  <div class="container">
    <?php if (!$cart['items']): ?>
    <div class="empty reveal">
      <div class="empty-ico"><?= icon('cart') ?></div>
      <h3>Votre panier est vide</h3>
      <p>Découvrez notre catalogue de matériel médical et ajoutez vos produits.</p>
      <div class="btn-row center"><a href="<?= url('boutique') ?>" class="btn btn-grad">Parcourir le catalogue</a><?php if (quote_count()): ?><a href="<?= url('devis') ?>" class="btn btn-outline">Voir ma demande de devis (<?= quote_count() ?>)</a><?php endif; ?></div>
    </div>
    <?php else: ?>
    <div class="cart-layout">
      <form action="<?= url('panier/maj') ?>" method="post" class="cart-list" id="cartForm">
        <?= csrf_field() ?>
        <?php foreach ($cart['items'] as $it): $p = $it['product']; ?>
        <div class="cart-row reveal" data-row>
          <a href="<?= product_url($p) ?>" class="cart-img"><img src="<?= product_main_image($p) ?>" alt=""></a>
          <div class="cart-info">
            <span class="muted small"><?= e($p['category_name']) ?></span>
            <a href="<?= product_url($p) ?>" class="cart-name"><?= e($p['name']) ?></a>
            <span class="small"><?= money($it['unit']) ?> <?php if (product_on_sale($p)): ?><del class="muted"><?= money($p['price']) ?></del><?php endif; ?></span>
          </div>
          <div class="qty sm"><button type="button" data-qty="-1">−</button><input type="number" name="qty[<?= (int)$p['id'] ?>]" value="<?= $it['qty'] ?>" min="0" max="999" data-autosave><button type="button" data-qty="1">+</button></div>
          <strong class="cart-line"><?= money($it['line']) ?></strong>
          <button class="icon-btn danger" name="remove" value="<?= (int)$p['id'] ?>" aria-label="Retirer"><?= icon('trash', 'ico sm') ?></button>
        </div>
        <?php endforeach; ?>
        <div class="cart-actions">
          <a href="<?= url('boutique') ?>" class="btn btn-link">← Continuer mes achats</a>
          <div class="btn-row">
            <button class="btn btn-outline btn-sm" name="clear" value="1" type="submit">Vider le panier</button>
            <button class="btn btn-outline btn-sm" type="submit">Mettre à jour</button>
          </div>
        </div>
      </form>

      <aside class="summary reveal">
        <h3>Récapitulatif</h3>
        <div class="sum-row"><span>Sous-total</span><strong data-sum="subtotal"><?= money($cart['subtotal']) ?></strong></div>
        <div class="sum-row"><span>Livraison</span><strong data-sum="shipping"><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'Offerte' ?></strong></div>
        <?php $free = (float)setting('free_shipping_from', '300'); if ($free > 0 && $cart['subtotal'] < $free): $pct = min(100, $cart['subtotal'] / $free * 100); ?>
        <div class="free-ship">
          <span>Plus que <strong><?= money($free - $cart['subtotal']) ?></strong> pour la livraison offerte</span>
          <div class="bar"><i style="width: <?= round($pct) ?>%"></i></div>
        </div>
        <?php endif; ?>
        <div class="sum-row total"><span>Total TTC</span><strong data-sum="total"><?= money($cart['total']) ?></strong></div>
        <a href="<?= url('commande') ?>" class="btn btn-grad btn-lg btn-block">Passer la commande <?= icon('arrow', 'ico sm') ?></a>
        <p class="muted small center mt-2"><?= icon('shield', 'ico xs') ?> Commande possible sans créer de compte</p>
        <div class="pay-logos">
          <?php foreach (payment_methods() as [$l, $d, $ic]): ?><span><?= icon($ic, 'ico sm') ?> <?= e($l) ?></span><?php endforeach; ?>
        </div>
      </aside>
    </div>
    <?php endif; ?>
  </div>
</section>
