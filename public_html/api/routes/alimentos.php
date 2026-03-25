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
        $stmt = $db->prepare('SELECT * FROM alimentos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Alimento não encontrado', 404);
        }
        respond($item);
    }

    $sql = 'SELECT * FROM alimentos';
    if (queryInt('ativo') === 1) {
        $sql .= ' WHERE ativo = 1';
    }
    $sql .= ' ORDER BY nome';
    respond($db->query($sql)->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_cadastros');
    ensureRequired($body, ['nome', 'tipo', 'unidade']);

    $allowed = [
        'nome','tipo','unidade','extrato_etereo','gordura','caloria','proteina','carboidrato',
        'vitaminas','amoniaco','acidos_graxos','ativo'
    ];

    $newId = insertRow($db, 'alimentos', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Alimento cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = [
        'nome','tipo','unidade','extrato_etereo','gordura','caloria','proteina','carboidrato',
        'vitaminas','amoniaco','acidos_graxos','ativo'
    ];

    updateRow($db, 'alimentos', $id, filterBody($body, $allowed));
    respond(['message' => 'Alimento atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }
    $db->prepare('UPDATE alimentos SET ativo = 0 WHERE id = ?')->execute([$id]);
    respond(['message' => 'Alimento removido com sucesso']);
}

error('Método não suportado para alimentos', 405);
