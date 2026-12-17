<?php
$current = $current ?? null;
$parent = $parent ?? null;
$children = $children ?? [];
$base = $current ? 'categorie/' . $current['slug'] : (current_path() === '/promotions' ? 'promotions' : 'boutique');
$qsKeep = fn(array $over = []) => url($base, array_filter(array_merge($_GET, $over, ['page' => null]), fn($v) => $v !== null && $v !== ''));
?>
<section class="page-hero">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container">
    <nav class="breadcrumb">
      <a href="<?= url('/') ?>">Accueil</a><?= icon('chev', 'ico xs') ?>
      <a href="<?= url('boutique') ?>">Catalogue</a>
      <?php if ($parent): ?><?= icon('chev', 'ico xs') ?><a href="<?= url('categorie/' . $parent['slug']) ?>"><?= e($parent['name']) ?></a><?php endif; ?>
      <?php if ($current): ?><?= icon('chev', 'ico xs') ?><span><?= e($current['name']) ?></span><?php endif; ?>
    </nav>
    <h1 class="fade-up"><?= e($heading) ?></h1>
    <p class="fade-up d1"><?= e($intro) ?></p>
    <?php if ($children): ?>
    <div class="chips fade-up d2">
      <?php if ($parent): ?><a class="chip" href="<?= url('categorie/' . $parent['slug']) ?>">Tout <?= e($parent['name']) ?></a><?php endif; ?>
      <?php foreach ($children as $ch): ?>
      <a class="chip <?= $current && $current['id'] == $ch['id'] ? 'active' : '' ?>" href="<?= url('categorie/' . $ch['slug']) ?>"><?= e($ch['name']) ?></a>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>

<section class="section pt-3">
  <div class="container shop-layout">
    <aside class="filters" id="filters">
      <div class="filters-head"><strong>Filtrer</strong><button class="icon-btn hide-desk" data-close-filters><?= icon('x') ?></button></div>
      <form method="get" action="<?= url($base) ?>" id="filterForm">
        <?php if (!empty($_GET['q'])): ?><input type="hidden" name="q" value="<?= e($_GET['q']) ?>"><?php endif; ?>
        <div class="fblock">
          <h4>Catégories</h4>
          <ul class="fcats">
            <?php foreach ($categories as $c): $open = $current && ($current['id'] == $c['id'] || $current['parent_id'] == $c['id']); ?>
            <li class="<?= $open ? 'open' : '' ?>">
              <a href="<?= url('categorie/' . $c['slug']) ?>" class="<?= $current && $current['id'] == $c['id'] ? 'active' : '' ?>"><?= icon($c['icon'] ?: 'box', 'ico sm') ?> <?= e($c['name']) ?> <em><?= (int)$c['total'] ?></em></a>
              <?php if ($c['children'] && $open): ?>
              <ul>
                <?php foreach ($c['children'] as $ch): ?>
                <li><a href="<?= url('categorie/' . $ch['slug']) ?>" class="<?= $current && $current['id'] == $ch['id'] ? 'active' : '' ?>"><?= e($ch['name']) ?> <em><?= (int)$ch['product_count'] ?></em></a></li>
                <?php endforeach; ?>
              </ul>
              <?php endif; ?>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
        <div class="fblock">
          <h4>Type d'offre</h4>
          <?php $t = $_GET['type'] ?? (current_path() === '/promotions' ? 'promo' : ''); foreach (['' => 'Tous les produits', 'prix' => 'Prix affiché', 'promo' => 'En promotion', 'devis' => 'Sur devis'] as $k => $l): ?>
          <label class="radio"><input type="radio" name="type" value="<?= $k ?>" <?= $t === $k ? 'checked' : '' ?> data-autosubmit><span></span><?= $l ?></label>
          <?php endforeach; ?>
        </div>
        <div class="fblock">
          <h4>Prix (<?= e(setting('currency_symbol', 'DT')) ?>)</h4>
          <div class="price-range">
            <input type="number" name="min" min="0" step="1" placeholder="Min" value="<?= e($_GET['min'] ?? '') ?>">
            <span>—</span>
            <input type="number" name="max" min="0" step="1" placeholder="Max" value="<?= e($_GET['max'] ?? '') ?>">
          </div>
        </div>
        <?php if ($brands): ?>
        <div class="fblock">
          <h4>Marques</h4>
          <select name="marque" data-autosubmit>
            <option value="">Toutes les marques</option>
            <?php foreach ($brands as $b): ?><option value="<?= e($b) ?>" <?= ($_GET['marque'] ?? '') === $b ? 'selected' : '' ?>><?= e($b) ?></option><?php endforeach; ?>
          </select>
        </div>
        <?php endif; ?>
        <div class="fblock">
          <label class="check"><input type="checkbox" name="stock" value="1" <?= ($_GET['stock'] ?? '') === '1' ? 'checked' : '' ?> data-autosubmit><span></span>En stock uniquement</label>
        </div>
        <input type="hidden" name="tri" value="<?= e($_GET['tri'] ?? '') ?>">
        <button class="btn btn-grad btn-block" type="submit">Appliquer</button>
        <a href="<?= url($base) ?>" class="btn btn-link btn-block">Réinitialiser</a>
      </form>
    </aside>

    <div class="shop-main">
      <div class="shop-toolbar">
        <button class="btn btn-outline btn-sm hide-desk" data-open-filters><?= icon('settings', 'ico sm') ?> Filtres</button>
        <span class="muted"><strong><?= $pg['total'] ?></strong> produit<?= $pg['total'] > 1 ? 's' : '' ?></span>
        <div class="sort">
          <label for="sortSel">Trier par</label>
          <select id="sortSel" onchange="location.href=this.value">
            <?php foreach (['' => 'Pertinence', 'prix-asc' => 'Prix croissant', 'prix-desc' => 'Prix décroissant', 'nom' => 'Nom A → Z', 'populaire' => 'Popularité'] as $k => $l): ?>
            <option value="<?= e($qsKeep(['tri' => $k])) ?>" <?= ($_GET['tri'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <?php if ($products): ?>
      <div class="product-grid grid-3">
        <?php foreach ($products as $p) partial('product-card', ['p' => $p]); ?>
      </div>
      <?php if ($pg['pages'] > 1): ?>
      <nav class="pagination">
        <?php if ($pg['page'] > 1): ?><a href="<?= e(page_link($pg['page'] - 1)) ?>" class="pg-prev">‹</a><?php endif; ?>
        <?php for ($i = 1; $i <= $pg['pages']; $i++): ?>
          <?php if ($i == 1 || $i == $pg['pages'] || abs($i - $pg['page']) <= 2): ?>
          <a href="<?= e(page_link($i)) ?>" class="<?= $i == $pg['page'] ? 'active' : '' ?>"><?= $i ?></a>
          <?php elseif (abs($i - $pg['page']) == 3): ?><span>…</span><?php endif; ?>
        <?php endfor; ?>
        <?php if ($pg['page'] < $pg['pages']): ?><a href="<?= e(page_link($pg['page'] + 1)) ?>" class="pg-next">›</a><?php endif; ?>
      </nav>
      <?php endif; ?>
      <?php else: ?>
      <div class="empty reveal">
        <div class="empty-ico"><?= icon('search') ?></div>
        <h3>Aucun produit trouvé</h3>
        <p>Essayez d'élargir vos filtres ou contactez-nous : nous pouvons sourcer l'équipement dont vous avez besoin.</p>
        <div class="btn-row center"><a href="<?= url('boutique') ?>" class="btn btn-outline">Voir tout le catalogue</a><a href="<?= url('devis') ?>" class="btn btn-grad">Demander un devis</a></div>
      </div>
      <?php endif; ?>
    </div>
  </div>
</section>
<div class="nav-overlay" data-close-filters></div>
