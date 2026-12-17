<div class="toolbar">
  <form method="get" class="filters-inline">
    <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Nom, e-mail, établissement…">
    <button class="btn btn-outline btn-sm"><?= icon('search', 'ico sm') ?></button>
  </form>
</div>
<div class="panel p0">
  <?php if ($customers): ?>
  <table class="tbl">
    <thead><tr><th>Client</th><th>Contact</th><th class="hide-sm">Ville</th><th class="c">Commandes</th><th class="r">Total</th><th class="hide-sm">Inscrit le</th></tr></thead>
    <tbody>
    <?php foreach ($customers as $u): ?>
    <tr>
      <td><strong><?= e($u['first_name'] . ' ' . $u['last_name']) ?></strong><?php if ($u['company']): ?><br><small class="muted"><?= e($u['company']) ?></small><?php endif; ?></td>
      <td><a href="mailto:<?= e($u['email']) ?>"><?= e($u['email']) ?></a><?php if ($u['phone']): ?><br><small class="muted"><?= e($u['phone']) ?></small><?php endif; ?></td>
      <td class="hide-sm"><?= e($u['city'] ?? '—') ?></td>
      <td class="c"><?php if ($u['nb']): ?><a href="<?= url('admin/commandes', ['q' => $u['email']]) ?>"><?= (int)$u['nb'] ?></a><?php else: ?>0<?php endif; ?></td>
      <td class="r nowrap"><?= money($u['spent']) ?></td>
      <td class="hide-sm"><small><?= fr_date($u['created_at']) ?></small></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><div class="empty"><?= icon('users') ?><p>Aucun client inscrit.</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/_pagination.php'; ?>
