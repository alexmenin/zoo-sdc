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
        $stmt = $db->prepare('SELECT * FROM recintos WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Recinto não encontrado', 404);
        }
        respond($item);
    }

    $ativo = queryInt('ativo');
    $sql = 'SELECT * FROM recintos';
    if ($ativo !== null) {
        $sql .= ' WHERE ativo = ' . (int) $ativo;
    }
    $sql .= ' ORDER BY identificacao';
    respond($db->query($sql)->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_cadastros');
    ensureRequired($body, ['tipo', 'identificacao', 'setor']);

    $allowed = [
        'tipo','identificacao','setor','area_total_m2','altura','area_tanque_m2',
        'area_cambiamento_m2','area_maternidade_m2','descricao','descricao_do','ativo'
    ];

    $newId = insertRow($db, 'recintos', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Recinto cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = [
        'tipo','identificacao','setor','area_total_m2','altura','area_tanque_m2',
        'area_cambiamento_m2','area_maternidade_m2','descricao','descricao_do','ativo'
    ];
    updateRow($db, 'recintos', $id, filterBody($body, $allowed));
    respond(['message' => 'Recinto atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }
    $db->prepare('UPDATE recintos SET ativo = 0 WHERE id = ?')->execute([$id]);
    respond(['message' => 'Recinto removido com sucesso']);
}

error('Método não suportado para recintos', 405);
