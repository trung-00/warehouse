<?php
require_once __DIR__ . '/../config/app.php';

function redirectLegacyUrl(string $path): void
{
    $query = $_SERVER['QUERY_STRING'] ?? '';
    header('Location: ' . appUrl($path) . ($query === '' ? '' : '?' . $query), true, 301);
    exit;
}
