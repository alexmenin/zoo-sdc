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
        $stmt = $db->prepare(
            "SELECT d.*, a.apelido AS animal_apelido, al.nome AS alimento_nome
             FROM dietas d
             JOIN animais a ON a.id = d.animal_id
             JOIN alimentos al ON al.id = d.alimento_id
             WHERE d.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Dieta não encontrada', 404);
        }
        respond($item);
    }

    $sql = "SELECT d.*, a.apelido AS animal_apelido, al.nome AS alimento_nome
            FROM dietas d
            JOIN animais a ON a.id = d.animal_id
            JOIN alimentos al ON al.id = d.alimento_id";

    $where = [];
    $values = [];

    $ativo = queryInt('ativo');
    if ($ativo !== null) {
        $where[] = 'd.ativo = ?';
        $values[] = $ativo;
    }

    $animalId = queryInt('animal_id');
    if ($animalId !== null) {
        $where[] = 'd.animal_id = ?';
        $values[] = $animalId;
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY d.id DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    respond($stmt->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_lancamentos');
    ensureRequired($body, ['animal_id', 'alimento_id']);

    $allowed = ['animal_id','alimento_id','quantidade','unidade_medida','frequencia','observacoes','ativo'];
    $newId = insertRow($db, 'dietas', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Dieta cadastrada com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = ['animal_id','alimento_id','quantidade','unidade_medida','frequencia','observacoes','ativo'];
    updateRow($db, 'dietas', $id, filterBody($body, $allowed));
    respond(['message' => 'Dieta atualizada com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('UPDATE dietas SET ativo = 0 WHERE id = ?')->execute([$id]);
    respond(['message' => 'Dieta removida com sucesso']);
}

error('Método não suportado para dieta', 405);
