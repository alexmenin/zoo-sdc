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

function validarInteracaoAnimal(PDO $db, ?int $animalId): void
{
    if ($animalId === null) {
        return;
    }

    $stmt = $db->prepare('SELECT id FROM animais WHERE id = ? AND liberado_interacao = 1 AND ativo = 1 LIMIT 1');
    $stmt->execute([$animalId]);
    if (!$stmt->fetch()) {
        error('Animal não liberado para interação', 422);
    }
}

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare(
            "SELECT i.*, c.nome_completo AS colaborador_nome, e.nome_popular AS especie_nome, a.apelido AS animal_apelido
             FROM interacoes i
             JOIN colaboradores c ON c.id = i.colaborador_id
             JOIN especies e ON e.id = i.especie_id
             LEFT JOIN animais a ON a.id = i.animal_id
             WHERE i.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Interação não encontrada', 404);
        }
        respond($item);
    }

    $sql = "SELECT i.*, c.nome_completo AS colaborador_nome, e.nome_popular AS especie_nome, a.apelido AS animal_apelido
            FROM interacoes i
            JOIN colaboradores c ON c.id = i.colaborador_id
            JOIN especies e ON e.id = i.especie_id
            LEFT JOIN animais a ON a.id = i.animal_id";

    $where = [];
    $values = [];

    $from = queryString('de');
    if ($from !== null) {
        $where[] = 'i.data_hora >= ?';
        $values[] = $from . ' 00:00:00';
    }

    $to = queryString('ate');
    if ($to !== null) {
        $where[] = 'i.data_hora <= ?';
        $values[] = $to . ' 23:59:59';
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY i.data_hora DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    respond($stmt->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_lancamentos');
    ensureRequired($body, ['colaborador_id', 'especie_id', 'data_hora', 'tipo_manejo', 'publico']);

    $animalId = isset($body['animal_id']) ? (int) $body['animal_id'] : null;
    validarInteracaoAnimal($db, $animalId);

    $allowed = [
        'colaborador_id','especie_id','animal_id','data_hora','tempo_manejo_min',
        'tipo_manejo','publico','sinal_estresse','observacoes'
    ];

    $newId = insertRow($db, 'interacoes', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Interação registrada com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $animalId = isset($body['animal_id']) ? (int) $body['animal_id'] : null;
    validarInteracaoAnimal($db, $animalId);

    $allowed = [
        'colaborador_id','especie_id','animal_id','data_hora','tempo_manejo_min',
        'tipo_manejo','publico','sinal_estresse','observacoes'
    ];

    updateRow($db, 'interacoes', $id, filterBody($body, $allowed));
    respond(['message' => 'Interação atualizada com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM interacoes WHERE id = ?')->execute([$id]);
    respond(['message' => 'Interação removida com sucesso']);
}

error('Método não suportado para interação', 405);
