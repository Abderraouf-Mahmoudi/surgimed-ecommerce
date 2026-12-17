<section class="auth">
  <div class="auth-visual" aria-hidden="true">
    <img src="<?= asset('img/doctor-stetho.jpg') ?>" alt="">
    <div class="auth-visual-txt">
      <h2>Votre espace professionnel</h2>
      <p>Suivez vos commandes, retrouvez vos devis et commandez plus rapidement.</p>
    </div>
  </div>
  <div class="auth-form">
    <form method="post" class="card fade-up">
      <?= csrf_field() ?>
      <input type="hidden" name="retour" value="<?= e($retour) ?>">
      <h1>Connexion</h1>
      <p class="muted">Heureux de vous revoir chez SurgiMed.</p>
      <?php if ($error): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
      <label class="field"><span>E-mail</span><input type="email" name="email" value="<?= e(old('email')) ?>" required autocomplete="email" autofocus></label>
      <label class="field"><span>Mot de passe</span><input type="password" name="password" required autocomplete="current-password"></label>
      <button class="btn btn-grad btn-lg btn-block mt-2" type="submit">Se connecter</button>
      <p class="center mt-3">Pas encore de compte ? <a href="<?= url('inscription', ['retour' => $retour]) ?>">Créer un compte</a></p>
      <p class="center muted small">Mot de passe oublié ? <a href="<?= url('contact') ?>">Contactez-nous</a></p>
    </form>
  </div>
</section>
