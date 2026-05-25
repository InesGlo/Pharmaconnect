<?php
require_once __DIR__.'/config.php';

function sendSMS(string $phone, string $message): bool {
    if (!SMS_ENABLED) {
        // Log to file instead
        error_log("[SMS] To: $phone | Msg: $message");
        return true;
    }

    $url = AT_SANDBOX
        ? 'https://api.sandbox.africastalking.com/version1/messaging'
        : 'https://api.africastalking.com/version1/messaging';

    $data = http_build_query([
        'username' => AT_USERNAME,
        'to'       => $phone,
        'message'  => $message,
        'from'     => SMS_FROM,
    ]);

    $ctx = stream_context_create(['http'=>[
        'method'  => 'POST',
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\nApiKey: ".AT_API_KEY."\r\nAccept: application/json\r\n",
        'content' => $data,
        'timeout' => 8,
    ]]);

    $res = @file_get_contents($url, false, $ctx);
    if (!$res) { error_log('[SMS] Failed to reach AT API'); return false; }
    $d = json_decode($res, true);
    return isset($d['SMSMessageData']['Recipients'][0]['status'])
        && $d['SMSMessageData']['Recipients'][0]['status'] === 'Success';
}

function formatMoMoSMS(string $phone, float $amount, string $ref, string $pharmacyName): string {
    return "PharmaConnect Rwanda\nPayment Request: ".number_format($amount)." RWF\nRef: $ref\nPharmacy: $pharmacyName\nDial *182*7*1# to pay or wait for USSD push.\nThank you!";
}

function formatOrderSMS(string $status, int $orderId, string $pharmacyName): string {
    $msgs = [
        'approved'   => "Your order #$orderId at $pharmacyName has been APPROVED! Please log in to pay.",
        'rejected'   => "Your order #$orderId at $pharmacyName was rejected. Check the app for the reason.",
        'dispatched' => "Your order #$orderId from $pharmacyName is on its way! 🚚",
        'delivered'  => "Your order #$orderId has been delivered. Thank you for using PharmaConnect Rwanda!",
    ];
    return $msgs[$status] ?? "Your order #$orderId status updated to: $status";
}
