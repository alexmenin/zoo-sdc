<?php
declare(strict_types=1);

require_once __DIR__ . '/../helpers/response.php';

function requirePermission(array $user, string $permission): void
{
    if (!array_key_exists($permission, $user)) {
        error('PermissÃ£o ausente no token', 403);
    }

    if ((int) $user[$permission] !== 1) {
        error('Sem permissÃ£o para este mÃ³dulo', 403);
    }
}

