<a href="<?= url('admin/messages') ?>" class="back"><?= icon('arrow', 'ico sm flip') ?> Tous les messages</a>
<section class="panel msg">
  <div class="panel-head">
    <div><h2><?= e($m['subject'] ?: 'Sans objet') ?></h2><small class="muted">De <strong><?= e($m['name']) ?></strong> · <?= fr_date($m['created_at'], true) ?></small></div>
  </div>
  <dl class="dl inline">
    <dt>E-mail</dt><dd><a href="mailto:<?= e($m['email']) ?>"><?= e($m['email']) ?></a></dd>
    <?php if ($m['phone']): ?><dt>Téléphone</dt><dd><a href="tel:<?= e($m['phone']) ?>"><?= e($m['phone']) ?></a></dd><?php endif; ?>
  </dl>
  <div class="msg-body"><?= nl2br(e($m['message'])) ?></div>
  <div class="form-actions">
    <a href="mailto:<?= e($m['email']) ?>?subject=<?= rawurlencode('Re: ' . ($m['subject'] ?: 'Votre message')) ?>" class="btn btn-grad"><?= icon('mail', 'ico sm') ?> Répondre</a>
    <form method="post"><?= csrf_field() ?><button class="btn btn-danger-soft" data-confirm="Supprimer ce message ?"><?= icon('trash', 'ico sm') ?> Supprimer</button></form>
  </div>
</section>
