<?php
$brands = array_column(all('SELECT DISTINCT brand FROM products WHERE active = 1 AND brand IS NOT NULL AND brand <> "" AND brand NOT LIKE "%surgimed%" ORDER BY brand LIMIT 20'), 'brand');
?>
<!-- HERO -->
<section class="hero">
  <div class="hero-bg" aria-hidden="true">
    <span class="blob b1"></span><span class="blob b2"></span><span class="blob b3"></span>
    <svg class="hex h1" viewBox="0 0 100 100"><path d="M50 3l41 23.5v47L50 97 9 73.5v-47z"/></svg>
    <svg class="hex h2" viewBox="0 0 100 100"><path d="M50 3l41 23.5v47L50 97 9 73.5v-47z"/></svg>
    <svg class="hex h3" viewBox="0 0 100 100"><path d="M50 3l41 23.5v47L50 97 9 73.5v-47z"/></svg>
    <div class="grid-lines"></div>
  </div>
  <div class="container hero-inner">
    <div class="hero-copy">
      <span class="eyebrow fade-up"><span class="pulse"></span> <?= e(setting('hero_eyebrow', 'Matériel médical & biomédical professionnel')) ?></span>
      <h1 class="fade-up d1"><?= setting('hero_title') ? e(setting('hero_title')) : 'Équipez votre pratique avec du <span class="grad-text">matériel médical</span> de confiance' ?></h1>
      <p class="lead fade-up d2"><?= e(setting('hero_subtitle', 'Diagnostic, mobilier, instrumentation, consommables et urgence : SurgiMed accompagne cliniques, hôpitaux et cabinets avec des équipements certifiés, des prix transparents et des devis sur mesure.')) ?></p>
      <div class="hero-cta fade-up d3">
        <a href="<?= url('boutique') ?>" class="btn btn-grad btn-lg">Explorer le catalogue <?= icon('arrow', 'ico sm') ?></a>
        <a href="<?= url('devis') ?>" class="btn btn-ghost btn-lg"><?= icon('doc', 'ico sm') ?> Demander un devis</a>
      </div>
      <div class="hero-stats fade-up d4">
        <div><strong data-count="<?= max(50, $stats['products']) ?>">0</strong><span>Références</span></div>
        <div><strong data-count="<?= $stats['categories'] ?>">0</strong><span>Univers médicaux</span></div>
        <div><strong data-count="72" data-suffix="h">0</strong><span>Livraison max.</span></div>
      </div>
    </div>
    <div class="hero-visual fade-in d2">
      <div class="hero-img-wrap tilt">
        <img src="<?= asset('img/hero-doctor.jpg') ?>" alt="Médecin souriant dans son cabinet" class="hero-img">
        <div class="hero-img-shine"></div>
      </div>
      <div class="float-card fc1">
        <span class="fc-ico"><?= icon('truck') ?></span>
        <div><strong>Livraison rapide</strong><small>Partout en Tunisie</small></div>
      </div>
      <div class="float-card fc2">
        <span class="fc-ico violet"><?= icon('doc') ?></span>
        <div><strong>Devis sous 24 h</strong><small>Tarifs professionnels</small></div>
      </div>
      <div class="float-card fc3">
        <span class="fc-ico ok"><?= icon('shield') ?></span>
        <div><strong>Produits certifiés</strong><small>Normes CE &amp; ISO</small></div>
      </div>
      <div class="ecg" aria-hidden="true">
        <svg viewBox="0 0 300 60" preserveAspectRatio="none"><path d="M0 30 H80 L95 30 L105 8 L118 52 L130 18 L140 30 H190 L200 30 L208 20 L216 40 L224 30 H300"/></svg>
      </div>
    </div>
  </div>
</section>

<!-- AVANTAGES -->
<section class="features">
  <div class="container features-grid">
    <?php foreach ([
        ['truck', 'Livraison 24–72 h', 'Gratuite dès ' . money(setting('free_shipping_from', '300'))],
        ['doc', 'Devis personnalisé', 'Réponse sous 24 h ouvrées'],
        ['shield', 'Paiement sécurisé', 'À la livraison, virement ou carte'],
        ['headset', 'Conseil expert', 'Une équipe à votre écoute'],
    ] as $i => [$ic, $t, $d]): ?>
    <div class="feature reveal" style="--d: <?= $i * 80 ?>ms">
      <span class="feature-ico"><?= icon($ic) ?></span>
      <div><strong><?= e($t) ?></strong><span><?= e($d) ?></span></div>
    </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- CATEGORIES -->
<section class="section">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <span class="kicker">Nos univers</span>
        <h2>Explorez nos catégories</h2>
        <p>Tout l'équipement nécessaire pour les établissements de santé et les professionnels.</p>
      </div>
      <a href="<?= url('boutique') ?>" class="link-arrow">Tout le catalogue <?= icon('arrow', 'ico sm') ?></a>
    </div>
    <?php $nCat = count($categories); $extra = $nCat > 1 ? (4 - ($nCat + 3) % 4) % 4 : 0; ?>
    <div class="cat-grid">
      <?php foreach ($categories as $i => $c): ?>
      <a href="<?= url('categorie/' . $c['slug']) ?>" class="cat-card reveal <?= $i === 0 ? 'cat-lg' : '' ?> <?= $i > 0 && $i >= $nCat - $extra ? 'cat-wide' : '' ?>" style="--d: <?= $i * 60 ?>ms">
        <?php if ($c['image']): ?><img src="<?= upload_url($c['image']) ?>" alt="<?= e($c['name']) ?>" loading="lazy"><?php endif; ?>
        <div class="cat-overlay"></div>
        <span class="cat-ico"><?= icon($c['icon'] ?: 'box') ?></span>
        <div class="cat-info">
          <h3><?= e($c['name']) ?></h3>
          <span><?= (int)$c['total'] ?> produit<?= $c['total'] > 1 ? 's' : '' ?> <?= icon('arrow', 'ico xs') ?></span>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- PRODUITS -->
<section class="section section-soft">
  <div class="container">
    <div class="section-head reveal">
      <div>
        <span class="kicker">Boutique</span>
        <h2>Nos produits du moment</h2>
      </div>
      <div class="tabs" role="tablist">
        <button class="tab active" data-tab="t-featured" role="tab">Sélection</button>
        <?php if ($sales): ?><button class="tab" data-tab="t-sales" role="tab">Promotions</button><?php endif; ?>
        <button class="tab" data-tab="t-latest" role="tab">Nouveautés</button>
      </div>
    </div>
    <div class="tab-panel active" id="t-featured"><div class="product-grid"><?php foreach ($featured as $p) partial('product-card', ['p' => $p]); ?></div></div>
    <?php if ($sales): ?><div class="tab-panel" id="t-sales"><div class="product-grid"><?php foreach ($sales as $p) partial('product-card', ['p' => $p]); ?></div></div><?php endif; ?>
    <div class="tab-panel" id="t-latest"><div class="product-grid"><?php foreach ($latest as $p) partial('product-card', ['p' => $p]); ?></div></div>
    <div class="center mt-4 reveal"><a href="<?= url('boutique') ?>" class="btn btn-outline btn-lg">Voir tous les produits <?= icon('arrow', 'ico sm') ?></a></div>
  </div>
</section>

<!-- DEVIS PRO -->
<section class="section">
  <div class="container split">
    <div class="split-media reveal">
      <img src="<?= asset('img/bloc-operatoire.jpg') ?>" alt="Bloc opératoire équipé" loading="lazy">
      <div class="split-badge"><strong>+200</strong><span>établissements équipés</span></div>
    </div>
    <div class="split-copy reveal">
      <span class="kicker">Établissements de santé</span>
      <h2>Un projet d'équipement ? <span class="grad-text">Obtenez votre devis</span> sur mesure</h2>
      <p>Pour les équipements lourds, les commandes en volume ou l'aménagement complet d'un cabinet, d'une clinique ou d'un service hospitalier, nos conseillers établissent une offre adaptée à votre budget.</p>
      <ul class="checklist">
        <li><?= icon('check', 'ico sm') ?> Tarifs dégressifs pour les professionnels</li>
        <li><?= icon('check', 'ico sm') ?> Accompagnement technique et installation</li>
        <li><?= icon('check', 'ico sm') ?> Garantie constructeur et service après-vente</li>
        <li><?= icon('check', 'ico sm') ?> Réponse rapide sous 24 h ouvrées</li>
      </ul>
      <div class="btn-row">
        <a href="<?= url('devis') ?>" class="btn btn-grad btn-lg">Demander un devis <?= icon('arrow', 'ico sm') ?></a>
        <a href="<?= url('boutique', ['type' => 'devis']) ?>" class="btn btn-ghost btn-lg">Produits sur devis</a>
      </div>
    </div>
  </div>
</section>

<?php if ($quoteProducts): ?>
<section class="section pt-0">
  <div class="container">
    <div class="section-head reveal"><div><span class="kicker">Sur devis</span><h2>Équipements sur demande</h2></div></div>
    <div class="product-grid"><?php foreach ($quoteProducts as $p) partial('product-card', ['p' => $p]); ?></div>
  </div>
</section>
<?php endif; ?>

<!-- ETAPES -->
<section class="section section-dark">
  <div class="container">
    <div class="section-head center-head reveal">
      <div><span class="kicker light">Simple &amp; rapide</span><h2>Comment commander ?</h2></div>
    </div>
    <div class="steps">
      <?php foreach ([
          ['search', 'Trouvez votre équipement', 'Parcourez nos catégories ou utilisez la recherche par nom, marque ou référence.'],
          ['cart', 'Commandez ou demandez un devis', 'Ajoutez au panier les articles à prix fixe, ou envoyez une demande de devis pour les équipements sur mesure.'],
          ['card', 'Payez comme vous voulez', 'Paiement à la livraison, virement bancaire ou carte bancaire en ligne, avec ou sans compte.'],
          ['truck', 'Recevez votre commande', 'Livraison rapide et suivi de votre commande depuis votre espace client.'],
      ] as $i => [$ic, $t, $d]): ?>
      <div class="step reveal" style="--d: <?= $i * 100 ?>ms">
        <span class="step-num">0<?= $i + 1 ?></span>
        <span class="step-ico"><?= icon($ic) ?></span>
        <h3><?= e($t) ?></h3>
        <p><?= e($d) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CLIENTS -->
<section class="section">
  <div class="container split split-rev">
    <div class="split-copy reveal">
      <span class="kicker">Pourquoi SurgiMed</span>
      <h2>Le partenaire des professionnels de santé</h2>
      <p>Médecins généralistes, spécialistes, dentistes, kinésithérapeutes, infirmiers, cliniques et laboratoires : nous sélectionnons des marques reconnues et vous conseillons sur le matériel le plus adapté à votre activité.</p>
      <div class="audience">
        <?php foreach ([['stethoscope', 'Cabinets médicaux'], ['bed', 'Cliniques & hôpitaux'], ['heart', 'Kinés & rééducation'], ['drop', 'Laboratoires'], ['siren', 'Services d\'urgence'], ['user', 'Particuliers']] as [$ic, $t]): ?>
        <div class="aud"><?= icon($ic) ?><span><?= e($t) ?></span></div>
        <?php endforeach; ?>
      </div>
    </div>
    <div class="split-media reveal">
      <img src="<?= asset('img/equipe.jpg') ?>" alt="Équipe médicale au bloc opératoire" loading="lazy">
      <div class="split-badge alt"><strong>24/7</strong><span>commande en ligne</span></div>
    </div>
  </div>
</section>

<?php if (count($brands) >= 3): ?>
<section class="brands">
  <div class="marquee">
    <div class="marquee-track">
      <?php for ($r = 0; $r < 2; $r++): foreach ($brands as $b): ?><span><?= e($b) ?></span><?php endforeach; endfor; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="cta-band">
  <div class="container cta-inner reveal">
    <img src="<?= asset('img/chirurgie.jpg') ?>" alt="" class="cta-bg" loading="lazy">
    <div class="cta-content">
      <h2>Besoin d'un conseil pour choisir votre matériel ?</h2>
      <p>Nos experts vous répondent et vous orientent vers la meilleure solution.</p>
    </div>
    <div class="btn-row">
      <a href="tel:<?= e(preg_replace('/\s+/', '', setting('contact_phone', ''))) ?>" class="btn btn-light btn-lg"><?= icon('phone', 'ico sm') ?> Appeler</a>
      <a href="<?= url('contact') ?>" class="btn btn-ghost-light btn-lg">Nous écrire</a>
    </div>
  </div>
</section>
