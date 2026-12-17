<?php [$sl, $sc] = order_status_label($o['status']); [$pl, $pc] = payment_status_label($o['payment_status']); ?>
<a href="<?= url('admin/commandes') ?>" class="back"><?= icon('arrow', 'ico sm flip') ?> Toutes les commandes</a>
<div class="detail-head">
  <div><h2><?= e($o['order_number']) ?></h2><small class="muted">Passée le <?= fr_date($o['created_at'], true) ?></small></div>
  <div><span class="pill pill-<?= $sc ?>"><?= $sl ?></span> <span class="pill pill-<?= $pc ?>">Paiement : <?= $pl ?></span></div>
</div>
<div class="grid-2 wide-left">
  <div>
    <section class="panel p0">
      <div class="panel-head pad"><h2>Articles</h2></div>
      <table class="tbl">
        <thead><tr><th>Article</th><th class="r hide-sm">Prix unit.</th><th class="c">Qté</th><th class="r">Total</th></tr></thead>
        <tbody>
        <?php foreach ($items as $it): ?>
        <tr>
          <td><?php if ($it['product_id']): ?><a href="<?= url('admin/produits/' . $it['product_id']) ?>" class="strong"><?= e($it['product_name']) ?></a><?php else: ?><strong><?= e($it['product_name']) ?></strong><?php endif; ?><?php if ($it['reference']): ?><br><small class="muted">Réf. <?= e($it['reference']) ?></small><?php endif; ?></td>
          <td class="r nowrap hide-sm"><?= money($it['unit_price']) ?></td>
          <td class="c"><?= (int)$it['quantity'] ?></td>
          <td class="r nowrap"><strong><?= money($it['line_total']) ?></strong></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td class="hide-sm"></td><td colspan="2" class="r">Sous-total</td><td class="r nowrap"><?= money($o['subtotal']) ?></td></tr>
          <tr><td class="hide-sm"></td><td colspan="2" class="r">Livraison</td><td class="r nowrap"><?= (float)$o['shipping'] > 0 ? money($o['shipping']) : 'Offerte' ?></td></tr>
          <tr class="total"><td class="hide-sm"></td><td colspan="2" class="r">Total</td><td class="r nowrap"><?= money($o['total']) ?></td></tr>
        </tfoot>
      </table>
    </section>
    <?php if ($o['notes']): ?>
    <section class="panel mt"><div class="panel-head"><h2>Note du client</h2></div><p><?= nl2br(e($o['notes'])) ?></p></section>
    <?php endif; ?>
  </div>
  <div>
    <section class="panel">
      <div class="panel-head"><h2>Traitement</h2></div>
      <form method="post">
        <?= csrf_field() ?>
        <div class="field"><label for="status">Statut de la commande</label>
          <select id="status" name="status"><?php foreach (['new', 'confirmed', 'shipped', 'delivered', 'cancelled'] as $s): ?><option value="<?= $s ?>" <?= $o['status'] === $s ? 'selected' : '' ?>><?= order_status_label($s)[0] ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label for="payment_status">Statut du paiement</label>
          <select id="payment_status" name="payment_status"><?php foreach (['pending', 'paid', 'failed', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $o['payment_status'] === $s ? 'selected' : '' ?>><?= payment_status_label($s)[0] ?></option><?php endforeach; ?></select>
        </div>
        <label class="check"><input type="checkbox" name="notify" value="1" checked> <span>Prévenir le client par e-mail si le statut change</span></label>
        <button class="btn btn-grad btn-block"><?= icon('check', 'ico sm') ?> Mettre à jour</button>
      </form>
    </section>
    <section class="panel mt">
      <div class="panel-head"><h2>Client</h2><?php if ($o['user_id']): ?><span class="pill pill-info">Compte client</span><?php else: ?><span class="pill pill-muted">Invité</span><?php endif; ?></div>
      <dl class="dl">
        <dt>Nom</dt><dd><?= e($o['first_name'] . ' ' . $o['last_name']) ?></dd>
        <?php if ($o['company']): ?><dt>Établissement</dt><dd><?= e($o['company']) ?></dd><?php endif; ?>
        <dt>E-mail</dt><dd><a href="mailto:<?= e($o['email']) ?>"><?= e($o['email']) ?></a></dd>
        <dt>Téléphone</dt><dd><a href="tel:<?= e($o['phone']) ?>"><?= e($o['phone']) ?></a></dd>
        <dt>Adresse</dt><dd><?= e($o['address']) ?><br><?= e(trim($o['postal_code'] . ' ' . $o['city'])) ?></dd>
      </dl>
    </section>
    <section class="panel mt">
      <div class="panel-head"><h2>Paiement</h2></div>
      <dl class="dl">
        <dt>Mode</dt><dd><?= e(payment_method_label($o['payment_method'])) ?></dd>
        <?php if ($o['payment_ref']): ?><dt>Référence</dt><dd><code><?= e($o['payment_ref']) ?></code></dd><?php endif; ?>
      </dl>
    </section>
  </div>
</div>
