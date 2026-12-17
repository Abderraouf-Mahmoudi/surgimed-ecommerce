<?php
$cv = fn(string $k, $d = '') => $c[$k] ?? ($_POST[$k] ?? $d);
$icons = ['stethoscope' => 'Stéthoscope', 'bed' => 'Lit / mobilier', 'scale' => 'Balance', 'scissors' => 'Instruments', 'box' => 'Boîte', 'siren' => 'Urgence', 'heart' => 'Cœur', 'shield' => 'Protection', 'drop' => 'Goutte', 'award' => 'Qualité', 'tag' => 'Étiquette'];
?>
<div class="grid-2 cat-layout">
  <section class="panel p0">
    <div class="panel-head pad"><h2>Arborescence</h2><small class="muted"><?= count($tree) ?> catégorie(s) principale(s)</small></div>
    <?php if ($tree): ?>
    <ul class="cat-tree">
      <?php foreach ($tree as $root): ?>
      <li class="<?= $root['active'] ? '' : 'dim' ?>">
        <div class="cat-row">
          <?php if ($root['image']): ?><img src="<?= upload_url($root['image']) ?>" alt="" class="thumb"><?php else: ?><span class="thumb ico-thumb"><?= icon($root['icon'] ?: 'folder', 'ico sm') ?></span><?php endif; ?>
          <div class="grow"><a href="<?= url('admin/categories/' . $root['id']) ?>" class="strong"><?= e($root['name']) ?></a><br><small class="muted"><?= (int)$root['total'] ?> article(s) · ordre <?= (int)$root['sort_order'] ?><?= $root['active'] ? '' : ' · masquée' ?></small></div>
          <a href="<?= url('categorie/' . $root['slug']) ?>" target="_blank" class="icon-btn" title="Voir"><?= icon('eye', 'ico sm') ?></a>
          <a href="<?= url('admin/categories/' . $root['id']) ?>" class="icon-btn" title="Modifier"><?= icon('edit', 'ico sm') ?></a>
        </div>
        <?php if ($root['children']): ?>
        <ul>
          <?php foreach ($root['children'] as $ch): ?>
          <li class="<?= $ch['active'] ? '' : 'dim' ?>"><div class="cat-row">
            <div class="grow"><a href="<?= url('admin/categories/' . $ch['id']) ?>"><?= e($ch['name']) ?></a> <small class="muted">· <?= (int)$ch['product_count'] ?></small></div>
            <a href="<?= url('admin/categories/' . $ch['id']) ?>" class="icon-btn" title="Modifier"><?= icon('edit', 'ico sm') ?></a>
          </div></li>
          <?php endforeach; ?>
        </ul>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?><div class="empty"><?= icon('folder') ?><p>Aucune catégorie pour le moment.</p></div><?php endif; ?>
  </section>

  <section class="panel">
    <div class="panel-head">
      <h2><?= $c ? 'Modifier « ' . e($c['name']) . ' »' : 'Ajouter une catégorie' ?></h2>
      <?php if ($c): ?><a href="<?= url('admin/categories') ?>" class="btn btn-ghost btn-sm"><?= icon('plus', 'ico sm') ?> Nouvelle</a><?php endif; ?>
    </div>
    <form method="post" enctype="multipart/form-data" action="<?= url($c ? 'admin/categories/' . $c['id'] : 'admin/categories') ?>">
      <?= csrf_field() ?>
      <div class="field">
        <label for="cname">Nom *</label>
        <input id="cname" name="name" value="<?= e($cv('name')) ?>" required>
        <?php if (!empty($errors['name'])): ?><span class="field-err"><?= e($errors['name']) ?></span><?php endif; ?>
      </div>
      <div class="row-2">
        <div class="field">
          <label for="parent_id">Catégorie parente</label>
          <select id="parent_id" name="parent_id">
            <option value="">— Aucune (principale) —</option>
            <?php foreach ($tree as $root): if ($c && $root['id'] == $c['id']) continue; ?>
            <option value="<?= $root['id'] ?>" <?= $cv('parent_id') == $root['id'] ? 'selected' : '' ?>><?= e($root['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="icon">Icône</label>
          <select id="icon" name="icon">
            <option value="">—</option>
            <?php foreach ($icons as $k => $l): ?><option value="<?= $k ?>" <?= $cv('icon') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="field">
        <label for="cdesc">Description</label>
        <textarea id="cdesc" name="description" rows="3"><?= e($cv('description')) ?></textarea>
      </div>
      <div class="row-2">
        <div class="field"><label for="cslug">Adresse (URL)</label><input id="cslug" name="slug" value="<?= e($cv('slug')) ?>" placeholder="auto"></div>
        <div class="field"><label for="sort_order">Ordre d'affichage</label><input id="sort_order" type="number" name="sort_order" value="<?= (int)$cv('sort_order', 0) ?>"></div>
      </div>
      <div class="field">
        <label>Image de la catégorie</label>
        <?php if ($c && $c['image']): ?><img src="<?= upload_url($c['image']) ?>" alt="" class="cat-cover"><?php endif; ?>
        <input type="file" name="image" accept="image/jpeg,image/png,image/webp">
        <small class="hint">Affichée sur la page d'accueil (format paysage conseillé).</small>
      </div>
      <label class="check"><input type="checkbox" name="active" value="1" <?= ($c ? $c['active'] : 1) ? 'checked' : '' ?>> <span>Visible sur le site</span></label>
      <div class="form-actions">
        <button class="btn btn-grad"><?= icon('check', 'ico sm') ?> <?= $c ? 'Enregistrer' : 'Ajouter' ?></button>
        <?php if ($c): ?><button form="catDel" class="btn btn-danger-soft" data-confirm="Supprimer cette catégorie ? Ses sous-catégories remonteront d'un niveau et ses articles seront sans catégorie."><?= icon('trash', 'ico sm') ?> Supprimer</button><?php endif; ?>
      </div>
    </form>
    <?php if ($c): ?><form id="catDel" method="post" action="<?= url('admin/categories/' . $c['id'] . '/supprimer') ?>"><?= csrf_field() ?></form><?php endif; ?>
  </section>
</div>
