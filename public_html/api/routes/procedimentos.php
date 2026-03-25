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
$sub = $segments[2] ?? null;

function validarMicrochip(PDO $db, int $animalId, string $suffix): void
{
    $stmt = $db->prepare('SELECT id FROM animais WHERE id = ? AND RIGHT(COALESCE(numero_microchip, ""), 4) = ? LIMIT 1');
    $stmt->execute([$animalId, str_pad(substr($suffix, -4), 4, '0', STR_PAD_LEFT)]);
    if (!$stmt->fetch()) {
        error('Os 4 últimos dígitos do microchip não correspondem ao animal selecionado', 422);
    }
}

if ($method === 'POST' && $id && $sub === 'anexo') {
    requirePermission($user, 'perm_lancamentos');

    $exists = $db->prepare('SELECT id FROM procedimentos WHERE id = ? LIMIT 1');
    $exists->execute([$id]);
    if (!$exists->fetch()) {
        error('Procedimento não encontrado', 404);
    }

    $path = uploadArquivo('arquivo', 'procedimentos');
    $tipo = mime_content_type(UPLOAD_DIR . $path) ?: null;

    $stmt = $db->prepare('INSERT INTO procedimentos_anexos (procedimento_id, arquivo, tipo) VALUES (?,?,?)');
    $stmt->execute([$id, $path, $tipo]);

    respond(['id' => (int) $db->lastInsertId(), 'arquivo' => $path], 201);
}

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare(
            "SELECT p.*, c.nome_completo AS colaborador_nome, e.nome_popular AS especie_nome, a.apelido AS animal_apelido
             FROM procedimentos p
             JOIN colaboradores c ON c.id = p.colaborador_id
             JOIN especies e ON e.id = p.especie_id
             LEFT JOIN animais a ON a.id = p.animal_id
             WHERE p.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Procedimento não encontrado', 404);
        }

        $anexos = $db->prepare('SELECT id, arquivo, tipo, criado_em FROM procedimentos_anexos WHERE procedimento_id = ? ORDER BY id DESC');
        $anexos->execute([$id]);
        $item['anexos'] = $anexos->fetchAll();

        respond($item);
    }

    $where = ['1=1'];
    $values = [];

    $animalId = queryInt('animal_id');
    if ($animalId !== null) {
        $where[] = 'p.animal_id = ?';
        $values[] = $animalId;
    }

    $status = queryString('status');
    if ($status !== null) {
        $where[] = 'p.status = ?';
        $values[] = $status;
    }

    $from = queryString('de');
    if ($from !== null) {
        $where[] = 'p.data_hora >= ?';
        $values[] = $from . ' 00:00:00';
    }

    $to = queryString('ate');
    if ($to !== null) {
        $where[] = 'p.data_hora <= ?';
        $values[] = $to . ' 23:59:59';
    }

    $sql = "SELECT p.*, c.nome_completo AS colaborador_nome, e.nome_popular AS especie_nome, a.apelido AS animal_apelido
            FROM procedimentos p
            JOIN colaboradores c ON c.id = p.colaborador_id
            JOIN especies e ON e.id = p.especie_id
            LEFT JOIN animais a ON a.id = p.animal_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY p.data_hora DESC";

    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    respond($stmt->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_lancamentos');

    ensureRequired($body, ['colaborador_id', 'especie_id', 'status', 'local', 'data_hora']);
    if (!empty($body['animal_id']) && !empty($body['microchip_suffix'])) {
        validarMicrochip($db, (int) $body['animal_id'], (string) $body['microchip_suffix']);
    }

    $allowed = [
        'animal_id','especie_id','todos_individuo','colaborador_id','tipo_procedimento_id','status','social','local','data_hora',
        'motivo_atendimento','contencao','relato_alteracoes','historico_medico','microchip_conferido','medicamento_atual',
        'peso','temperatura','freq_cardiaca','freq_respiratoria','estado_corporal','nivel_consciencia','hidratacao','mucosa',
        'sintomas','exames_realizados','descricao_tecnica','observacoes'
    ];

    $data = filterBody($body, $allowed);
    if (isset($data['sintomas']) && is_array($data['sintomas'])) {
        $data['sintomas'] = json_encode($data['sintomas'], JSON_UNESCAPED_UNICODE);
    }

    $newId = insertRow($db, 'procedimentos', $data);
    respond(['id' => $newId, 'message' => 'Procedimento cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    if (!empty($body['animal_id']) && !empty($body['microchip_suffix'])) {
        validarMicrochip($db, (int) $body['animal_id'], (string) $body['microchip_suffix']);
    }

    $allowed = [
        'animal_id','especie_id','todos_individuo','colaborador_id','tipo_procedimento_id','status','social','local','data_hora',
        'motivo_atendimento','contencao','relato_alteracoes','historico_medico','microchip_conferido','medicamento_atual',
        'peso','temperatura','freq_cardiaca','freq_respiratoria','estado_corporal','nivel_consciencia','hidratacao','mucosa',
        'sintomas','exames_realizados','descricao_tecnica','observacoes'
    ];

    $data = filterBody($body, $allowed);
    if (isset($data['sintomas']) && is_array($data['sintomas'])) {
        $data['sintomas'] = json_encode($data['sintomas'], JSON_UNESCAPED_UNICODE);
    }

    updateRow($db, 'procedimentos', $id, $data);
    respond(['message' => 'Procedimento atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM procedimentos_anexos WHERE procedimento_id = ?')->execute([$id]);
    $db->prepare('DELETE FROM procedimentos WHERE id = ?')->execute([$id]);
    respond(['message' => 'Procedimento removido com sucesso']);
}

error('Método não suportado para procedimentos', 405);
