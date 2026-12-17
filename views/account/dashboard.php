<?php $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; ?>
<section class="page-hero slim">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container account-hero">
    <div class="avatar"><?= e(mb_strtoupper(mb_substr($u['first_name'], 0, 1) . mb_substr($u['last_name'], 0, 1))) ?></div>
    <div class="grow">
      <h1>Bonjour <?= e($u['first_name']) ?></h1>
      <p class="muted">Client depuis le <?= fr_date($u['created_at']) ?></p>
    </div>
    <form action="<?= url('deconnexion') ?>" method="post"><?= csrf_field() ?><button class="btn btn-outline btn-sm"><?= icon('logout', 'ico sm') ?> Déconnexion</button></form>
  </div>
</section>
<section class="section pt-3">
  <div class="container">
    <div class="tabs account-tabs">
      <?php foreach (['commandes' => 'Mes commandes', 'devis' => 'Mes devis', 'profil' => 'Mon profil', 'securite' => 'Sécurité'] as $k => $l): ?>
      <a class="tab <?= $tab === $k ? 'active' : '' ?>" href="<?= url('mon-compte', ['onglet' => $k]) ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>

    <?php if ($tab === 'commandes'): ?>
      <?php if ($orders): ?>
      <div class="card"><table class="table">
        <thead><tr><th>N°</th><th>Date</th><th>Total</th><th>Paiement</th><th>Statut</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($orders as $o): [$sl, $sc] = order_status_label($o['status']); [$pl, $pc] = payment_status_label($o['payment_status']); ?>
          <tr><td><strong><?= e($o['order_number']) ?></strong></td><td><?= fr_date($o['created_at']) ?></td><td><?= money($o['total']) ?></td><td><span class="pill pill-<?= $pc ?>"><?= $pl ?></span></td><td><span class="pill pill-<?= $sc ?>"><?= $sl ?></span></td><td class="r"><a href="<?= url('mon-compte/commande/' . $o['order_number']) ?>" class="btn btn-sm btn-outline">Détails</a></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php else: ?>
      <div class="empty"><div class="empty-ico"><?= icon('cart') ?></div><h3>Aucune commande pour le moment</h3><a href="<?= url('boutique') ?>" class="btn btn-grad">Découvrir le catalogue</a></div>
      <?php endif; ?>

    <?php elseif ($tab === 'devis'): ?>
      <?php if ($quotes): ?>
      <div class="card"><table class="table">
        <thead><tr><th>N°</th><th>Date</th><th>Produits</th><th>Statut</th></tr></thead>
        <tbody>
        <?php foreach ($quotes as $q): [$ql, $qc] = quote_status_label($q['status']); ?>
          <tr><td><strong><?= e($q['quote_number']) ?></strong></td><td><?= fr_date($q['created_at']) ?></td><td><?= (int)$q['nb'] ?> produit(s)</td><td><span class="pill pill-<?= $qc ?>"><?= $ql ?></span></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
      <?php else: ?>
      <div class="empty"><div class="empty-ico"><?= icon('doc') ?></div><h3>Aucune demande de devis</h3><a href="<?= url('devis') ?>" class="btn btn-grad">Faire une demande</a></div>
      <?php endif; ?>

    <?php elseif ($tab === 'profil'): ?>
      <form method="post" class="card narrow-card">
        <?= csrf_field() ?>
        <div class="form-grid">
          <label class="field"><span>Prénom</span><input name="first_name" value="<?= e($u['first_name']) ?>"><?= $err('first_name') ?></label>
          <label class="field"><span>Nom</span><input name="last_name" value="<?= e($u['last_name']) ?>"></label>
          <label class="field"><span>E-mail</span><input value="<?= e($u['email']) ?>" disabled></label>
          <label class="field"><span>Téléphone</span><input name="phone" value="<?= e($u['phone']) ?>"></label>
          <label class="field col-2"><span>Établissement</span><input name="company" value="<?= e($u['company']) ?>"></label>
          <label class="field col-2"><span>Adresse</span><input name="address" value="<?= e($u['address']) ?>"></label>
          <label class="field"><span>Ville</span><input name="city" value="<?= e($u['city']) ?>"></label>
          <label class="field"><span>Code postal</span><input name="postal_code" value="<?= e($u['postal_code']) ?>"></label>
        </div>
        <button class="btn btn-grad mt-2">Enregistrer</button>
      </form>

    <?php else: ?>
      <form method="post" class="card narrow-card">
        <?= csrf_field() ?><input type="hidden" name="action" value="password">
        <label class="field"><span>Mot de passe actuel</span><input type="password" name="current" autocomplete="current-password"><?= $err('current') ?></label>
        <label class="field"><span>Nouveau mot de passe</span><input type="password" name="password" autocomplete="new-password"><?= $err('password') ?></label>
        <button class="btn btn-grad mt-2">Changer le mot de passe</button>
      </form>
    <?php endif; ?>
  </div>
</section>
