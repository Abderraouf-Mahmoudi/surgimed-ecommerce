<?php $err = fn($k) => isset($errors[$k]) ? '<span class="field-error">' . e($errors[$k]) . '</span>' : ''; $phone = setting('contact_phone', ''); ?>
<section class="page-hero">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container">
    <nav class="breadcrumb"><a href="<?= url('/') ?>">Accueil</a><?= icon('chev', 'ico xs') ?><span>Contact</span></nav>
    <h1 class="fade-up">Contactez-nous</h1>
    <p class="fade-up d1">Une question sur un produit, une commande ou un projet d'équipement ? Notre équipe vous répond rapidement.</p>
  </div>
</section>
<section class="section pt-3">
  <div class="container contact-layout">
    <div class="contact-cards">
      <a class="ccard reveal" href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><span class="feature-ico"><?= icon('phone') ?></span><div><strong>Téléphone</strong><span><?= e($phone) ?></span></div></a>
      <a class="ccard reveal" href="mailto:<?= e(setting('contact_email', '')) ?>"><span class="feature-ico"><?= icon('mail') ?></span><div><strong>E-mail</strong><span><?= e(setting('contact_email', '')) ?></span></div></a>
      <div class="ccard reveal"><span class="feature-ico"><?= icon('pin') ?></span><div><strong>Adresse</strong><span><?= e(setting('contact_address', 'Tunis, Tunisie')) ?></span></div></div>
      <div class="ccard reveal"><span class="feature-ico"><?= icon('clock') ?></span><div><strong>Horaires</strong><span><?= e(setting('opening_hours', 'Lun – Sam : 8h30 – 18h00')) ?></span></div></div>
      <?php if ($map = setting('map_embed_url')): ?><iframe class="map reveal" src="<?= e($map) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Carte"></iframe><?php endif; ?>
    </div>
    <form method="post" class="card reveal" novalidate>
      <?= csrf_field() ?>
      <h3>Envoyer un message</h3>
      <div class="form-grid">
        <label class="field"><span>Nom *</span><input name="name" value="<?= e(old('name', user()['first_name'] ?? '')) ?>" required><?= $err('name') ?></label>
        <label class="field"><span>E-mail *</span><input type="email" name="email" value="<?= e(old('email', user()['email'] ?? '')) ?>" required><?= $err('email') ?></label>
        <label class="field"><span>Téléphone</span><input type="tel" name="phone" value="<?= e(old('phone')) ?>"></label>
        <label class="field"><span>Sujet</span><input name="subject" value="<?= e(old('subject')) ?>"></label>
        <label class="field col-2"><span>Message *</span><textarea name="message" rows="6" required><?= e(old('message')) ?></textarea><?= $err('message') ?></label>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off">
      </div>
      <button class="btn btn-grad btn-lg mt-2" type="submit">Envoyer <?= icon('arrow', 'ico sm') ?></button>
    </form>
  </div>
</section>
