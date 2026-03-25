<?php
declare(strict_types=1);

if (!defined('DB_HOST')) {
    define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
}
if (!defined('DB_NAME')) {
    define('DB_NAME', getenv('DB_NAME') ?: 'zoo_sdc');
}
if (!defined('DB_USER')) {
    define('DB_USER', getenv('DB_USER') ?: 'seu_usuario');
}
if (!defined('DB_PASS')) {
    define('DB_PASS', getenv('DB_PASS') ?: 'sua_senha');
}
if (!defined('BASE_URL')) {
    define('BASE_URL', getenv('BASE_URL') ?: 'https://seudominio.com.br/api');
}
if (!defined('UPLOAD_DIR')) {
    define('UPLOAD_DIR', __DIR__ . '/../uploads/');
}
if (!defined('EMAIL_NOTIF')) {
    define('EMAIL_NOTIF', getenv('EMAIL_NOTIF') ?: 'minizoosc@gmail.com');
}
if (!defined('EMAIL_APP_PASS')) {
    define('EMAIL_APP_PASS', getenv('EMAIL_APP_PASS') ?: '');
}

class Database
{
    private static ?PDO $conn = null;

    public static function getInstance(): PDO
    {
        if (self::$conn === null) {
            self::$conn = new PDO(
                sprintf(
                    'mysql:host=%s;dbname=%s;charset=utf8mb4',
                    DB_HOST,
                    DB_NAME
                ),
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                ]
            );
        }

        return self::$conn;
    }
}

