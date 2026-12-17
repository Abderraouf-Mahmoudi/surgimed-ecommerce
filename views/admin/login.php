<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Connexion · SurgiMed Admin</title><meta name="robots" content="noindex, nofollow">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="adm-login">
  <div class="login-bg"><span></span><span></span><span></span></div>
  <form method="post" class="login-card">
    <?= csrf_field() ?>
    <img src="<?= asset('img/logo.png') ?>" alt="SurgiMed" class="login-logo">
    <h1>Espace administration</h1>
    <p class="muted">Connectez-vous pour gérer votre boutique.</p>
    <?php if ($error): ?><div class="flash flash-error"><?= e($error) ?></div><?php endif; ?>
    <label class="field"><span>E-mail</span><input type="email" name="email" required autofocus autocomplete="username"></label>
    <label class="field"><span>Mot de passe</span><input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-grad btn-block">Se connecter</button>
    <a href="<?= url('/') ?>" class="back">← Retour au site</a>
  </form>
</body></html>
