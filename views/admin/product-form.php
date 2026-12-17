<?php
$v = fn(string $k, $d = '') => $p[$k] ?? $d;
$err = fn(string $k) => isset($errors[$k]) ? '<span class="field-err">' . e($errors[$k]) . '</span>' : '';
$num = fn($x) => $x === null || $x === '' ? '' : rtrim(rtrim(number_format((float)$x, 3, '.', ''), '0'), '.');
$isQuote = $v('price_mode', 'price') === 'quote';
?>
<?php if ($errors): ?><div class="flash flash-error"><?= icon('x', 'ico sm') ?> Merci de corriger les champs signalés.</div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="pform" id="productForm">
  <?= csrf_field() ?>
  <div class="pform-main">

    <section class="panel">
      <div class="panel-head"><h2>Informations générales</h2></div>
      <div class="field">
        <label for="name">Nom de l'article *</label>
        <input id="name" name="name" value="<?= e($v('name')) ?>" required placeholder="Ex. Tensiomètre électronique bras">
        <?= $err('name') ?>
      </div>
      <div class="row-3">
        <div class="field">
          <label for="category_id">Catégorie</label>
          <select id="category_id" name="category_id">
            <option value="">— Aucune —</option>
            <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $v('category_id') == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php foreach ($c['children'] as $ch): ?><option value="<?= $ch['id'] ?>" <?= $v('category_id') == $ch['id'] ? 'selected' : '' ?>>&nbsp;&nbsp;— <?= e($ch['name']) ?></option><?php endforeach; ?>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="field">
          <label for="reference">Référence</label>
          <input id="reference" name="reference" value="<?= e($v('reference')) ?>" placeholder="SM-0001">
        </div>
        <div class="field">
          <label for="brand">Marque</label>
          <input id="brand" name="brand" value="<?= e($v('brand')) ?>" list="brands" placeholder="Omron, Littmann…">
          <datalist id="brands"><?php foreach ($brands as $b): ?><option value="<?= e($b) ?>"><?php endforeach; ?></datalist>
        </div>
      </div>
      <div class="field">
        <label for="short_description">Résumé <small class="muted">(affiché sous le titre et sur les cartes)</small></label>
        <textarea id="short_description" name="short_description" rows="2" maxlength="400"><?= e($v('short_description')) ?></textarea>
      </div>
      <div class="field">
        <label for="description">Description détaillée</label>
        <textarea id="description" name="description" rows="9"><?= e($v('description')) ?></textarea>
        <small class="hint">Astuce : laissez une ligne vide entre les paragraphes. « ## Titre » pour un sous-titre, « - élément » pour une liste, **texte** pour du gras.</small>
      </div>
      <div class="field">
        <label for="specifications">Caractéristiques techniques</label>
        <textarea id="specifications" name="specifications" rows="6" placeholder="Alimentation: 4 piles AA&#10;Mémoire: 2 x 60 mesures&#10;Garantie: 2 ans"><?= e($v('specifications')) ?></textarea>
        <small class="hint">Une caractéristique par ligne, au format « Clé: valeur ». Elles s'affichent sous forme de tableau.</small>
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><h2><?= icon('ruler', 'ico sm') ?> Dimensions</h2></div>
      <div class="row-4">
        <div class="field"><label for="length_cm">Longueur (cm)</label><input id="length_cm" name="length_cm" inputmode="decimal" value="<?= e($num($v('length_cm', null))) ?>"></div>
        <div class="field"><label for="width_cm">Largeur (cm)</label><input id="width_cm" name="width_cm" inputmode="decimal" value="<?= e($num($v('width_cm', null))) ?>"></div>
        <div class="field"><label for="height_cm">Hauteur (cm)</label><input id="height_cm" name="height_cm" inputmode="decimal" value="<?= e($num($v('height_cm', null))) ?>"></div>
        <div class="field"><label for="weight_kg">Poids (kg)</label><input id="weight_kg" name="weight_kg" inputmode="decimal" value="<?= e($num($v('weight_kg', null))) ?>"></div>
      </div>
      <div class="field">
        <label for="dimensions_note">Précision sur les dimensions</label>
        <input id="dimensions_note" name="dimensions_note" value="<?= e($v('dimensions_note')) ?>" placeholder="Ex. Hauteur réglable de 50 à 80 cm, charge max 150 kg">
      </div>
    </section>

    <section class="panel">
      <div class="panel-head"><h2>Photos</h2><small class="muted">JPG, PNG ou WEBP · 8 Mo max · la 1ʳᵉ photo est l'image principale</small></div>
      <div class="img-grid" id="imgGrid">
        <?php foreach ($images as $img): ?>
        <div class="img-item" draggable="true">
          <input type="hidden" name="image_order[]" value="<?= $img['id'] ?>">
          <img src="<?= upload_url($img['path']) ?>" alt="">
          <span class="img-main">Principale</span>
          <label class="img-del" title="Supprimer cette photo"><input type="checkbox" name="delete_images[]" value="<?= $img['id'] ?>"><?= icon('trash', 'ico sm') ?></label>
        </div>
        <?php endforeach; ?>
        <label class="img-add" for="images">
          <?= icon('plus') ?><span>Ajouter des photos</span>
          <input type="file" id="images" name="images[]" accept="image/jpeg,image/png,image/webp" multiple hidden>
        </label>
      </div>
      <div class="img-preview" id="imgPreview"></div>
      <?php if ($images): ?><small class="hint">Glissez-déposez les photos pour changer l'ordre. Cochez la corbeille pour supprimer une photo à l'enregistrement.</small><?php endif; ?>
    </section>
  </div>

  <aside class="pform-side">
    <section class="panel sticky-side">
      <div class="panel-head"><h2>Publication</h2></div>
      <label class="check"><input type="checkbox" name="active" value="1" <?= $v('active') ? 'checked' : '' ?>> <span>Visible sur le site</span></label>
      <label class="check"><input type="checkbox" name="featured" value="1" <?= $v('featured') ? 'checked' : '' ?>> <span>Mettre en avant (accueil)</span></label>
      <div class="field">
        <label for="stock_status">Disponibilité</label>
        <select id="stock_status" name="stock_status">
          <?php foreach (['in_stock' => 'En stock', 'on_order' => 'Sur commande', 'out_of_stock' => 'Rupture de stock'] as $k => $l): ?>
          <option value="<?= $k ?>" <?= $v('stock_status', 'in_stock') === $k ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="slug">Adresse (URL) <small class="muted">auto si vide</small></label>
        <input id="slug" name="slug" value="<?= e($v('slug')) ?>" placeholder="tensiometre-electronique">
      </div>
      <button class="btn btn-grad btn-block"><?= icon('check', 'ico sm') ?> Enregistrer</button>
      <?php if (!empty($p['id']) && !empty($p['slug'])): ?>
      <a href="<?= product_url($p) ?>" target="_blank" class="btn btn-outline btn-block mt-sm"><?= icon('eye', 'ico sm') ?> Voir sur le site</a>
      <?php endif; ?>
    </section>

    <section class="panel">
      <div class="panel-head"><h2><?= icon('tag', 'ico sm') ?> Prix</h2></div>
      <div class="seg">
        <label><input type="radio" name="price_mode" value="price" <?= !$isQuote ? 'checked' : '' ?>><span>Prix fixe</span></label>
        <label><input type="radio" name="price_mode" value="quote" <?= $isQuote ? 'checked' : '' ?>><span>Sur devis</span></label>
      </div>
      <div data-mode="price" <?= $isQuote ? 'hidden' : '' ?>>
        <div class="field">
          <label for="price">Prix TTC (<?= e(setting('currency_symbol', 'DT')) ?>) *</label>
          <input id="price" name="price" inputmode="decimal" value="<?= e($num($v('price', null))) ?>" placeholder="0.000">
          <?= $err('price') ?>
        </div>
        <label class="check"><input type="checkbox" name="on_sale" value="1" id="on_sale" <?= $v('on_sale') ? 'checked' : '' ?>> <span>Article soldé / en promotion</span></label>
        <div class="field" id="saleField" <?= $v('on_sale') ? '' : 'hidden' ?>>
          <label for="sale_price">Prix soldé (<?= e(setting('currency_symbol', 'DT')) ?>)</label>
          <input id="sale_price" name="sale_price" inputmode="decimal" value="<?= e($num($v('sale_price', null))) ?>">
          <small class="hint" id="saleHint"></small>
          <?= $err('sale_price') ?>
        </div>
      </div>
      <div data-mode="quote" <?= $isQuote ? '' : 'hidden' ?>>
        <p class="note"><?= icon('doc', 'ico sm') ?> Aucun prix affiché : le client verra un bouton « Demander un devis » et vous recevrez sa demande dans <strong>Devis</strong>.</p>
      </div>
    </section>

    <?php if (!empty($p['id'])): ?>
    <section class="panel">
      <div class="panel-head"><h2>Actions</h2></div>
      <button form="dupForm" class="btn btn-outline btn-block"><?= icon('folder', 'ico sm') ?> Dupliquer</button>
      <button form="delForm" class="btn btn-danger-soft btn-block mt-sm" data-confirm="Supprimer définitivement cet article et ses photos ?"><?= icon('trash', 'ico sm') ?> Supprimer</button>
    </section>
    <?php endif; ?>
  </aside>
</form>

<?php if (!empty($p['id'])): ?>
<form id="dupForm" method="post" action="<?= url('admin/produits/' . $p['id'] . '/dupliquer') ?>"><?= csrf_field() ?></form>
<form id="delForm" method="post" action="<?= url('admin/produits/' . $p['id'] . '/supprimer') ?>"><?= csrf_field() ?></form>
<?php endif; ?>
