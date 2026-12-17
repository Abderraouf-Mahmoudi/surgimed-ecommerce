<?php $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; ?>
<section class="auth">
  <div class="auth-visual" aria-hidden="true">
    <img src="<?= asset('img/hero-doctor.jpg') ?>" alt="">
    <div class="auth-visual-txt">
      <h2>Rejoignez SurgiMed</h2>
      <p>Historique de commandes, suivi des devis, adresse enregistrée : gagnez du temps à chaque commande.</p>
    </div>
  </div>
  <div class="auth-form">
    <form method="post" class="card fade-up" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">
      <h1>Créer un compte</h1>
      <p class="muted">Gratuit et en moins d'une minute.</p>
      <div class="form-grid">
        <label class="field"><span>Prénom *</span><input name="first_name" value="<?= e(old('first_name')) ?>" required><?= $err('first_name') ?></label>
        <label class="field"><span>Nom *</span><input name="last_name" value="<?= e(old('last_name')) ?>" required><?= $err('last_name') ?></label>
        <label class="field col-2"><span>E-mail *</span><input type="email" name="email" value="<?= e(old('email')) ?>" required><?= $err('email') ?></label>
        <label class="field"><span>Téléphone</span><input type="tel" name="phone" value="<?= e(old('phone')) ?>"></label>
        <label class="field"><span>Établissement</span><input name="company" value="<?= e(old('company')) ?>"></label>
        <label class="field"><span>Mot de passe *</span><input type="password" name="password" required minlength="8" autocomplete="new-password"><?= $err('password') ?></label>
        <label class="field"><span>Confirmation *</span><input type="password" name="password_confirm" required autocomplete="new-password"><?= $err('password_confirm') ?></label>
      </div>
      <button class="btn btn-grad btn-lg btn-block mt-2" type="submit">Créer mon compte</button>
      <p class="center mt-3">Déjà inscrit ? <a href="<?= url('connexion', ['retour' => $retour]) ?>">Se connecter</a></p>
    </form>
  </div>
</section>
