<?php
declare(strict_types=1);

function json_response($data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $code, string $message, int $status = 400, array $extra = []): void {
    $payload = ['error' => array_merge(['code' => $code, 'message' => $message], $extra)];
    json_response($payload, $status);
}

function read_json_body(): array {
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data)) json_error('invalid_json', 'Invalid JSON body.', 400);
    return $data;
}
