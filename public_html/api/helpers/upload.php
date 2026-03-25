<?php
declare(strict_types=1);

function uploadArquivo(string $field, string $modulo): string
{
    if (!isset($_FILES[$field])) {
        error("Arquivo '$field' nÃ£o enviado", 400);
    }

    $file = $_FILES[$field];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        error('Falha no upload do arquivo', 400);
    }

    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        error('Arquivo excede o limite de 5MB', 400);
    }

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) {
        error('NÃ£o foi possÃ­vel validar o tipo do arquivo', 500);
    }

    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    $allowed = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];
    if (!isset($allowed[$mime])) {
        error('Tipo de arquivo invÃ¡lido. Permitido: PDF, JPG, PNG', 400);
    }

    $relativePath = sprintf('%s/%s/%s', trim($modulo, '/'), date('Y'), date('m'));
    $fullDir = rtrim(UPLOAD_DIR, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relativePath;
    if (!is_dir($fullDir) && !mkdir($fullDir, 0775, true) && !is_dir($fullDir)) {
        error('NÃ£o foi possÃ­vel criar diretÃ³rio de upload', 500);
    }

    $name = uniqid($modulo . '_', true) . '.' . $allowed[$mime];
    $fullPath = $fullDir . DIRECTORY_SEPARATOR . $name;
    if (!move_uploaded_file($file['tmp_name'], $fullPath)) {
        error('NÃ£o foi possÃ­vel salvar o arquivo', 500);
    }

    return $relativePath . '/' . $name;
}

