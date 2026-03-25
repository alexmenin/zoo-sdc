<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$base = '/api';
if (str_starts_with($uri, $base)) {
    $uri = substr($uri, strlen($base));
}

$uri = trim($uri, '/');
$segments = $uri === '' ? [] : explode('/', $uri);
$resource = $segments[0] ?? '';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$routes = [
    'auth' => __DIR__ . '/routes/auth.php',
    'dashboard' => __DIR__ . '/routes/dashboard.php',
    'animais' => __DIR__ . '/routes/animais.php',
    'colaboradores' => __DIR__ . '/routes/colaboradores.php',
    'recintos' => __DIR__ . '/routes/recintos.php',
    'especies' => __DIR__ . '/routes/especies.php',
    'conveniados' => __DIR__ . '/routes/conveniados.php',
    'alimentos' => __DIR__ . '/routes/alimentos.php',
    'procedimentos' => __DIR__ . '/routes/procedimentos.php',
    'manutencoes' => __DIR__ . '/routes/manutencoes.php',
    'agenda' => __DIR__ . '/routes/agenda.php',
    'alimentacao' => __DIR__ . '/routes/alimentacao.php',
    'interacao' => __DIR__ . '/routes/interacao.php',
    'dieta' => __DIR__ . '/routes/dieta.php',
    'enriquecimento' => __DIR__ . '/routes/enriquecimento.php',
    'relatorios' => __DIR__ . '/routes/relatorios.php',
];

if (!isset($routes[$resource])) {
    error('Rota nÃ£o encontrada', 404);
}

require $routes[$resource];

