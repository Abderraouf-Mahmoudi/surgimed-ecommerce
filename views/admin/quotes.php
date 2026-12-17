<div class="toolbar">
  <div class="chips">
    <a href="<?= url('admin/devis') ?>" class="chip <?= empty($_GET['status']) ? 'active' : '' ?>">Toutes</a>
    <?php foreach (['new', 'in_progress', 'sent', 'accepted', 'closed'] as $s): ?>
    <a href="<?= url('admin/devis', ['status' => $s]) ?>" class="chip <?= ($_GET['status'] ?? '') === $s ? 'active' : '' ?>"><?= quote_status_label($s)[0] ?></a>
    <?php endforeach; ?>
  </div>
</div>
<div class="panel p0">
  <?php if ($quotes): ?>
  <table class="tbl">
    <thead><tr><th>N°</th><th>Demandeur</th><th class="hide-sm">Date</th><th class="c">Articles</th><th>Statut</th></tr></thead>
    <tbody>
    <?php foreach ($quotes as $q): [$sl, $sc] = quote_status_label($q['status']); ?>
    <tr class="clickable" data-href="<?= url('admin/devis/' . $q['id']) ?>">
      <td><a href="<?= url('admin/devis/' . $q['id']) ?>" class="strong"><?= e($q['quote_number']) ?></a></td>
      <td><?= e($q['name']) ?><?php if ($q['company']): ?><br><small class="muted"><?= e($q['company']) ?></small><?php endif; ?></td>
      <td class="hide-sm"><small><?= fr_date($q['created_at'], true) ?></small></td>
      <td class="c"><?= (int)$q['nb'] ?></td>
      <td><span class="pill pill-<?= $sc ?>"><?= $sl ?></span></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><div class="empty"><?= icon('doc') ?><p>Aucune demande de devis.</p></div><?php endif; ?>
</div>
<?php require __DIR__ . '/_pagination.php'; ?>
