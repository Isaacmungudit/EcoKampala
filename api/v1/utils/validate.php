<?php
declare(strict_types=1);

function normalize_mobile(string $mobile): string {
    $m = preg_replace('/\s+/', '', trim($mobile));
    if (str_starts_with($m, '07')) $m = '+256' . substr($m, 1);
    if (str_starts_with($m, '2567')) $m = '+' . $m;
    return $m;
}

function valid_mobile(string $mobile): bool {
    return (bool) preg_match('/^\+2567\d{8}$/', normalize_mobile($mobile));
}

function require_fields(array $data, array $fields): void {
    foreach ($fields as $f) {
        if (!isset($data[$f]) || trim((string)$data[$f]) === '') {
            json_error('validation_error', "Field '$f' is required.", 422);
        }
    }
}
