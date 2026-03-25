<?php
declare(strict_types=1);

if (!defined('JWT_SECRET')) {
    define('JWT_SECRET', getenv('JWT_SECRET') ?: 'troque_esta_chave_em_producao');
}
if (!defined('JWT_ALGO')) {
    define('JWT_ALGO', 'HS256');
}
if (!defined('JWT_TTL_SECONDS')) {
    define('JWT_TTL_SECONDS', 60 * 60 * 24 * 7);
}

