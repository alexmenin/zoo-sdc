<?php
declare(strict_types=1);

function respond($data, int $status = 200): void
{
    http_response_code($status);
    echo json_encode(
        [
            'success' => $status < 400,
            'data' => $data,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit();
}

function error(string $message, int $status = 400, array $extra = []): void
{
    http_response_code($status);
    echo json_encode(
        [
            'success' => false,
            'error' => $message,
            'details' => $extra,
        ],
        JSON_UNESCAPED_UNICODE
    );
    exit();
}

