<div class="toolbar"><p class="muted"><?= icon('mail', 'ico sm') ?> <?= $subscribers ?> abonné(s) à la newsletter</p></div>
<div class="panel p0">
  <?php if ($messages): ?>
  <table class="tbl">
    <thead><tr><th></th><th>Expéditeur</th><th>Sujet</th><th class="hide-sm">Date</th></tr></thead>
    <tbody>
    <?php foreach ($messages as $m): ?>
    <tr class="clickable <?= $m['is_read'] ? '' : 'unread' ?>" data-href="<?= url('admin/messages/' . $m['id']) ?>">
      <td style="width:14px"><?php if (!$m['is_read']): ?><span class="dot"></span><?php endif; ?></td>
      <td><a href="<?= url('admin/messages/' . $m['id']) ?>" class="strong"><?= e($m['name']) ?></a><br><small class="muted"><?= e($m['email']) ?></small></td>
      <td><?= e($m['subject'] ?: 'Sans objet') ?><br><small class="muted"><?= e(mb_strimwidth($m['message'], 0, 90, '…')) ?></small></td>
      <td class="hide-sm"><small><?= fr_date($m['created_at'], true) ?></small></td>
    </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php else: ?><div class="empty"><?= icon('inbox') ?><p>Aucun message reçu.</p></div><?php endif; ?>
</div>
