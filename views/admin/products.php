<div class="toolbar">
  <form method="get" class="filters-inline">
    <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Nom, référence, marque…">
    <select name="cat" onchange="this.form.submit()">
      <option value="">Toutes catégories</option>
      <?php foreach ($cats as $c): ?>
      <option value="<?= $c['id'] ?>" <?= ($_GET['cat'] ?? '') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
      <?php foreach ($c['children'] as $ch): ?><option value="<?= $ch['id'] ?>" <?= ($_GET['cat'] ?? '') == $ch['id'] ? 'selected' : '' ?>>— <?= e($ch['name']) ?></option><?php endforeach; ?>
      <?php endforeach; ?>
    </select>
    <select name="f" onchange="this.form.submit()">
      <?php foreach (['' => 'Tous', 'promo' => 'En promotion', 'devis' => 'Sur devis', 'inactif' => 'Masqués', 'rupture' => 'En rupture'] as $k => $l): ?>
      <option value="<?= $k ?>" <?= ($_GET['f'] ?? '') === $k ? 'selected' : '' ?>><?= $l ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline btn-sm"><?= icon('search', 'ico sm') ?></button>
  </form>
  <a href="<?= url('admin/produits/nouveau') ?>" class="btn btn-grad"><?= icon('plus', 'ico sm') ?> Nouvel article</a>
</div>

<div class="panel p0">
  <?php if ($products): ?>
  <table class="tbl products-tbl">
    <thead><tr><th></th><th>Article</th><th>Catégorie</th><th>Prix</th><th>Stock</th><th class="c">Vedette</th><th class="c">Visible</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($products as $p): [$sl, $sc] = stock_label($p['stock_status']); ?>
    <tr class="<?= $p['active'] ? '' : 'dim' ?>">
      <td><img src="<?= product_main_image($p) ?>" alt="" class="thumb"></td>
      <td><a href="<?= url('admin/produits/' . $p['id']) ?>" class="strong"><?= e($p['name']) ?></a><br><small class="muted"><?= e(trim(($p['reference'] ? 'Réf. ' . $p['reference'] : '') . ($p['brand'] ? ' · ' . $p['brand'] : ''), ' ·')) ?></small></td>
      <td><small><?= e($p['category_name'] ?? '—') ?></small></td>
      <td>
        <?php if (product_is_quote($p)): ?><span class="pill pill-violet">Sur devis</span>
        <?php elseif (product_on_sale($p)): ?><strong><?= money($p['sale_price']) ?></strong> <span class="pill pill-danger">-<?= product_discount($p) ?>%</span><br><del class="muted small"><?= money($p['price']) ?></del>
        <?php else: ?><strong><?= money($p['price']) ?></strong><?php endif; ?>
      </td>
      <td><span class="pill pill-<?= $sc ?>"><?= $sl ?></span></td>
      <td class="c"><button class="switch <?= $p['featured'] ? 'on' : '' ?>" data-toggle-url="<?= url('admin/produits/' . $p['id'] . '/basculer') ?>" data-field="featured" aria-label="Vedette"></button></td>
      <td class="c"><button class="switch <?= $p['active'] ? 'on' : '' ?>" data-toggle-url="<?= url('admin/produits/' . $p['id'] . '/basculer') ?>" data-field="active" aria-label="Visible"></button></td>
      <td class="r nowrap">
        <a href="<?= product_url($p) ?>" target="_blank" class="icon-btn" title="Voir"><?= icon('eye', 'ico sm') ?></a>
        <a href="<?= url('admin/produits/' . $p['id']) ?>" class="icon-btn" title="Modifier"><?= icon('edit', 'ico sm') ?></a>
      </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?>
  <div class="empty"><?= icon('box') ?><p>Aucun article trouvé.</p><a href="<?= url('admin/produits/nouveau') ?>" class="btn btn-grad">Ajouter un article</a></div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/_pagination.php'; ?>
<input type="hidden" id="csrf" value="<?= e(csrf_token()) ?>">
