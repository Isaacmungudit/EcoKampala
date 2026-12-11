<?php
declare(strict_types=1);

function sms_configured(): bool {
    $url = getenv('SMS_GATEWAY_URL');
    return is_string($url) && trim($url) !== '';
}

function sms_send(string $mobile, string $message): bool {
    if (!sms_configured() || !function_exists('curl_init')) return false;
    $url = trim((string)getenv('SMS_GATEWAY_URL'));
    $key = trim((string)(getenv('SMS_API_KEY') ?: ''));
    $sender = trim((string)(getenv('SMS_SENDER') ?: 'EcoKampala'));
    $payload = json_encode(['to' => $mobile, 'message' => $message, 'sender' => $sender], JSON_UNESCAPED_UNICODE);
    if ($payload === false) return false;
    $headers = ['Content-Type: application/json', 'Accept: application/json'];
    if ($key !== '') $headers[] = 'X-API-Key: ' . $key;
    $ch = curl_init($url);
    if ($ch === false) return false;
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $res = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $res !== false && $code >= 200 && $code < 300;
}
