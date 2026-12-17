<?php
declare(strict_types=1);

function safe_return(string $r): string
{
    return (str_starts_with($r, '/') && !str_starts_with($r, '//')) ? $r : '/mon-compte';
}

function login(): void
{
    if (user()) redirect('mon-compte');
    $error = null;
    if (is_post()) {
        csrf_check();
        $email = trim((string)($_POST['email'] ?? ''));
        $u = one('SELECT * FROM users WHERE email = ?', [$email]);
        $_SESSION['_login_attempts'] = ($_SESSION['_login_attempts'] ?? 0) + 1;
        if ($_SESSION['_login_attempts'] > 8) {
            $error = 'Trop de tentatives. Réessayez dans quelques minutes.';
            if (empty($_SESSION['_login_lock'])) $_SESSION['_login_lock'] = time();
            if (time() - $_SESSION['_login_lock'] > 300) {
                $_SESSION['_login_attempts'] = 0;
                unset($_SESSION['_login_lock']);
            }
        } elseif ($u && password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$u['id'];
            $_SESSION['_login_attempts'] = 0;
            flash('success', 'Bienvenue ' . $u['first_name'] . ' !');
            redirect(safe_return((string)($_POST['retour'] ?? '/mon-compte')));
        } else {
            $error = 'E-mail ou mot de passe incorrect.';
        }
        keep_old();
    }
    render('account/login', ['title' => 'Connexion', 'error' => $error, 'retour' => (string)($_GET['retour'] ?? $_POST['retour'] ?? '/mon-compte')]);
    clear_old();
}

function register(): void
{
    if (user()) redirect('mon-compte');
    $errors = [];
    if (is_post()) {
        csrf_check();
        $f = [];
        foreach (['first_name', 'last_name', 'email', 'phone', 'company'] as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
        $pw = (string)($_POST['password'] ?? '');
        if ($f['first_name'] === '') $errors['first_name'] = 'Prénom obligatoire.';
        if ($f['last_name'] === '') $errors['last_name'] = 'Nom obligatoire.';
        if (!valid_email($f['email'])) $errors['email'] = 'E-mail invalide.';
        elseif (one('SELECT id FROM users WHERE email = ?', [$f['email']])) $errors['email'] = 'Un compte existe déjà avec cet e-mail.';
        if (strlen($pw) < 8) $errors['password'] = '8 caractères minimum.';
        elseif ($pw !== ($_POST['password_confirm'] ?? '')) $errors['password_confirm'] = 'Les mots de passe ne correspondent pas.';
        if (!$errors) {
            q('INSERT INTO users (first_name,last_name,email,phone,company,password_hash) VALUES (?,?,?,?,?,?)', [
                $f['first_name'], $f['last_name'], $f['email'], $f['phone'] ?: null, $f['company'] ?: null, password_hash($pw, PASSWORD_DEFAULT),
            ]);
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)db()->lastInsertId();
            send_mail($f['email'], 'Bienvenue chez ' . setting('site_name', 'SurgiMed'), '<p>Bonjour ' . e($f['first_name']) . ',</p><p>Votre compte a bien été créé. Vous pouvez désormais suivre vos commandes et demandes de devis depuis votre espace client.</p>');
            clear_old();
            flash('success', 'Votre compte a été créé. Bienvenue !');
            redirect(safe_return((string)($_POST['retour'] ?? '/mon-compte')));
        }
        keep_old();
    }
    render('account/register', ['title' => 'Créer un compte', 'errors' => $errors, 'retour' => (string)($_GET['retour'] ?? '/mon-compte')]);
    clear_old();
}

function logout(): void
{
    csrf_check();
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    flash('success', 'Vous êtes déconnecté.');
    redirect('/');
}

function account(): void
{
    $u = require_user();
    $errors = [];
    if (is_post()) {
        csrf_check();
        if (($_POST['action'] ?? '') === 'password') {
            if (!password_verify((string)($_POST['current'] ?? ''), $u['password_hash'])) $errors['current'] = 'Mot de passe actuel incorrect.';
            elseif (strlen((string)($_POST['password'] ?? '')) < 8) $errors['password'] = '8 caractères minimum.';
            else {
                q('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash((string)$_POST['password'], PASSWORD_DEFAULT), $u['id']]);
                flash('success', 'Mot de passe modifié.');
                redirect('mon-compte', ['onglet' => 'securite']);
            }
        } else {
            $f = [];
            foreach (['first_name', 'last_name', 'phone', 'company', 'address', 'city', 'postal_code'] as $k) $f[$k] = trim((string)($_POST[$k] ?? ''));
            if ($f['first_name'] === '' || $f['last_name'] === '') $errors['first_name'] = 'Nom et prénom obligatoires.';
            if (!$errors) {
                q('UPDATE users SET first_name=?, last_name=?, phone=?, company=?, address=?, city=?, postal_code=? WHERE id=?', [
                    $f['first_name'], $f['last_name'], $f['phone'] ?: null, $f['company'] ?: null, $f['address'] ?: null, $f['city'] ?: null, $f['postal_code'] ?: null, $u['id'],
                ]);
                flash('success', 'Profil mis à jour.');
                redirect('mon-compte', ['onglet' => 'profil']);
            }
        }
    }
    render('account/dashboard', [
        'title' => 'Mon compte',
        'u' => $u,
        'errors' => $errors,
        'tab' => $_GET['onglet'] ?? 'commandes',
        'orders' => all('SELECT * FROM orders WHERE user_id = ? OR email = ? ORDER BY created_at DESC', [$u['id'], $u['email']]),
        'quotes' => all('SELECT q.*, (SELECT COUNT(*) FROM quote_items i WHERE i.quote_id = q.id) AS nb FROM quotes q WHERE q.user_id = ? OR q.email = ? ORDER BY q.created_at DESC', [$u['id'], $u['email']]),
    ]);
}

function account_order(string $number): void
{
    $u = require_user();
    $order = one('SELECT * FROM orders WHERE order_number = ? AND (user_id = ? OR email = ?)', [$number, $u['id'], $u['email']]);
    if (!$order) not_found();
    render('order-success', [
        'title' => 'Commande ' . $number,
        'order' => $order,
        'items' => all('SELECT * FROM order_items WHERE order_id = ?', [$order['id']]),
        'fromAccount' => true,
    ]);
}
