<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../middleware/auth.php';

requireAuth();
$db = Database::getInstance();

$animaisInteracao = $db->query(
    "SELECT a.id, a.apelido, a.numero_microchip, e.nome_popular, r.identificacao AS recinto
     FROM animais a
     JOIN especies e ON e.id = a.especie_id
     LEFT JOIN recintos r ON r.id = a.recinto_id
     WHERE a.liberado_interacao = 1 AND a.ativo = 1
     ORDER BY a.apelido"
)->fetchAll();

$agendamentos = $db->query(
    "SELECT id, data_visita, periodo, quantidade_visitantes, responsavel, status
     FROM agenda_visitas
     WHERE data_visita >= CURDATE() AND status <> 'Cancelado'
     ORDER BY data_visita
     LIMIT 8"
)->fetchAll();

$procedimentosPendentes = $db->query(
    "SELECT p.id, p.data_hora, p.status, p.local, e.nome_popular AS especie_nome, a.apelido, r.identificacao AS recinto
     FROM procedimentos p
     JOIN especies e ON e.id = p.especie_id
     LEFT JOIN animais a ON a.id = p.animal_id
     LEFT JOIN recintos r ON r.id = a.recinto_id
     WHERE p.data_hora >= NOW()
     ORDER BY p.data_hora
     LIMIT 20"
)->fetchAll();

$manutencoes = $db->query(
    "SELECT id, data_inclusao, prioridade, titulo, status
     FROM manutencoes
     WHERE status = 'Pendente'
     ORDER BY FIELD(prioridade, 'Urgente', 'Media', 'Baixa'), criado_em"
)->fetchAll();

respond([
    'animais_interacao' => $animaisInteracao,
    'agendamentos' => $agendamentos,
    'procedimentos_pendentes' => $procedimentosPendentes,
    'manutencoes' => $manutencoes,
]);
