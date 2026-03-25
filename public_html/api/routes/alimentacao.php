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
            "SELECT ar.*, c.nome_completo AS colaborador_nome, e.nome_popular AS especie_nome,
                    a.apelido AS animal_apelido, al.nome AS alimento_nome
             FROM alimentacao_repteis ar
             JOIN colaboradores c ON c.id = ar.colaborador_id
             JOIN especies e ON e.id = ar.especie_id
             LEFT JOIN animais a ON a.id = ar.animal_id
             JOIN alimentos al ON al.id = ar.alimento_id
             WHERE ar.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Lançamento de alimentação não encontrado', 404);
        }
        respond($item);
    }

    $sql = "SELECT ar.*, c.nome_completo AS colaborador_nome, e.nome_popular AS especie_nome,
                   a.apelido AS animal_apelido, al.nome AS alimento_nome
            FROM alimentacao_repteis ar
            JOIN colaboradores c ON c.id = ar.colaborador_id
            JOIN especies e ON e.id = ar.especie_id
            LEFT JOIN animais a ON a.id = ar.animal_id
            JOIN alimentos al ON al.id = ar.alimento_id";

    $where = [];
    $values = [];

    $from = queryString('de');
    if ($from !== null) {
        $where[] = 'ar.data_hora >= ?';
        $values[] = $from . ' 00:00:00';
    }

    $to = queryString('ate');
    if ($to !== null) {
        $where[] = 'ar.data_hora <= ?';
        $values[] = $to . ' 23:59:59';
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY ar.data_hora DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    respond($stmt->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_lancamentos');
    ensureRequired($body, ['colaborador_id', 'data_hora', 'especie_id', 'alimento_id', 'tipo']);

    $allowed = ['colaborador_id','data_hora','especie_id','animal_id','alimento_id','peso','tipo','sobra','observacoes'];
    $newId = insertRow($db, 'alimentacao_repteis', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Alimentação registrada com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = ['colaborador_id','data_hora','especie_id','animal_id','alimento_id','peso','tipo','sobra','observacoes'];
    updateRow($db, 'alimentacao_repteis', $id, filterBody($body, $allowed));
    respond(['message' => 'Alimentação atualizada com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM alimentacao_repteis WHERE id = ?')->execute([$id]);
    respond(['message' => 'Alimentação removida com sucesso']);
}

error('Método não suportado para alimentação', 405);
