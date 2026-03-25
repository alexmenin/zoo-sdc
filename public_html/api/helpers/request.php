<?php
declare(strict_types=1);

function requestBody(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }

    $json = json_decode($raw, true);
    if (!is_array($json)) {
        return [];
    }

    return $json;
}

function queryString(string $key, ?string $default = null): ?string
{
    if (!isset($_GET[$key])) {
        return $default;
    }
    $value = trim((string) $_GET[$key]);
    return $value === '' ? $default : $value;
}

function queryInt(string $key): ?int
{
    if (!isset($_GET[$key])) {
        return null;
    }
    $value = filter_var($_GET[$key], FILTER_VALIDATE_INT);
    return $value === false ? null : (int) $value;
}

