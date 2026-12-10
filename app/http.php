<?php

function postText(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function queryText(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? null;
    return is_string($value) ? $value : $default;
}

function lengthAtMost(string $value, int $limit): bool
{
    return mb_strlen($value, 'UTF-8') <= $limit;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function abortRequest(int $status, string $message): void
{
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    echo $message;
    exit;
}

function redirectTo(string $view = '', int $status = 303): void
{
    $location = $view === '' ? 'index.php' : 'index.php?view=' . rawurlencode($view);
    header('Location: ' . $location, true, $status);
    exit;
}
