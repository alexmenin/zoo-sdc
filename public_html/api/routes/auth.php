<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/jwt.php';
require_once __DIR__ . '/../helpers/response.php';
require_once __DIR__ . '/../helpers/request.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Firebase\JWT\JWT;

$db = Database::getInstance();
$body = requestBody();
$tipo = $segments[1] ?? 'login';

function issueToken(array $user): string
{
    return JWT::encode(
        [
            'id' => (int) $user['id'],
            'email' => (string) $user['email'],
            'acesso' => (string) ($user['acesso'] ?? 'ZOO_SDC'),
            'perm_cadastros' => (int) ($user['perm_cadastros'] ?? 0),
            'perm_manutencoes' => (int) ($user['perm_manutencoes'] ?? 0),
            'perm_lancamentos' => (int) ($user['perm_lancamentos'] ?? 0),
            'perm_relatorios' => (int) ($user['perm_relatorios'] ?? 0),
            'exp' => time() + JWT_TTL_SECONDS,
        ],
        JWT_SECRET,
        JWT_ALGO
    );
}

function base64UrlDecode(string $data): string
{
    $remainder = strlen($data) % 4;
    if ($remainder > 0) {
        $data .= str_repeat('=', 4 - $remainder);
    }
    return base64_decode(strtr($data, '-_', '+/')) ?: '';
}

function googleTokenInfo(string $idToken): array
{
    if ($idToken === '') {
        error('id_token do Google não informado', 422);
    }

    $url = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $raw = curl_exec($ch);
    $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($raw === false || $http >= 400) {
        error('Token Google inválido', 401);
    }

    $data = json_decode($raw, true);
    if (!is_array($data) || empty($data['email'])) {
        error('Token Google inválido', 401);
    }

    $expectedAud = getenv('GOOGLE_CLIENT_ID') ?: '';
    if ($expectedAud !== '' && ($data['aud'] ?? '') !== $expectedAud) {
        error('Token Google com client_id diferente', 401);
    }

    return $data;
}

function jwkToPem(array $jwk): string
{
    $modulus = base64UrlDecode((string) ($jwk['n'] ?? ''));
    $exponent = base64UrlDecode((string) ($jwk['e'] ?? ''));

    $encodeLength = static function (int $length): string {
        if ($length <= 0x7F) {
            return chr($length);
        }
        $temp = ltrim(pack('N', $length), "\x00");
        return chr(0x80 | strlen($temp)) . $temp;
    };

    $encodeInteger = static function (string $value) use ($encodeLength): string {
        if (ord($value[0]) > 0x7f) {
            $value = "\x00" . $value;
        }
        return "\x02" . $encodeLength(strlen($value)) . $value;
    };

    $rsaPublicKey = "\x30" . $encodeLength(
        strlen($encodeInteger($modulus)) + strlen($encodeInteger($exponent))
    ) . $encodeInteger($modulus) . $encodeInteger($exponent);

    $algo = "\x30\x0d\x06\x09\x2a\x86\x48\x86\xf7\x0d\x01\x01\x01\x05\x00";
    $bitString = "\x03" . $encodeLength(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;
    $sequence = "\x30" . $encodeLength(strlen($algo) + strlen($bitString)) . $algo . $bitString;

    return "-----BEGIN PUBLIC KEY-----\n"
        . chunk_split(base64_encode($sequence), 64, "\n")
        . "-----END PUBLIC KEY-----\n";
}

function validateAppleIdentityToken(string $identityToken): array
{
    if ($identityToken === '') {
        error('identity_token da Apple não informado', 422);
    }

    $parts = explode('.', $identityToken);
    if (count($parts) !== 3) {
        error('Token Apple inválido', 401);
    }

    $header = json_decode(base64UrlDecode($parts[0]), true);
    $payload = json_decode(base64UrlDecode($parts[1]), true);
    if (!is_array($header) || !is_array($payload)) {
        error('Token Apple inválido', 401);
    }

    $kid = $header['kid'] ?? '';
    if ($kid === '') {
        error('Token Apple inválido', 401);
    }

    $keysRaw = file_get_contents('https://appleid.apple.com/auth/keys');
    if ($keysRaw === false) {
        error('Falha ao buscar chaves da Apple', 503);
    }

    $keysData = json_decode($keysRaw, true);
    $keys = $keysData['keys'] ?? [];
    $target = null;
    foreach ($keys as $key) {
        if (($key['kid'] ?? '') === $kid) {
            $target = $key;
            break;
        }
    }

    if ($target === null) {
        error('Chave Apple não encontrada para validação', 401);
    }

    $pem = jwkToPem($target);
    $signature = base64UrlDecode($parts[2]);
    $signed = $parts[0] . '.' . $parts[1];
    $ok = openssl_verify($signed, $signature, $pem, OPENSSL_ALGO_SHA256);
    if ($ok !== 1) {
        error('Assinatura Apple inválida', 401);
    }

    if (($payload['iss'] ?? '') !== 'https://appleid.apple.com') {
        error('Emissor Apple inválido', 401);
    }

    $appleClientId = getenv('APPLE_CLIENT_ID') ?: '';
    if ($appleClientId !== '' && ($payload['aud'] ?? '') !== $appleClientId) {
        error('Token Apple com audience inválida', 401);
    }

    if (!isset($payload['exp']) || (int) $payload['exp'] < time()) {
        error('Token Apple expirado', 401);
    }

    return $payload;
}

function sanitizeUser(array $user): array
{
    unset($user['senha_hash']);
    return $user;
}

if ($method === 'POST' && $tipo === 'login') {
    $email = trim((string) ($body['email'] ?? ''));
    $senha = (string) ($body['senha'] ?? '');

    if ($email === '' || $senha === '') {
        error('Email e senha são obrigatórios', 422);
    }

    $stmt = $db->prepare('SELECT * FROM colaboradores WHERE email = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || empty($user['senha_hash']) || !password_verify($senha, (string) $user['senha_hash'])) {
        error('Credenciais inválidas', 401);
    }

    $token = issueToken($user);
    respond(['token' => $token, 'user' => sanitizeUser($user)]);
}

if ($method === 'POST' && $tipo === 'google') {
    $google = googleTokenInfo((string) ($body['id_token'] ?? ''));

    $stmt = $db->prepare('SELECT * FROM colaboradores WHERE email = ? AND ativo = 1 LIMIT 1');
    $stmt->execute([$google['email']]);
    $user = $stmt->fetch();

    if (!$user) {
        error('Usuário não cadastrado no sistema', 403);
    }

    if (empty($user['google_id'])) {
        $db->prepare('UPDATE colaboradores SET google_id = ? WHERE id = ?')->execute([
            $google['sub'] ?? null,
            $user['id'],
        ]);
        $user['google_id'] = $google['sub'] ?? null;
    }

    $token = issueToken($user);
    respond(['token' => $token, 'user' => sanitizeUser($user)]);
}

if ($method === 'POST' && $tipo === 'apple') {
    $apple = validateAppleIdentityToken((string) ($body['identity_token'] ?? ''));
    $email = (string) ($apple['email'] ?? '');
    $sub = (string) ($apple['sub'] ?? '');

    if ($sub === '') {
        error('Token Apple inválido', 401);
    }

    if ($email !== '') {
        $stmt = $db->prepare('SELECT * FROM colaboradores WHERE (email = ? OR apple_id = ?) AND ativo = 1 LIMIT 1');
        $stmt->execute([$email, $sub]);
    } else {
        $stmt = $db->prepare('SELECT * FROM colaboradores WHERE apple_id = ? AND ativo = 1 LIMIT 1');
        $stmt->execute([$sub]);
    }

    $user = $stmt->fetch();
    if (!$user) {
        error('Usuário não cadastrado no sistema', 403);
    }

    if (empty($user['apple_id'])) {
        $db->prepare('UPDATE colaboradores SET apple_id = ? WHERE id = ?')->execute([$sub, $user['id']]);
        $user['apple_id'] = $sub;
    }

    $token = issueToken($user);
    respond(['token' => $token, 'user' => sanitizeUser($user)]);
}

if ($method === 'POST' && $tipo === 'register') {
    $required = ['apelido', 'nome_completo', 'email', 'senha'];
    foreach ($required as $field) {
        if (!isset($body[$field]) || trim((string) $body[$field]) === '') {
            error("Campo obrigatório: {$field}", 422);
        }
    }

    $exists = $db->prepare('SELECT id FROM colaboradores WHERE email = ? LIMIT 1');
    $exists->execute([$body['email']]);
    if ($exists->fetch()) {
        error('E-mail já cadastrado', 409);
    }

    $stmt = $db->prepare(
        'INSERT INTO colaboradores (apelido, nome_completo, celular, email, funcao, senha_hash, acesso,
            perm_cadastros, perm_manutencoes, perm_lancamentos, perm_relatorios, ativo)
         VALUES (?,?,?,?,?,?,?,?,?,?,?,1)'
    );
    $stmt->execute([
        trim((string) $body['apelido']),
        trim((string) $body['nome_completo']),
        $body['celular'] ?? null,
        trim((string) $body['email']),
        $body['funcao'] ?? null,
        password_hash((string) $body['senha'], PASSWORD_BCRYPT),
        $body['acesso'] ?? 'ZOO_SDC',
        (int) ($body['perm_cadastros'] ?? 1),
        (int) ($body['perm_manutencoes'] ?? 1),
        (int) ($body['perm_lancamentos'] ?? 1),
        (int) ($body['perm_relatorios'] ?? 1),
    ]);

    $id = (int) $db->lastInsertId();
    $new = $db->prepare('SELECT * FROM colaboradores WHERE id = ? LIMIT 1');
    $new->execute([$id]);
    $user = $new->fetch() ?: ['id' => $id];
    $token = issueToken($user);
    respond(['token' => $token, 'user' => sanitizeUser($user)], 201);
}

if ($method === 'GET' && $tipo === 'ping') {
    respond(['status' => 'ok', 'timestamp' => date('Y-m-d H:i:s')]);
}

error('Rota de autenticação não encontrada', 404);
