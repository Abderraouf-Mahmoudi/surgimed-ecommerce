<?php
[$sl, $sc] = order_status_label($order['status']);
[$pl, $pc] = payment_status_label($order['payment_status']);
$fromAccount = $fromAccount ?? false;
?>
<section class="section">
  <div class="container narrow">
    <?php if (!$fromAccount): ?>
    <div class="success-hero fade-up">
      <div class="success-check"><svg viewBox="0 0 52 52"><circle cx="26" cy="26" r="24"/><path d="M14 27l8 8 16-17"/></svg></div>
      <h1>Merci pour votre commande !</h1>
      <p>Votre commande <strong><?= e($order['order_number']) ?></strong> a bien été enregistrée. Un e-mail de confirmation a été envoyé à <strong><?= e($order['email']) ?></strong>.</p>
    </div>
    <?php else: ?>
    <a href="<?= url('mon-compte') ?>" class="btn btn-link">← Retour à mon compte</a>
    <h1>Commande <?= e($order['order_number']) ?></h1>
    <?php endif; ?>

    <div class="card reveal">
      <div class="order-head">
        <div><span class="muted small">Date</span><strong><?= fr_date($order['created_at'], true) ?></strong></div>
        <div><span class="muted small">Statut</span><span class="pill pill-<?= $sc ?>"><?= $sl ?></span></div>
        <div><span class="muted small">Paiement</span><span class="pill pill-<?= $pc ?>"><?= $pl ?></span></div>
        <div><span class="muted small">Mode</span><strong><?= e(payment_method_label($order['payment_method'])) ?></strong></div>
      </div>

      <?php if ($order['payment_method'] === 'bank' && $order['payment_status'] !== 'paid'): ?>
      <div class="notice mt-3"><?= icon('bank') ?><div><strong>Virement bancaire</strong><br><?= nl2br(e(setting('bank_details', 'Les coordonnées bancaires vous seront communiquées par e-mail.'))) ?><br>Référence à indiquer : <strong><?= e($order['order_number']) ?></strong></div></div>
      <?php elseif ($order['payment_method'] === 'cod'): ?>
      <div class="notice mt-3"><?= icon('cash') ?><div>Vous réglerez <strong><?= money($order['total']) ?></strong> à la livraison. Notre équipe vous appellera au <?= e($order['phone']) ?> pour confirmer.</div></div>
      <?php elseif ($order['payment_method'] === 'konnect' && $order['payment_status'] !== 'paid'): ?>
      <div class="notice mt-3"><?= icon('card') ?><div>Paiement en ligne en attente de confirmation. En cas de souci, contactez-nous.</div></div>
      <?php endif; ?>

      <table class="table mt-3">
        <thead><tr><th>Produit</th><th class="r">Qté</th><th class="r">Prix</th><th class="r">Total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
          <tr><td><?= e($it['product_name']) ?><?php if ($it['reference']): ?><br><small class="muted">Réf. <?= e($it['reference']) ?></small><?php endif; ?></td><td class="r"><?= (int)$it['quantity'] ?></td><td class="r"><?= money($it['unit_price']) ?></td><td class="r"><?= money($it['line_total']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr><td colspan="3" class="r">Sous-total</td><td class="r"><?= money($order['subtotal']) ?></td></tr>
          <tr><td colspan="3" class="r">Livraison</td><td class="r"><?= $order['shipping'] > 0 ? money($order['shipping']) : 'Offerte' ?></td></tr>
          <tr class="total"><td colspan="3" class="r">Total TTC</td><td class="r"><?= money($order['total']) ?></td></tr>
        </tfoot>
      </table>

      <div class="addr mt-3">
        <h4>Livraison</h4>
        <p><?= e($order['first_name'] . ' ' . $order['last_name']) ?><?= $order['company'] ? ' — ' . e($order['company']) : '' ?><br><?= e($order['address']) ?><br><?= e(trim($order['postal_code'] . ' ' . $order['city'])) ?><br><?= e($order['phone']) ?></p>
      </div>
    </div>
    <div class="btn-row center mt-4">
      <a href="<?= url('boutique') ?>" class="btn btn-grad">Continuer mes achats</a>
      <?php if (user()): ?><a href="<?= url('mon-compte') ?>" class="btn btn-outline">Mon compte</a><?php endif; ?>
    </div>
  </div>
</section>
