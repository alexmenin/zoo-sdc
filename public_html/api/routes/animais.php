<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/permission.php';
require_once __DIR__ . '/../helpers/request.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/crud.php';

$user = requireAuth();
$db = Database::getInstance();
$id = isset($segments[1]) ? (int) $segments[1] : null;
$body = requestBody();

function mapAnimalRow(array $row): array
{
    if (($row['alimentacao_tipo'] ?? '') === 'Espacada') {
        $baseDate = $row['data_entrada'] ?? date('Y-m-d');
        $ciclo = (int) ($row['ciclo_alimentar_dias'] ?? 0);
        $digestao = (int) ($row['digestao_dias'] ?? 0);
        if ($ciclo > 0 || $digestao > 0) {
            $days = $ciclo + $digestao;
            $dt = DateTime::createFromFormat('Y-m-d', (string) $baseDate) ?: new DateTime();
            $dt->modify('+' . $days . ' days');
            $row['proxima_alimentacao'] = $dt->format('Y-m-d');
        } else {
            $row['proxima_alimentacao'] = null;
        }
    } else {
        $row['proxima_alimentacao'] = null;
    }

    return $row;
}

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare(
            "SELECT a.*, e.nome_popular AS especie_nome, r.identificacao AS recinto_nome
             FROM animais a
             JOIN especies e ON e.id = a.especie_id
             LEFT JOIN recintos r ON r.id = a.recinto_id
             WHERE a.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $animal = $stmt->fetch();
        if (!$animal) {
            error('Animal não encontrado', 404);
        }
        respond(mapAnimalRow($animal));
    }

    $where = ['a.ativo = 1'];
    $values = [];

    $liberado = queryString('liberado_interacao');
    if ($liberado !== null) {
        $where[] = 'a.liberado_interacao = ?';
        $values[] = (int) $liberado;
    }

    $suffix = queryString('microchip_suffix');
    if ($suffix !== null) {
        $where[] = 'RIGHT(COALESCE(a.numero_microchip, ""), 4) = ?';
        $values[] = str_pad(substr($suffix, -4), 4, '0', STR_PAD_LEFT);
    }

    $especieId = queryInt('especie_id');
    if ($especieId !== null) {
        $where[] = 'a.especie_id = ?';
        $values[] = $especieId;
    }

    $sql = "SELECT a.*, e.nome_popular AS especie_nome, r.identificacao AS recinto_nome
            FROM animais a
            JOIN especies e ON e.id = a.especie_id
            LEFT JOIN recintos r ON r.id = a.recinto_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY COALESCE(a.apelido, a.nome_popular, a.nome_cientifico)";

    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    $items = $stmt->fetchAll();
    $items = array_map('mapAnimalRow', $items);
    respond($items);
}

if ($method === 'POST') {
    requirePermission($user, 'perm_cadastros');

    ensureRequired($body, ['unidade', 'especie_id', 'sexo']);
    $allowed = [
        'unidade',
        'especie_id',
        'recinto_id',
        'nome_popular',
        'nome_cientifico',
        'apelido',
        'numero_microchip',
        'numero_anilha',
        'sexo',
        'codigo_gefau',
        'origem_custo',
        'conveniado_id',
        'freq_pesagem_dias',
        'freq_exame_sangue_dias',
        'freq_exame_fezes_dias',
        'freq_checkup_dias',
        'freq_vermifugacao_dias',
        'freq_condicionamento_dias',
        'freq_enriquecimento_dias',
        'alimentacao_tipo',
        'ciclo_alimentar_dias',
        'digestao_dias',
        'liberado_interacao',
        'interacao_vezes_dia',
        'interacao_intervalo_min',
        'data_entrada',
        'estado_entrada',
        'origem_entrada',
        'documento_origem',
        'pais_origem',
        'uf_origem',
        'municipio_origem',
    ];

    $data = filterBody($body, $allowed);
    if (!isset($data['pais_origem'])) {
        $data['pais_origem'] = 'Brasil';
    }
    if (!isset($data['alimentacao_tipo'])) {
        $data['alimentacao_tipo'] = 'Diaria';
    }

    $idNew = insertRow($db, 'animais', $data);
    respond(['id' => $idNew, 'message' => 'Animal cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = [
        'recinto_id',
        'apelido',
        'numero_microchip',
        'numero_anilha',
        'sexo',
        'liberado_interacao',
        'interacao_vezes_dia',
        'interacao_intervalo_min',
        'alimentacao_tipo',
        'ciclo_alimentar_dias',
        'digestao_dias',
        'data_saida',
        'tipo_declaracao_saida',
        'estado_saida',
        'tipo_destino',
        'nome_destino',
        'documento_destino',
        'observacoes_saida',
        'ativo',
    ];
    $data = filterBody($body, $allowed);
    updateRow($db, 'animais', $id, $data);
    respond(['message' => 'Animal atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }
    $db->prepare('UPDATE animais SET ativo = 0 WHERE id = ?')->execute([$id]);
    respond(['message' => 'Animal removido com sucesso']);
}

error('Método não suportado para animais', 405);
