<?php
declare(strict_types=1);

function contact(): void
{
    $errors = [];
    if (is_post()) {
        csrf_check();
        $f = [];
        foreach (['name', 'email', 'phone', 'subject', 'message'] as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
        if ($f['name'] === '') $errors['name'] = 'Nom obligatoire.';
        if (!valid_email($f['email'])) $errors['email'] = 'E-mail invalide.';
        if (mb_strlen($f['message']) < 5) $errors['message'] = 'Message trop court.';
        if (!empty($_POST['website'])) $errors['name'] = 'Erreur.';
        if (!$errors && !throttle('contact', 15)) $errors['message'] = 'Merci de patienter quelques secondes.';
        if (!$errors) {
            q('INSERT INTO messages (name,email,phone,subject,message) VALUES (?,?,?,?,?)', [$f['name'], $f['email'], $f['phone'] ?: null, $f['subject'] ?: null, $f['message']]);
            if (admin_email()) {
                send_mail(admin_email(), 'Nouveau message : ' . ($f['subject'] ?: 'contact'), '<p><strong>' . e($f['name']) . '</strong> — ' . e($f['email']) . ' — ' . e($f['phone']) . '</p><p>' . nl2br(e($f['message'])) . '</p>', $f['email']);
            }
            clear_old();
            flash('success', 'Merci ! Votre message a bien été envoyé. Nous vous répondrons rapidement.');
            redirect('contact');
        }
        keep_old();
    }
    render('contact', ['title' => 'Contact', 'errors' => $errors]);
    clear_old();
}

function newsletter(): void
{
    csrf_check();
    $email = trim((string)($_POST['email'] ?? ''));
    if (valid_email($email)) {
        q('INSERT IGNORE INTO newsletter (email) VALUES (?)', [$email]);
        $msg = 'Merci, vous êtes inscrit(e) à notre newsletter.';
        $ok = true;
    } else {
        $msg = 'Adresse e-mail invalide.';
        $ok = false;
    }
    if (is_ajax()) json_out(['ok' => $ok, 'message' => $msg], $ok ? 200 : 422);
    flash($ok ? 'success' : 'error', $msg);
    back('/');
}

function static_page(string $slug): void
{
    $titles = [
        'a-propos' => 'À propos de SurgiMed',
        'livraison' => 'Livraison & retours',
        'cgv' => 'Conditions générales de vente',
        'mentions-legales' => 'Mentions légales',
    ];
    $custom = setting('page_' . str_replace('-', '_', $slug));
    render('pages/static', ['title' => $titles[$slug], 'custom' => $custom, 'slug' => $slug]);
}
