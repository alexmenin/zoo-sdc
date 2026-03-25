<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/permission.php';
require_once __DIR__ . '/../helpers/request.php';
require_once __DIR__ . '/../helpers/crud.php';

$user = requireAuth();
$db = Database::getInstance();
$id = isset($segments[1]) ? (int) $segments[1] : null;
$body = requestBody();

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare('SELECT * FROM especies WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Espécie não encontrada', 404);
        }
        respond($item);
    }

    respond($db->query('SELECT * FROM especies ORDER BY nome_popular')->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_cadastros');
    ensureRequired($body, ['nome_cientifico', 'nome_popular', 'classe']);

    $newId = insertRow(
        $db,
        'especies',
        filterBody($body, ['nome_cientifico', 'nome_popular', 'classe'])
    );
    respond(['id' => $newId, 'message' => 'Espécie cadastrada com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    updateRow(
        $db,
        'especies',
        $id,
        filterBody($body, ['nome_cientifico', 'nome_popular', 'classe'])
    );
    respond(['message' => 'Espécie atualizada com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM especies WHERE id = ?')->execute([$id]);
    respond(['message' => 'Espécie removida com sucesso']);
}

error('Método não suportado para espécies', 405);
