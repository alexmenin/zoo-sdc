<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/permission.php';
require_once __DIR__ . '/../helpers/request.php';
require_once __DIR__ . '/../helpers/crud.php';
require_once __DIR__ . '/../helpers/upload.php';

$user = requireAuth();
$db = Database::getInstance();
$id = isset($segments[1]) ? (int) $segments[1] : null;
$body = requestBody();

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare(
            "SELECT e.*, a.apelido AS animal_apelido, c.nome_completo AS colaborador_nome
             FROM enriquecimentos e
             JOIN animais a ON a.id = e.animal_id
             JOIN colaboradores c ON c.id = e.colaborador_id
             WHERE e.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Enriquecimento não encontrado', 404);
        }
        respond($item);
    }

    $sql = "SELECT e.*, a.apelido AS animal_apelido, c.nome_completo AS colaborador_nome
            FROM enriquecimentos e
            JOIN animais a ON a.id = e.animal_id
            JOIN colaboradores c ON c.id = e.colaborador_id";

    $where = [];
    $values = [];

    $animalId = queryInt('animal_id');
    if ($animalId !== null) {
        $where[] = 'e.animal_id = ?';
        $values[] = $animalId;
    }

    $from = queryString('de');
    if ($from !== null) {
        $where[] = 'e.data_hora >= ?';
        $values[] = $from . ' 00:00:00';
    }

    $to = queryString('ate');
    if ($to !== null) {
        $where[] = 'e.data_hora <= ?';
        $values[] = $to . ' 23:59:59';
    }

    if ($where) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }

    $sql .= ' ORDER BY e.data_hora DESC';
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    respond($stmt->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_lancamentos');

    $payload = $body;
    if (!empty($_POST)) {
        $payload = $_POST;
    }

    ensureRequired($payload, ['animal_id', 'colaborador_id', 'data_hora', 'descricao']);

    $allowed = ['animal_id', 'colaborador_id', 'data_hora', 'descricao', 'assinatura_profissional', 'observacoes'];
    $data = filterBody($payload, $allowed);

    if (isset($_FILES['foto'])) {
        $data['foto'] = uploadArquivo('foto', 'enriquecimento');
    } elseif (isset($payload['foto'])) {
        $data['foto'] = $payload['foto'];
    }

    $newId = insertRow($db, 'enriquecimentos', $data);
    respond(['id' => $newId, 'message' => 'Enriquecimento cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = ['animal_id', 'colaborador_id', 'data_hora', 'descricao', 'foto', 'assinatura_profissional', 'observacoes'];
    updateRow($db, 'enriquecimentos', $id, filterBody($body, $allowed));
    respond(['message' => 'Enriquecimento atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM enriquecimentos WHERE id = ?')->execute([$id]);
    respond(['message' => 'Enriquecimento removido com sucesso']);
}

error('Método não suportado para enriquecimento', 405);
