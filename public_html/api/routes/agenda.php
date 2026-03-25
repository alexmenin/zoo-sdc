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

function validarDataAgenda(PDO $db, string $data): void
{
    $dt = DateTime::createFromFormat('Y-m-d', $data);
    if (!$dt || $dt->format('Y-m-d') !== $data) {
        error('Data de visita inválida. Formato esperado: Y-m-d', 422);
    }

    $weekDay = (int) $dt->format('N');
    if ($weekDay >= 6) {
        error('Agenda não permite sábado ou domingo', 422);
    }

    $feriado = $db->prepare('SELECT id FROM feriados WHERE data = ? LIMIT 1');
    $feriado->execute([$data]);
    if ($feriado->fetch()) {
        error('Agenda não permite feriados cadastrados', 422);
    }
}

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare('SELECT * FROM agenda_visitas WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Agendamento não encontrado', 404);
        }
        respond($item);
    }

    $where = ['1=1'];
    $values = [];

    $from = queryString('de');
    if ($from !== null) {
        $where[] = 'data_visita >= ?';
        $values[] = $from;
    }

    $to = queryString('ate');
    if ($to !== null) {
        $where[] = 'data_visita <= ?';
        $values[] = $to;
    }

    $status = queryString('status');
    if ($status !== null) {
        $where[] = 'status = ?';
        $values[] = $status;
    }

    $sql = 'SELECT * FROM agenda_visitas WHERE ' . implode(' AND ', $where) . ' ORDER BY data_visita DESC, periodo';
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
    respond($stmt->fetchAll());
}

if ($method === 'POST') {
    requirePermission($user, 'perm_lancamentos');
    ensureRequired($body, ['data_visita', 'periodo', 'quantidade_visitantes']);
    validarDataAgenda($db, (string) $body['data_visita']);

    $allowed = [
        'data_visita','periodo','quantidade_visitantes','faixa_etaria','alimentacao',
        'responsavel','contato','observacoes','status'
    ];

    $newId = insertRow($db, 'agenda_visitas', filterBody($body, $allowed));
    respond(['id' => $newId, 'message' => 'Agenda cadastrada com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    if (isset($body['data_visita'])) {
        validarDataAgenda($db, (string) $body['data_visita']);
    }

    $allowed = [
        'data_visita','periodo','quantidade_visitantes','faixa_etaria','alimentacao',
        'responsavel','contato','observacoes','status'
    ];

    updateRow($db, 'agenda_visitas', $id, filterBody($body, $allowed));
    respond(['message' => 'Agenda atualizada com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_lancamentos');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $db->prepare('DELETE FROM agenda_visitas WHERE id = ?')->execute([$id]);
    respond(['message' => 'Agenda removida com sucesso']);
}

error('Método não suportado para agenda', 405);
