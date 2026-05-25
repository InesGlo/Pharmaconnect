<?php
// ================================================================
// PharmaConnect Rwanda — MTN MoMo Payment Helper
// ================================================================

function momoGetToken(): ?string {

    $credentials = base64_encode(MOMO_USER . ':' . MOMO_KEY);

    $ch = curl_init(MOMO_BASE_URL . '/collection/token/');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Basic ' . $credentials,
            'Ocp-Apim-Subscription-Key: ' . MOMO_SUBSCRIPTION_KEY,
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    $raw      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        error_log('[MoMo] Token curl error: ' . $curlErr);
        return null;
    }

    $response = json_decode($raw, true);

    if ($httpCode !== 200 || empty($response['access_token'])) {
        error_log('[MoMo] Token failed. HTTP ' . $httpCode . ' — ' . $raw);
        return null;
    }

    return $response['access_token'];
}

function momoRequestToPay(float $amount, string $phone, string $ref): array {

    $token = momoGetToken();
    if (!$token) {
        return ['success' => false, 'message' => 'Could not connect to MTN. Please try again.'];
    }

    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) === 9) {
        $phone = '250' . $phone;
    } elseif (strlen($phone) === 10 && $phone[0] === '0') {
        $phone = '250' . substr($phone, 1);
    }

    $body = json_encode([
        'amount'       => (string) $amount,
        'currency'     => MOMO_CURRENCY,
        'externalId'   => $ref,
        'payer'        => ['partyIdType' => 'MSISDN', 'partyId' => $phone],
        'payerMessage' => 'PharmaConnect Medicine Order',
        'payeeNote'    => 'Order payment ref: ' . $ref,
    ]);

    $ch = curl_init(MOMO_BASE_URL . '/collection/v1_0/requesttopay');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer '      . $token,
            'X-Reference-Id: '            . $ref,
            'X-Target-Environment: '      . MOMO_ENV,
            'Ocp-Apim-Subscription-Key: ' . MOMO_SUBSCRIPTION_KEY,
            'Content-Type: application/json',
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    $raw      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        error_log('[MoMo] requestToPay curl error: ' . $curlErr);
        return ['success' => false, 'message' => 'Network error. Please try again.'];
    }

    if ($httpCode === 202) {
        return ['success' => true, 'ref' => $ref];
    }

    error_log('[MoMo] requestToPay failed. HTTP ' . $httpCode . ' — ' . $raw);
    $resp = json_decode($raw, true);
    $msg  = $resp['message'] ?? ('MTN error ' . $httpCode . '. Please try again.');
    return ['success' => false, 'message' => $msg];
}

function momoCheckStatus(string $ref): string {

    $token = momoGetToken();
    if (!$token) {
        error_log('[MoMo] checkStatus — could not get token');
        return 'FAILED';
    }

    $ch = curl_init(MOMO_BASE_URL . '/collection/v1_0/requesttopay/' . $ref);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer '      . $token,
            'X-Target-Environment: '      . MOMO_ENV,
            'Ocp-Apim-Subscription-Key: ' . MOMO_SUBSCRIPTION_KEY,
        ],
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ]);

    $raw      = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($curlErr) {
        error_log('[MoMo] checkStatus curl error: ' . $curlErr);
        return 'FAILED';
    }

    if ($httpCode !== 200) {
        error_log('[MoMo] checkStatus HTTP ' . $httpCode . ' — ' . $raw);
        return 'FAILED';
    }

    $response = json_decode($raw, true);
    $status   = strtoupper($response['status'] ?? 'FAILED');
    error_log('[MoMo] checkStatus ref=' . $ref . ' status=' . $status);
    return $status;
}
