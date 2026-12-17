<div class="grid-2">
  <section class="panel">
    <div class="panel-head"><h2>Mon profil</h2></div>
    <form method="post">
      <?= csrf_field() ?>
      <div class="field"><label>Nom</label><input name="name" value="<?= e($a['name']) ?>"></div>
      <div class="field"><label>E-mail de connexion</label><input value="<?= e($a['email']) ?>" disabled></div>
      <div class="field"><label>Mot de passe actuel</label><input type="password" name="current" autocomplete="current-password" required><?php if (!empty($errors['current'])): ?><span class="field-err"><?= e($errors['current']) ?></span><?php endif; ?></div>
      <div class="field"><label>Nouveau mot de passe</label><input type="password" name="password" minlength="8" autocomplete="new-password" required><?php if (!empty($errors['password'])): ?><span class="field-err"><?= e($errors['password']) ?></span><?php endif; ?></div>
      <button class="btn btn-grad"><?= icon('check', 'ico sm') ?> Mettre à jour</button>
    </form>
  </section>
  <section class="panel">
    <div class="panel-head"><h2>Administrateurs</h2></div>
    <table class="tbl compact">
      <tbody>
      <?php foreach ($admins as $ad): ?>
      <tr>
        <td><strong><?= e($ad['name']) ?></strong><br><small class="muted"><?= e($ad['email']) ?></small></td>
        <td class="r"><?php if ((int)$ad['id'] === (int)$a['id']): ?><span class="pill pill-info">Vous</span><?php else: ?>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $ad['id'] ?>"><button class="icon-btn" data-confirm="Retirer l'accès de cet administrateur ?" title="Supprimer"><?= icon('trash', 'ico sm') ?></button></form>
        <?php endif; ?></td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <h3 class="sub">Ajouter un administrateur</h3>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="action" value="add">
      <div class="row-2">
        <div class="field"><label>Nom</label><input name="name"></div>
        <div class="field"><label>E-mail</label><input type="email" name="email" required><?php if (!empty($errors['email'])): ?><span class="field-err"><?= e($errors['email']) ?></span><?php endif; ?></div>
      </div>
      <div class="field"><label>Mot de passe (8 caractères min.)</label><input type="password" name="password" minlength="8" autocomplete="new-password" required><?php if (!empty($errors['password_new'])): ?><span class="field-err"><?= e($errors['password_new']) ?></span><?php endif; ?></div>
      <button class="btn btn-outline"><?= icon('plus', 'ico sm') ?> Ajouter</button>
    </form>
  </section>
</div>
