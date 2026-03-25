<?php
declare(strict_types=1);

require_once __DIR__ . '/response.php';

function ensureRequired(array $body, array $required): void
{
    foreach ($required as $field) {
        if (!isset($body[$field]) || $body[$field] === '' || $body[$field] === null) {
            error("Campo obrigatÃ³rio: {$field}", 422);
        }
    }
}

function filterBody(array $body, array $allowed): array
{
    $result = [];
    foreach ($allowed as $field) {
        if (array_key_exists($field, $body)) {
            $result[$field] = $body[$field];
        }
    }
    return $result;
}

function insertRow(PDO $db, string $table, array $data): int
{
    if (!$data) {
        error('Nenhum campo para inserir', 422);
    }
    $columns = array_keys($data);
    $placeholders = implode(',', array_fill(0, count($columns), '?'));
    $sql = sprintf(
        'INSERT INTO %s (%s) VALUES (%s)',
        $table,
        implode(',', $columns),
        $placeholders
    );
    $stmt = $db->prepare($sql);
    $stmt->execute(array_values($data));
    return (int) $db->lastInsertId();
}

function updateRow(PDO $db, string $table, int $id, array $data): void
{
    if (!$data) {
        error('Nenhum campo para atualizar', 422);
    }
    $sets = [];
    $values = [];
    foreach ($data as $column => $value) {
        $sets[] = "{$column} = ?";
        $values[] = $value;
    }
    $values[] = $id;
    $sql = sprintf('UPDATE %s SET %s WHERE id = ?', $table, implode(', ', $sets));
    $stmt = $db->prepare($sql);
    $stmt->execute($values);
}

