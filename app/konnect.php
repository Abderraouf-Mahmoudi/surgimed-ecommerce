<?php
declare(strict_types=1);

/**
 * Passerelle de paiement en ligne Konnect (Tunisie) : carte bancaire, e-DINAR, wallet.
 * Documentation : https://docs.konnect.network
 * Activez-la dans Admin > Paramètres (clé API + Wallet ID).
 */
function konnect_base(): string
{
    return setting('konnect_mode', 'sandbox') === 'live'
        ? 'https://api.konnect.network/api/v2'
        : 'https://api.sandbox.konnect.network/api/v2';
}

function konnect_request(string $method, string $path, ?array $body = null): ?array
{
    if (!function_exists('curl_init')) return null;
    $ch = curl_init(konnect_base() . $path);
    $headers = ['x-api-key: ' . setting('konnect_api_key'), 'Content-Type: application/json'];
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST  => $method,
        CURLOPT_HTTPHEADER     => $headers,
        CURLOPT_TIMEOUT        => 25,
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
    }
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($res === false || $code >= 400) {
        error_log('Konnect error ' . $code . ': ' . (string)$res);
        return null;
    }
    $data = json_decode((string)$res, true);
    return is_array($data) ? $data : null;
}

/** Crée un paiement et retourne l'URL de paiement (ou null) */
function konnect_init(array $order): ?string
{
    $amount = (int)round((float)$order['total'] * 1000); // millimes
    $res = konnect_request('POST', '/payments/init-payment', [
        'receiverWalletId'       => setting('konnect_wallet_id'),
        'token'                  => 'TND',
        'amount'                 => $amount,
        'type'                   => 'immediate',
        'description'            => 'Commande ' . $order['order_number'] . ' - ' . setting('site_name', 'SurgiMed'),
        'acceptedPaymentMethods' => ['wallet', 'bank_card', 'e-DINAR'],
        'lifespan'               => 30,
        'checkoutForm'           => false,
        'addPaymentFeesToAmount' => false,
        'firstName'              => $order['first_name'],
        'lastName'               => $order['last_name'],
        'phoneNumber'            => preg_replace('/\D/', '', $order['phone']),
        'email'                  => $order['email'],
        'orderId'                => $order['order_number'],
        'webhook'                => abs_url('paiement/konnect/retour', ['o' => $order['order_number'], 't' => $order['access_token']]),
        'theme'                  => 'light',
    ]);
    if (!$res || empty($res['payUrl'])) return null;
    q('UPDATE orders SET payment_ref = ? WHERE id = ?', [$res['paymentRef'] ?? null, $order['id']]);
    return $res['payUrl'];
}

/** Vérifie le statut d'un paiement : 'completed' | 'pending' | autre */
function konnect_status(string $paymentRef): ?string
{
    $res = konnect_request('GET', '/payments/' . rawurlencode($paymentRef));
    return $res['payment']['status'] ?? null;
}
