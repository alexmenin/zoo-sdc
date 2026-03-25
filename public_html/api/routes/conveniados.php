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
        $stmt = $db->prepare('SELECT * FROM conveniados WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Conveniado não encontrado', 404);
        }
        respond($item);
    }

    $sql = 'SELECT * FROM conveniados';
    if (queryInt('ativo') === 1) {
        $sql .= ' WHERE ativo = 1';
    }
    $sql .= ' ORDER BY razao_social';
    respond($db->query($sql)->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_cadastros');
    ensureRequired($body, ['razao_social']);

    $allowed = [
        'nome_fantasia','razao_social','cnpj_cpf','ie_rg','endereco','fone','email',
        'participacao','valor','prazo_inicio','prazo_fim','observacoes','ativo'
    ];

    $newId = insertRow($db, 'conveniados', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Conveniado cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = [
        'nome_fantasia','razao_social','cnpj_cpf','ie_rg','endereco','fone','email',
        'participacao','valor','prazo_inicio','prazo_fim','observacoes','ativo'
    ];

    updateRow($db, 'conveniados', $id, filterBody($body, $allowed));
    respond(['message' => 'Conveniado atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }
    $db->prepare('UPDATE conveniados SET ativo = 0 WHERE id = ?')->execute([$id]);
    respond(['message' => 'Conveniado removido com sucesso']);
}

error('Método não suportado para conveniados', 405);
