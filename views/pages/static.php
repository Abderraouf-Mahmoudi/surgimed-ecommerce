<?php
$site = e(setting('site_name', 'SurgiMed'));
$addr = e(setting('contact_address', 'Tunis, Tunisie'));
$mail = e(setting('contact_email', 'contact@surgimed.tn'));
$phone = e(setting('contact_phone', ''));
$defaults = [
'a-propos' => <<<HTML
<p><strong>$site</strong> est une société spécialisée dans la distribution de matériel médical et biomédical en Tunisie. Nous accompagnons les médecins, cliniques, hôpitaux, laboratoires, kinésithérapeutes et particuliers dans le choix et l'acquisition d'équipements fiables.</p>
<h3>Notre mission</h3>
<p>Rendre l'équipement médical de qualité accessible, avec des prix transparents, des conseils d'experts et une livraison rapide partout en Tunisie.</p>
<h3>Nos engagements</h3>
<ul><li>Des produits certifiés (CE, ISO) issus de marques reconnues</li><li>Un devis personnalisé sous 24 h pour les projets d'équipement</li><li>Un service après-vente réactif et la garantie constructeur</li><li>Plusieurs modes de paiement : à la livraison, virement, carte bancaire</li></ul>
HTML,
'livraison' => <<<HTML
<h3>Délais</h3>
<p>Les commandes sont expédiées sous 24 à 72 h ouvrées après confirmation, partout en Tunisie. Les équipements volumineux ou sur devis font l'objet d'un délai communiqué dans l'offre.</p>
<h3>Frais de livraison</h3>
<p>Les frais de livraison sont de <strong>{SHIP}</strong> par commande et sont <strong>offerts dès {FREE}</strong> d'achat.</p>
<h3>Retours</h3>
<p>Vous disposez de 10 jours à réception pour retourner un produit non utilisé, dans son emballage d'origine. Les consommables stériles ouverts ne sont ni repris ni échangés. Contactez-nous avant tout retour : $mail.</p>
HTML,
'cgv' => <<<HTML
<p>Les présentes conditions générales de vente régissent les ventes réalisées sur le site $site. Toute commande implique l'acceptation sans réserve de ces conditions.</p>
<h3>1. Produits</h3><p>Les produits sont décrits avec la plus grande exactitude possible. Les photographies sont non contractuelles. Certains équipements sont proposés sur devis.</p>
<h3>2. Prix</h3><p>Les prix sont indiqués en dinars tunisiens, toutes taxes comprises, hors frais de livraison. $site se réserve le droit de modifier ses prix à tout moment ; le prix appliqué est celui en vigueur lors de la validation de la commande.</p>
<h3>3. Commande</h3><p>La commande est validée après confirmation par nos services (appel ou e-mail). $site se réserve le droit d'annuler toute commande en cas de litige ou d'indisponibilité.</p>
<h3>4. Paiement</h3><p>Paiement à la livraison (espèces ou chèque), par virement bancaire ou par carte bancaire en ligne selon les moyens proposés.</p>
<h3>5. Livraison et retours</h3><p>Voir la page « Livraison &amp; retours ».</p>
<h3>6. Garantie</h3><p>Les produits bénéficient de la garantie constructeur. Les dispositifs médicaux doivent être utilisés conformément à leur notice.</p>
<h3>7. Litiges</h3><p>Les présentes CGV sont soumises au droit tunisien. En cas de litige, une solution amiable sera recherchée avant toute action judiciaire.</p>
HTML,
'mentions-legales' => <<<HTML
<h3>Éditeur du site</h3><p>$site<br>$addr<br>Téléphone : $phone<br>E-mail : $mail<br>Registre de commerce / Matricule fiscal : à compléter</p>
<h3>Hébergement</h3><p>OVH SAS — 2 rue Kellermann, 59100 Roubaix, France.</p>
<h3>Données personnelles</h3><p>Les informations collectées (commandes, devis, comptes clients) sont utilisées uniquement pour le traitement de vos demandes et ne sont jamais cédées à des tiers. Vous pouvez demander leur modification ou suppression à $mail.</p>
<h3>Crédits photos</h3><p>Photographies d'illustration : Unsplash (licence Unsplash).</p>
HTML,
];
$html = $custom ?: str_replace(['{SHIP}', '{FREE}'], [money(setting('shipping_fee', '8')), money(setting('free_shipping_from', '300'))], $defaults[$slug]);
?>
<section class="page-hero">
  <div class="page-hero-bg" aria-hidden="true"><span class="blob b1"></span><span class="blob b2"></span></div>
  <div class="container">
    <nav class="breadcrumb"><a href="<?= url('/') ?>">Accueil</a><?= icon('chev', 'ico xs') ?><span><?= e($title) ?></span></nav>
    <h1 class="fade-up"><?= e($title) ?></h1>
  </div>
</section>
<section class="section pt-3">
  <div class="container <?= $slug === 'a-propos' ? 'split' : 'narrow' ?>">
    <div class="card prose reveal"><?= $custom ? format_text($custom) : $html ?></div>
    <?php if ($slug === 'a-propos'): ?>
    <div class="split-media reveal"><img src="<?= asset('img/bloc-operatoire.jpg') ?>" alt="Équipement médical" loading="lazy"><div class="split-badge"><strong>100%</strong><span>matériel certifié</span></div></div>
    <?php endif; ?>
  </div>
</section>
