<?php
/** @var array $p */
$isQuote = product_is_quote($p);
$onSale = product_on_sale($p);
[$stockLabel, $stockClass] = stock_label($p['stock_status']);
$img2 = !empty($p['image2']) ? upload_url($p['image2']) : null;
?>
<article class="pcard reveal">
  <a href="<?= product_url($p) ?>" class="pcard-media" tabindex="-1">
    <img src="<?= product_main_image($p) ?>" alt="<?= e($p['name']) ?>" loading="lazy" class="pimg">
    <?php if ($img2): ?><img src="<?= $img2 ?>" alt="" loading="lazy" class="pimg pimg-2"><?php endif; ?>
    <div class="pcard-badges">
      <?php if ($onSale): ?><span class="pbadge sale">-<?= product_discount($p) ?>%</span><?php endif; ?>
      <?php if ($isQuote): ?><span class="pbadge quote">Sur devis</span><?php endif; ?>
      <?php if (!empty($p['featured']) && !$onSale && !$isQuote): ?><span class="pbadge new">Top</span><?php endif; ?>
    </div>
  </a>
  <div class="pcard-body">
    <div class="pcard-meta">
      <span><?= e($p['category_name'] ?? '') ?></span>
      <?php if (!empty($p['brand'])): ?><span class="brand-chip"><?= e($p['brand']) ?></span><?php endif; ?>
    </div>
    <h3 class="pcard-title"><a href="<?= product_url($p) ?>"><?= e($p['name']) ?></a></h3>
    <span class="stock stock-<?= $stockClass ?>"><i></i><?= $stockLabel ?></span>
    <div class="pcard-foot">
      <?php if ($isQuote): ?>
        <div class="price"><span class="price-quote">Prix sur demande</span></div>
        <form action="<?= url('devis/ajouter') ?>" method="post" data-quote-form>
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-sm btn-outline" type="submit" title="Ajouter à ma demande de devis"><?= icon('doc', 'ico sm') ?> Devis</button>
        </form>
      <?php else: ?>
        <div class="price">
          <strong><?= money(product_price($p)) ?></strong>
          <?php if ($onSale): ?><del><?= money($p['price']) ?></del><?php endif; ?>
        </div>
        <?php if ($p['stock_status'] !== 'out_of_stock'): ?>
        <form action="<?= url('panier/ajouter') ?>" method="post" data-cart-form>
          <?= csrf_field() ?><input type="hidden" name="product_id" value="<?= (int)$p['id'] ?>">
          <button class="btn btn-sm btn-grad btn-icon" type="submit" aria-label="Ajouter au panier"><?= icon('cart', 'ico sm') ?></button>
        </form>
        <?php endif; ?>
      <?php endif; ?>
    </div>
  </div>
</article>
