<?php [$sl, $sc] = quote_status_label($qt['status']);
$lines = [];
foreach ($items as $it) $lines[] = '- ' . $it['product_name'] . ' x ' . (int)$it['quantity'] . ' : ' . '…… ' . setting('currency_symbol', 'DT');
$template = "Suite à votre demande de devis " . $qt['quote_number'] . ", veuillez trouver ci-dessous notre proposition :\n\n" . implode("\n", $lines) . "\n\nLivraison : ……\nDélai : ……\nValidité de l'offre : 30 jours\n\nNous restons à votre disposition pour tout complément d'information.\n\nCordialement,\nL'équipe " . setting('site_name', 'SurgiMed');
?>
<a href="<?= url('admin/devis') ?>" class="back"><?= icon('arrow', 'ico sm flip') ?> Toutes les demandes</a>
<div class="detail-head">
  <div><h2><?= e($qt['quote_number']) ?></h2><small class="muted">Reçue le <?= fr_date($qt['created_at'], true) ?></small></div>
  <span class="pill pill-<?= $sc ?>"><?= $sl ?></span>
</div>
<div class="grid-2 wide-left">
  <div>
    <section class="panel p0">
      <div class="panel-head pad"><h2>Articles demandés</h2></div>
      <?php if ($items): ?>
      <table class="tbl">
        <thead><tr><th>Article</th><th class="c">Qté</th><th class="r">Prix catalogue</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td><?php if ($it['product_id']): ?><a href="<?= url('admin/produits/' . $it['product_id']) ?>" class="strong"><?= e($it['product_name']) ?></a><?php else: ?><strong><?= e($it['product_name']) ?></strong><?php endif; ?><?php if ($it['reference']): ?><br><small class="muted">Réf. <?= e($it['reference']) ?></small><?php endif; ?></td>
          <td class="c"><?= (int)$it['quantity'] ?></td>
          <td class="r nowrap"><?php if (!$it['product_id']): ?>—<?php elseif ($it['price_mode'] === 'quote'): ?><span class="pill pill-violet">Sur devis</span><?php else: ?><?= money(product_price($it)) ?><?php endif; ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php else: ?><p class="pad muted">Demande générale (sans article précis).</p><?php endif; ?>
    </section>
    <?php if ($qt['message']): ?>
    <section class="panel mt"><div class="panel-head"><h2>Message du client</h2></div><p><?= nl2br(e($qt['message'])) ?></p></section>
    <?php endif; ?>
    <section class="panel mt">
      <div class="panel-head"><h2><?= icon('mail', 'ico sm') ?> Répondre par e-mail</h2><button type="button" class="btn btn-ghost btn-sm" id="useTemplate">Utiliser un modèle</button></div>
      <textarea form="quoteForm" name="reply" id="reply" rows="10" placeholder="Votre réponse au client (laisser vide pour ne pas envoyer d'e-mail)…"></textarea>
      <template id="replyTemplate"><?= e($template) ?></template>
      <small class="hint">L'e-mail est envoyé à <?= e($qt['email']) ?> lorsque vous cliquez sur « Enregistrer ». Pensez à passer le statut à « Devis envoyé ».</small>
    </section>
  </div>
  <div>
    <section class="panel">
      <div class="panel-head"><h2>Suivi</h2></div>
      <form method="post" id="quoteForm">
        <?= csrf_field() ?>
        <div class="field"><label for="status">Statut</label>
          <select id="status" name="status"><?php foreach (['new', 'in_progress', 'sent', 'accepted', 'closed'] as $s): ?><option value="<?= $s ?>" <?= $qt['status'] === $s ? 'selected' : '' ?>><?= quote_status_label($s)[0] ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label for="admin_note">Note interne <small class="muted">(non visible par le client)</small></label>
          <textarea id="admin_note" name="admin_note" rows="4"><?= e($qt['admin_note']) ?></textarea>
        </div>
        <button class="btn btn-grad btn-block"><?= icon('check', 'ico sm') ?> Enregistrer</button>
      </form>
    </section>
    <section class="panel mt">
      <div class="panel-head"><h2>Demandeur</h2><?php if ($qt['user_id']): ?><span class="pill pill-info">Compte client</span><?php endif; ?></div>
      <dl class="dl">
        <dt>Nom</dt><dd><?= e($qt['name']) ?></dd>
        <?php if ($qt['company']): ?><dt>Établissement</dt><dd><?= e($qt['company']) ?></dd><?php endif; ?>
        <dt>E-mail</dt><dd><a href="mailto:<?= e($qt['email']) ?>"><?= e($qt['email']) ?></a></dd>
        <dt>Téléphone</dt><dd><a href="tel:<?= e($qt['phone']) ?>"><?= e($qt['phone']) ?></a></dd>
        <?php if ($qt['city']): ?><dt>Ville</dt><dd><?= e($qt['city']) ?></dd><?php endif; ?>
      </dl>
    </section>
  </div>
</div>
