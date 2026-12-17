<?php
$sv = fn(string $k, string $d = '') => e($s[$k] ?? $d);
$tabs = ['general' => 'Général', 'accueil' => 'Page d\'accueil', 'emails' => 'E-mails', 'livraison' => 'Livraison & paiement', 'konnect' => 'Paiement en ligne', 'reseaux' => 'Réseaux sociaux', 'pages' => 'Pages'];
if (!isset($tabs[$tab])) $tab = 'general';
$chk = fn(string $k) => !empty($s[$k]) && $s[$k] !== '0' ? 'checked' : '';
?>
<form method="post" class="settings" id="settingsForm">
  <?= csrf_field() ?>
  <input type="hidden" name="_tab" id="tabInput" value="<?= e($tab) ?>">
  <nav class="tabs" role="tablist">
    <?php foreach ($tabs as $k => $l): ?><button type="button" class="tab <?= $tab === $k ? 'active' : '' ?>" data-tab="<?= $k ?>"><?= $l ?></button><?php endforeach; ?>
  </nav>

  <section class="panel tab-pane" data-pane="general" <?= $tab === 'general' ? '' : 'hidden' ?>>
    <div class="row-2">
      <div class="field"><label>Nom du site</label><input name="site_name" value="<?= $sv('site_name', 'SurgiMed') ?>"></div>
      <div class="field"><label>Téléphone</label><input name="contact_phone" value="<?= $sv('contact_phone') ?>"></div>
      <div class="field"><label>E-mail de contact (affiché)</label><input type="email" name="contact_email" value="<?= $sv('contact_email') ?>"></div>
      <div class="field"><label>E-mail de réception des notifications</label><input type="email" name="notify_email" value="<?= $sv('notify_email') ?>" placeholder="Par défaut : e-mail de contact"><small class="hint">Nouvelles commandes, devis et messages.</small></div>
      <div class="field"><label>Adresse d'expédition des e-mails</label><input type="email" name="mail_from" value="<?= $sv('mail_from') ?>" placeholder="noreply@votre-domaine.tn"><small class="hint">Doit appartenir à votre domaine OVH pour éviter les spams.</small></div>
      <div class="field"><label>Horaires</label><input name="opening_hours" value="<?= $sv('opening_hours') ?>"></div>
    </div>
    <div class="field"><label>Adresse</label><input name="contact_address" value="<?= $sv('contact_address') ?>"></div>
    <div class="field"><label>Bandeau du haut</label><input name="topbar_text" value="<?= $sv('topbar_text') ?>"></div>
    <div class="field"><label>Texte du pied de page</label><textarea name="footer_text" rows="2"><?= $sv('footer_text') ?></textarea></div>
    <div class="field"><label>Lien Google Maps (intégration)</label><input name="map_embed_url" value="<?= $sv('map_embed_url') ?>" placeholder="https://www.google.com/maps/embed?pb=…"><small class="hint">Google Maps → Partager → Intégrer une carte → copiez uniquement l'adresse du src="…".</small></div>
  </section>

  <section class="panel tab-pane" data-pane="accueil" <?= $tab === 'accueil' ? '' : 'hidden' ?>>
    <div class="field"><label>Petit titre</label><input name="hero_eyebrow" value="<?= $sv('hero_eyebrow') ?>" placeholder="Matériel médical & biomédical professionnel"></div>
    <div class="field"><label>Grand titre</label><input name="hero_title" value="<?= $sv('hero_title') ?>" placeholder="Laisser vide pour le titre par défaut"></div>
    <div class="field"><label>Sous-titre</label><textarea name="hero_subtitle" rows="3"><?= $sv('hero_subtitle') ?></textarea></div>
    <div class="field"><label>Description pour Google (SEO)</label><textarea name="meta_description" rows="2" maxlength="300"><?= $sv('meta_description') ?></textarea></div>
  </section>

  <section class="panel tab-pane" data-pane="emails" <?= $tab === 'emails' ? '' : 'hidden' ?>>
    <p class="note"><?= icon('mail', 'ico sm') ?> Pour que les e-mails (confirmations de commande, réponses aux devis, notifications) arrivent bien et pas en spam, le site les envoie depuis une vraie boîte e-mail de votre domaine OVH (ex. <strong>commandes@surgimed.tn</strong>).</p>
    <label class="check"><input type="checkbox" name="smtp_enabled" value="1" <?= $chk('smtp_enabled') ?>> <span>Envoyer les e-mails via la boîte OVH (SMTP) — recommandé</span></label>
    <div class="row-2">
      <div class="field"><label>Serveur SMTP</label><input name="smtp_host" value="<?= $sv('smtp_host', 'ssl0.ovh.net') ?>"><small class="hint">OVH (MX Plan / E-mail Pro inclus à l'hébergement) : ssl0.ovh.net</small></div>
      <div class="row-2">
        <div class="field"><label>Port</label><input name="smtp_port" inputmode="numeric" value="<?= $sv('smtp_port', '465') ?>"></div>
        <div class="field"><label>Sécurité</label><select name="smtp_secure"><option value="ssl" <?= ($s['smtp_secure'] ?? 'ssl') === 'ssl' ? 'selected' : '' ?>>SSL (465)</option><option value="tls" <?= ($s['smtp_secure'] ?? '') === 'tls' ? 'selected' : '' ?>>STARTTLS (587)</option></select></div>
      </div>
      <div class="field"><label>Adresse e-mail (identifiant)</label><input type="email" name="smtp_user" value="<?= $sv('smtp_user') ?>" placeholder="commandes@surgimed.tn" autocomplete="off"></div>
      <div class="field"><label>Mot de passe de cette boîte</label><input type="password" name="smtp_pass" value="" autocomplete="new-password" placeholder="<?= !empty($s['smtp_pass']) ? '•••••••• (enregistré — laisser vide pour le conserver)' : 'Mot de passe de la boîte e-mail' ?>"></div>
    </div>
    <p class="hint">Pensez à mettre la même adresse dans « Adresse d'expédition des e-mails » (onglet Général). Les notifications de nouvelles commandes, devis et messages arrivent à l'« E-mail de réception des notifications ».</p>
    <div class="form-actions"><button class="btn btn-outline" name="_test_mail" value="1"><?= icon('mail', 'ico sm') ?> Enregistrer et envoyer un e-mail de test</button></div>
  </section>

  <section class="panel tab-pane" data-pane="livraison" <?= $tab === 'livraison' ? '' : 'hidden' ?>>
    <div class="row-4">
      <div class="field"><label>Devise</label><input name="currency_symbol" value="<?= $sv('currency_symbol', 'DT') ?>"></div>
      <div class="field"><label>Décimales</label><input type="number" min="0" max="3" name="currency_decimals" value="<?= $sv('currency_decimals', '3') ?>"></div>
      <div class="field"><label>Frais de livraison</label><input name="shipping_fee" inputmode="decimal" value="<?= $sv('shipping_fee', '0') ?>"></div>
      <div class="field"><label>Livraison offerte dès</label><input name="free_shipping_from" inputmode="decimal" value="<?= $sv('free_shipping_from') ?>" placeholder="vide = jamais"></div>
    </div>
    <h3 class="sub">Moyens de paiement proposés</h3>
    <label class="check"><input type="checkbox" name="pay_cod" value="1" <?= $chk('pay_cod') ?>> <span>Paiement à la livraison</span></label>
    <label class="check"><input type="checkbox" name="pay_bank" value="1" <?= $chk('pay_bank') ?>> <span>Virement bancaire</span></label>
    <label class="check"><input type="checkbox" name="pay_konnect" value="1" <?= $chk('pay_konnect') ?>> <span>Carte bancaire / e-DINAR via Konnect <small class="muted">(configurer l'onglet « Paiement en ligne »)</small></span></label>
    <div class="field"><label>Coordonnées bancaires (affichées pour le virement)</label><textarea name="bank_details" rows="4"><?= $sv('bank_details') ?></textarea></div>
  </section>

  <section class="panel tab-pane" data-pane="konnect" <?= $tab === 'konnect' ? '' : 'hidden' ?>>
    <p class="note"><?= icon('card', 'ico sm') ?> Konnect (konnect.network) permet d'encaisser les cartes bancaires tunisiennes et internationales ainsi que l'e-DINAR. Créez un compte marchand, puis copiez ici votre clé API et l'identifiant de votre portefeuille (wallet).</p>
    <div class="row-2">
      <div class="field"><label>Mode</label>
        <select name="konnect_mode"><option value="sandbox" <?= ($s['konnect_mode'] ?? '') !== 'live' ? 'selected' : '' ?>>Test (sandbox)</option><option value="live" <?= ($s['konnect_mode'] ?? '') === 'live' ? 'selected' : '' ?>>Production</option></select>
      </div>
      <div class="field"><label>Identifiant du portefeuille (wallet ID)</label><input name="konnect_wallet_id" value="<?= $sv('konnect_wallet_id') ?>" autocomplete="off"></div>
    </div>
    <div class="field"><label>Clé API</label><input type="password" name="konnect_api_key" value="" autocomplete="new-password" placeholder="<?= !empty($s['konnect_api_key']) ? '•••••••• (enregistrée — laisser vide pour la conserver)' : 'Collez votre clé API' ?>"></div>
    <small class="hint">Adresse de notification (webhook) gérée automatiquement : <code><?= e(abs_url('paiement/konnect/retour')) ?></code></small>
  </section>

  <section class="panel tab-pane" data-pane="reseaux" <?= $tab === 'reseaux' ? '' : 'hidden' ?>>
    <div class="row-2">
      <div class="field"><label><?= icon('facebook', 'ico sm') ?> Facebook</label><input name="social_facebook" value="<?= $sv('social_facebook') ?>" placeholder="https://facebook.com/…"></div>
      <div class="field"><label><?= icon('instagram', 'ico sm') ?> Instagram</label><input name="social_instagram" value="<?= $sv('social_instagram') ?>" placeholder="https://instagram.com/…"></div>
      <div class="field"><label><?= icon('linkedin', 'ico sm') ?> LinkedIn</label><input name="social_linkedin" value="<?= $sv('social_linkedin') ?>"></div>
      <div class="field"><label><?= icon('whatsapp', 'ico sm') ?> Numéro WhatsApp</label><input name="social_whatsapp" value="<?= $sv('social_whatsapp') ?>" placeholder="21620000000 (sans + ni espaces)"><small class="hint">Affiche le bouton WhatsApp flottant sur le site.</small></div>
    </div>
  </section>

  <section class="panel tab-pane" data-pane="pages" <?= $tab === 'pages' ? '' : 'hidden' ?>>
    <p class="note">Laissez un champ vide pour utiliser le texte proposé par défaut. Mise en forme : ligne vide entre paragraphes, « ## Titre », « - liste », **gras**.</p>
    <?php foreach (['page_a_propos' => 'À propos', 'page_livraison' => 'Livraison & retours', 'page_cgv' => 'Conditions générales de vente', 'page_mentions_legales' => 'Mentions légales'] as $k => $l): ?>
    <div class="field"><label><?= $l ?></label><textarea name="<?= $k ?>" rows="7"><?= $sv($k) ?></textarea></div>
    <?php endforeach; ?>
  </section>

  <div class="save-bar"><button class="btn btn-grad"><?= icon('check', 'ico sm') ?> Enregistrer les paramètres</button></div>
</form>
