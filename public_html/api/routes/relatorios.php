<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';
require_once __DIR__ . '/../middleware/permission.php';
require_once __DIR__ . '/../helpers/request.php';

$user = requireAuth();
requirePermission($user, 'perm_relatorios');
$db = Database::getInstance();
$tipo = queryString('tipo', 'resumo');

if ($tipo === 'resumo') {
    $counts = [
        'animais_ativos' => (int) $db->query('SELECT COUNT(*) FROM animais WHERE ativo = 1')->fetchColumn(),
        'agenda_proxima' => (int) $db->query('SELECT COUNT(*) FROM agenda_visitas WHERE data_visita >= CURDATE() AND status <> "Cancelado"')->fetchColumn(),
        'manutencoes_pendentes' => (int) $db->query('SELECT COUNT(*) FROM manutencoes WHERE status = "Pendente"')->fetchColumn(),
        'procedimentos_futuros' => (int) $db->query('SELECT COUNT(*) FROM procedimentos WHERE data_hora >= NOW()')->fetchColumn(),
    ];
    respond($counts);
}

if ($tipo === 'manutencoes') {
    $rows = $db->query(
        "SELECT m.*, c.nome_completo AS executor_nome
         FROM manutencoes m
         LEFT JOIN colaboradores c ON c.id = m.executor_id
         ORDER BY m.criado_em DESC"
    )->fetchAll();
    respond($rows);
}

if ($tipo === 'procedimentos') {
    $rows = $db->query(
        "SELECT p.*, e.nome_popular AS especie_nome, a.apelido AS animal_apelido
         FROM procedimentos p
         JOIN especies e ON e.id = p.especie_id
         LEFT JOIN animais a ON a.id = p.animal_id
         ORDER BY p.data_hora DESC"
    )->fetchAll();
    respond($rows);
}

if ($tipo === 'agenda') {
    $rows = $db->query('SELECT * FROM agenda_visitas ORDER BY data_visita DESC')->fetchAll();
    respond($rows);
}

error('Tipo de relatório inválido', 422);
