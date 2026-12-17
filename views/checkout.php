<?php
$v = fn($k) => e(old($k, $prefill[$k] ?? ''));
$err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : '';
$selected = old('payment_method', array_key_first($methods));
?>
<section class="page-hero slim">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container">
    <div class="checkout-steps">
      <a href="<?= url('panier') ?>" class="done"><b><?= icon('check', 'ico xs') ?></b> Panier</a><i></i><span class="active"><b>2</b> Coordonnées &amp; paiement</span><i></i><span><b>3</b> Confirmation</span>
    </div>
    <h1>Finaliser la commande</h1>
  </div>
</section>

<section class="section pt-3">
  <div class="container">
    <?php if (!$u): ?>
    <div class="notice reveal">
      <?= icon('user', 'ico') ?>
      <div>Déjà client ? <a href="<?= url('connexion', ['retour' => '/commande']) ?>">Connectez-vous</a> pour retrouver vos informations. Sinon, commandez directement en tant qu'invité.</div>
    </div>
    <?php endif; ?>

    <?php if ($errors): ?><div class="alert alert-error">Merci de corriger les champs indiqués.</div><?php endif; ?>

    <form method="post" class="checkout-layout" novalidate>
      <?= csrf_field() ?>
      <div class="checkout-main">
        <div class="card reveal">
          <h3><span class="step-dot">1</span> Vos coordonnées</h3>
          <div class="form-grid">
            <label class="field"><span>Prénom *</span><input name="first_name" value="<?= $v('first_name') ?>" required autocomplete="given-name"><?= $err('first_name') ?></label>
            <label class="field"><span>Nom *</span><input name="last_name" value="<?= $v('last_name') ?>" required autocomplete="family-name"><?= $err('last_name') ?></label>
            <label class="field"><span>E-mail *</span><input type="email" name="email" value="<?= $v('email') ?>" required autocomplete="email"><?= $err('email') ?></label>
            <label class="field"><span>Téléphone *</span><input type="tel" name="phone" value="<?= $v('phone') ?>" required autocomplete="tel"><?= $err('phone') ?></label>
            <label class="field col-2"><span>Établissement / Société (facultatif)</span><input name="company" value="<?= $v('company') ?>" autocomplete="organization"></label>
          </div>
        </div>

        <div class="card reveal">
          <h3><span class="step-dot">2</span> Adresse de livraison</h3>
          <div class="form-grid">
            <label class="field col-2"><span>Adresse *</span><input name="address" value="<?= $v('address') ?>" required autocomplete="street-address"><?= $err('address') ?></label>
            <label class="field"><span>Ville / Gouvernorat *</span><input name="city" value="<?= $v('city') ?>" required autocomplete="address-level2"><?= $err('city') ?></label>
            <label class="field"><span>Code postal</span><input name="postal_code" value="<?= $v('postal_code') ?>" autocomplete="postal-code"></label>
            <label class="field col-2"><span>Note pour la livraison (facultatif)</span><textarea name="notes" rows="2" placeholder="Horaires, étage, instructions…"><?= e(old('notes')) ?></textarea></label>
          </div>
          <?php if (!$u): ?>
          <label class="check mt-2"><input type="checkbox" name="create_account" value="1" <?= old('create_account') ? 'checked' : '' ?> data-toggle="#pwBox"><span></span>Créer un compte pour suivre mes commandes</label>
          <div id="pwBox" class="collapse <?= old('create_account') ? 'open' : '' ?>">
            <label class="field mt-2"><span>Mot de passe (8 caractères min.)</span><input type="password" name="password" autocomplete="new-password"><?= $err('password') ?></label>
          </div>
          <?php endif; ?>
        </div>

        <div class="card reveal">
          <h3><span class="step-dot">3</span> Mode de paiement</h3>
          <div class="pay-options">
            <?php foreach ($methods as $k => [$label, $desc, $ic]): ?>
            <label class="pay-option">
              <input type="radio" name="payment_method" value="<?= $k ?>" <?= $selected === $k ? 'checked' : '' ?>>
              <span class="pay-ico"><?= icon($ic) ?></span>
              <span class="pay-txt"><strong><?= e($label) ?></strong><small><?= e($desc) ?></small></span>
              <span class="pay-radio"></span>
            </label>
            <?php endforeach; ?>
          </div>
          <?= $err('payment_method') ?>
        </div>
      </div>

      <aside class="summary sticky reveal">
        <h3>Votre commande</h3>
        <div class="sum-items">
          <?php foreach ($cart['items'] as $it): ?>
          <div class="sum-item">
            <span class="sum-thumb"><img src="<?= product_main_image($it['product']) ?>" alt=""><b><?= $it['qty'] ?></b></span>
            <span class="grow small"><?= e($it['product']['name']) ?></span>
            <strong class="small"><?= money($it['line']) ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="sum-row"><span>Sous-total</span><strong><?= money($cart['subtotal']) ?></strong></div>
        <div class="sum-row"><span>Livraison</span><strong><?= $cart['shipping'] > 0 ? money($cart['shipping']) : 'Offerte' ?></strong></div>
        <div class="sum-row total"><span>Total TTC</span><strong><?= money($cart['total']) ?></strong></div>
        <label class="check small mt-2"><input type="checkbox" name="accept_terms" value="1" <?= old('accept_terms') ? 'checked' : '' ?>><span></span><b class="check-txt">J'accepte les <a href="<?= url('cgv') ?>" target="_blank">conditions générales de vente</a></b></label>
        <?= $err('accept_terms') ?>
        <button class="btn btn-grad btn-lg btn-block mt-2" type="submit"><?= icon('shield', 'ico sm') ?> Confirmer la commande</button>
      </aside>
    </form>
  </div>
</section>
