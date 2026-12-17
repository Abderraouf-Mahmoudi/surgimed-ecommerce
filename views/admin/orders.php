<div class="toolbar">
  <form method="get" class="filters-inline">
    <input type="search" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="N°, nom, e-mail, téléphone…">
    <select name="status" onchange="this.form.submit()">
      <option value="">Tous les statuts</option>
      <?php foreach (['new', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $s): ?>
      <option value="<?= $s ?>" <?= ($_GET['status'] ?? '') === $s ? 'selected' : '' ?>><?= order_status_label($s)[0] ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-outline btn-sm"><?= icon('search', 'ico sm') ?></button>
  </form>
</div>
<div class="panel p0">
  <?php if ($orders): ?>
  <table class="tbl">
    <thead><tr><th>N°</th><th>Client</th><th class="hide-sm">Date</th><th class="hide-sm">Paiement</th><th>Total</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($orders as $o): [$sl, $sc] = order_status_label($o['status']); [$pl, $pc] = payment_status_label($o['payment_status']); ?>
    <tr class="clickable" data-href="<?= url('admin/commandes/' . $o['id']) ?>">
      <td><a href="<?= url('admin/commandes/' . $o['id']) ?>" class="strong"><?= e($o['order_number']) ?></a></td>
      <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?><br><small class="muted"><?= e($o['city']) ?> · <?= (int)$o['nb'] ?> art.</small></td>
      <td class="hide-sm"><small><?= fr_date($o['created_at'], true) ?></small></td>
      <td class="hide-sm"><small><?= e(payment_method_label($o['payment_method'])) ?></small><br><span class="pill pill-<?= $pc ?>"><?= $pl ?></span></td>
      <td class="nowrap"><strong><?= money($o['total']) ?></strong></td>
      <td><span class="pill pill-<?= $sc ?>"><?= $sl ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><div class="empty"><?= icon('cart') ?><p>Aucune commande pour le moment.</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/_pagination.php'; ?>
