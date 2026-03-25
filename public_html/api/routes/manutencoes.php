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
            'SELECT m.*, c.nome_completo AS executor_nome FROM manutencoes m LEFT JOIN colaboradores c ON c.id = m.executor_id WHERE m.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Manutenção não encontrada', 404);
        }
        respond($item);
    }

    $status = queryString('status');
    $sql = 'SELECT m.*, c.nome_completo AS executor_nome FROM manutencoes m LEFT JOIN colaboradores c ON c.id = m.executor_id';
    if ($status !== null) {
        $stmt = $db->prepare($sql . ' WHERE m.status = ? ORDER BY FIELD(m.prioridade, "Urgente", "Media", "Baixa"), m.criado_em DESC');
        $stmt->execute([$status]);
        respond($stmt->fetchAll());
    }

    $sql .= ' ORDER BY FIELD(m.prioridade, "Urgente", "Media", "Baixa"), m.criado_em DESC';
    respond($db->query($sql)->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_manutencoes');
    ensureRequired($body, ['data_inclusao', 'tipo_servico', 'titulo']);

    $allowed = [
        'data_inclusao','tipo_servico','local','prioridade','titulo','descricao','materiais_necessarios',
        'status','data_baixa','hora_baixa','executor_id','observacoes_baixa'
    ];
    $data = filterBody($body, $allowed);
    if (isset($data['tipo_servico']) && is_array($data['tipo_servico'])) {
        $data['tipo_servico'] = json_encode($data['tipo_servico'], JSON_UNESCAPED_UNICODE);
    }

    $newId = insertRow($db, 'manutencoes', $data);
    respond(['id' => $newId, 'message' => 'Manutenção cadastrada com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_manutencoes');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = [
        'data_inclusao','tipo_servico','local','prioridade','titulo','descricao','materiais_necessarios',
        'status','data_baixa','hora_baixa','executor_id','observacoes_baixa'
    ];
    $data = filterBody($body, $allowed);
    if (isset($data['tipo_servico']) && is_array($data['tipo_servico'])) {
        $data['tipo_servico'] = json_encode($data['tipo_servico'], JSON_UNESCAPED_UNICODE);
    }

    updateRow($db, 'manutencoes', $id, $data);
    respond(['message' => 'Manutenção atualizada com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_manutencoes');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM manutencoes WHERE id = ?')->execute([$id]);
    respond(['message' => 'Manutenção removida com sucesso']);
}

error('Método não suportado para manutenções', 405);
