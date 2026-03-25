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

function semSenha(array $row): array
{
    unset($row['senha_hash']);
    return $row;
}

if ($method === 'GET') {
    if ($id) {
        $stmt = $db->prepare('SELECT * FROM colaboradores WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            error('Colaborador não encontrado', 404);
        }
        respond(semSenha($item));
    }

    $apenasAtivos = queryInt('ativos');
    $sql = 'SELECT * FROM colaboradores';
    if ($apenasAtivos === 1) {
        $sql .= ' WHERE ativo = 1';
    }
    $sql .= ' ORDER BY nome_completo';

    $items = $db->query($sql)->fetchAll();
    $items = array_map('semSenha', $items);
    respond($items);
}

if ($method === 'POST') {
    requirePermission($user, 'perm_cadastros');
    ensureRequired($body, ['apelido', 'nome_completo', 'email']);

    $senha = (string) ($body['senha'] ?? '');
    if ($senha === '' && empty($body['google_id']) && empty($body['apple_id'])) {
        error('Informe senha ou provedor social (Google/Apple)', 422);
    }

    $exists = $db->prepare('SELECT id FROM colaboradores WHERE email = ? LIMIT 1');
    $exists->execute([trim((string) $body['email'])]);
    if ($exists->fetch()) {
        error('E-mail já cadastrado', 409);
    }

    $data = [
        'apelido' => trim((string) $body['apelido']),
        'nome_completo' => trim((string) $body['nome_completo']),
        'celular' => $body['celular'] ?? null,
        'email' => trim((string) $body['email']),
        'funcao' => $body['funcao'] ?? null,
        'senha_hash' => $senha !== '' ? password_hash($senha, PASSWORD_BCRYPT) : null,
        'google_id' => $body['google_id'] ?? null,
        'apple_id' => $body['apple_id'] ?? null,
        'acesso' => $body['acesso'] ?? 'ZOO_SDC',
        'perm_cadastros' => (int) ($body['perm_cadastros'] ?? 1),
        'perm_manutencoes' => (int) ($body['perm_manutencoes'] ?? 1),
        'perm_lancamentos' => (int) ($body['perm_lancamentos'] ?? 1),
        'perm_relatorios' => (int) ($body['perm_relatorios'] ?? 1),
        'ativo' => (int) ($body['ativo'] ?? 1),
    ];

    $newId = insertRow($db, 'colaboradores', $data);
    respond(['id' => $newId, 'message' => 'Colaborador cadastrado com sucesso'], 201);
}

if ($method === 'PUT') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }

    $allowed = [
        'apelido',
        'nome_completo',
        'celular',
        'email',
        'funcao',
        'google_id',
        'apple_id',
        'acesso',
        'perm_cadastros',
        'perm_manutencoes',
        'perm_lancamentos',
        'perm_relatorios',
        'ativo',
    ];
    $data = filterBody($body, $allowed);
    if (isset($body['senha']) && trim((string) $body['senha']) !== '') {
        $data['senha_hash'] = password_hash((string) $body['senha'], PASSWORD_BCRYPT);
    }

    updateRow($db, 'colaboradores', $id, $data);
    respond(['message' => 'Colaborador atualizado com sucesso']);
}

if ($method === 'DELETE') {
    requirePermission($user, 'perm_cadastros');
    if (!$id) {
        error('ID obrigatório', 422);
    }
    $db->prepare('UPDATE colaboradores SET ativo = 0 WHERE id = ?')->execute([$id]);
    respond(['message' => 'Colaborador removido com sucesso']);
}

error('Método não suportado para colaboradores', 405);
