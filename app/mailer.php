<?php
declare(strict_types=1);

/**
 * Envoi d'e-mails HTML : SMTP de la boîte OVH si configuré (recommandé), sinon mail() de l'hébergement.
 * L'adresse d'expédition doit appartenir au domaine du site (ex : contact@surgimed.tn).
 */
function send_mail(string $to, string $subject, string $bodyHtml, ?string $replyTo = null): bool
{
    if (!valid_email($to)) return false;
    $smtpUser = setting('smtp_user');
    $from = setting('mail_from', $smtpUser ?: setting('contact_email', 'no-reply@' . preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost')));
    $siteName = setting('site_name', 'SurgiMed');
    $html = mail_template($subject, $bodyHtml);
    $replyTo = $replyTo && valid_email($replyTo) ? $replyTo : null;

    // 1) SMTP (boîte e-mail OVH) si configuré
    if (setting('smtp_enabled') === '1' && setting('smtp_host') && $smtpUser && setting('smtp_pass')) {
        $ok = smtp_send($to, $subject, $html, $from, $siteName, $replyTo);
        if ($ok === true) return true;
        error_log('[SurgiMed] SMTP : ' . $ok . ' — repli sur mail()');
    }

    // 2) Repli : fonction mail() de l'hébergement
    $headers = [
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'From: ' . mb_encode_mimeheader($siteName) . ' <' . $from . '>',
    ];
    if ($replyTo) $headers[] = 'Reply-To: ' . $replyTo;
    try {
        return @mail($to, mb_encode_mimeheader($subject), $html, implode("\r\n", $headers), '-f' . $from);
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Client SMTP minimal (SSL 465 ou STARTTLS 587), sans dépendance.
 * Retourne true, ou un message d'erreur (string).
 */
function smtp_send(string $to, string $subject, string $html, string $from, string $fromName, ?string $replyTo = null)
{
    $host = setting('smtp_host', 'ssl0.ovh.net');
    $port = (int)setting('smtp_port', '465');
    $secure = setting('smtp_secure', $port === 465 ? 'ssl' : 'tls');
    $user = setting('smtp_user');
    $pass = setting('smtp_pass');
    $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) return "connexion impossible à $host:$port ($errstr)";
    stream_set_timeout($fp, 20);
    $read = function () use ($fp): string {
        $data = '';
        while (($line = fgets($fp, 1024)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') break;
        }
        return $data;
    };
    $cmd = function (string $c, array $expect, ?string $label = null) use ($fp, $read) {
        if ($c !== '') fwrite($fp, $c . "\r\n");
        $r = $read();
        if (!in_array((int)substr($r, 0, 3), $expect, true)) {
            throw new RuntimeException(($label ?? strtok($c, ':') ?: 'connexion') . ' refusé' . (trim($r) !== '' ? ' (' . trim($r) . ')' : ''));
        }
        return $r;
    };
    try {
        $cmd('', [220]);
        $ehloHost = preg_replace('/[^a-z0-9.-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
        $cmd('EHLO ' . $ehloHost, [250]);
        if ($secure === 'tls') {
            $cmd('STARTTLS', [220]);
            if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) throw new RuntimeException('échec STARTTLS');
            $cmd('EHLO ' . $ehloHost, [250]);
        }
        $cmd('AUTH LOGIN', [334]);
        $cmd(base64_encode($user), [334], 'Authentification (adresse incorrecte)');
        $cmd(base64_encode($pass), [235], 'Authentification (adresse ou mot de passe incorrect)');
        $cmd('MAIL FROM:<' . $from . '>', [250]);
        $cmd('RCPT TO:<' . $to . '>', [250, 251]);
        $cmd('DATA', [354]);
        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $headers = [
            'Date: ' . date('r'),
            'From: ' . mb_encode_mimeheader($fromName) . ' <' . $from . '>',
            'To: <' . $to . '>',
            'Subject: ' . mb_encode_mimeheader($subject),
            'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $domain . '>',
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ];
        if ($replyTo) $headers[] = 'Reply-To: ' . $replyTo;
        $body = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($html), 76, "\r\n")) . "\r\n.";
        $cmd($body, [250], 'envoi du message');
        @fwrite($fp, "QUIT\r\n");
        fclose($fp);
        return true;
    } catch (Throwable $e) {
        @fclose($fp);
        return $e->getMessage();
    }
}

function admin_email(): string
{
    return setting('notify_email', setting('contact_email', ''));
}

function mail_template(string $title, string $body): string
{
    $site = e(setting('site_name', 'SurgiMed'));
    return '<!doctype html><html><body style="margin:0;background:#f3f6fb;font-family:Arial,sans-serif;color:#0b1437">'
        . '<table width="100%" cellpadding="0" cellspacing="0"><tr><td align="center" style="padding:30px 12px">'
        . '<table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#fff;border-radius:14px;overflow:hidden">'
        . '<tr><td style="background:linear-gradient(90deg,#1fb6ff,#3b5bfd,#a33cf2);background-color:#3b5bfd;padding:22px 28px;color:#fff;font-size:22px;font-weight:bold">' . $site . '</td></tr>'
        . '<tr><td style="padding:28px"><h2 style="margin:0 0 16px;font-size:20px">' . e($title) . '</h2>' . $body . '</td></tr>'
        . '<tr><td style="padding:16px 28px;background:#f7f9fc;font-size:12px;color:#6b7a99">' . $site . ' — Matériel médical &amp; biomédical</td></tr>'
        . '</table></td></tr></table></body></html>';
}
