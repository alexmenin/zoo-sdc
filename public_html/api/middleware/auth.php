<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config/jwt.php';
require_once __DIR__ . '/../helpers/response.php';

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

function requireAuth(): array
{
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $auth = $headers['Authorization'] ?? $headers['authorization'] ?? '';

    if (!is_string($auth) || stripos($auth, 'Bearer ') !== 0) {
        error('Token nÃ£o fornecido', 401);
    }

    $token = trim(substr($auth, 7));
    if ($token === '') {
        error('Token nÃ£o fornecido', 401);
    }

    try {
        $decoded = JWT::decode($token, new Key(JWT_SECRET, JWT_ALGO));
        return (array) $decoded;
    } catch (Throwable $e) {
        error('Token invÃ¡lido ou expirado', 401);
    }
}

