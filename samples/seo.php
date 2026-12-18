<?php
declare(strict_types=1);

function qqSeoBaseUrl(): string
{
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    if ($host === '' || !preg_match('/^[a-z0-9.-]+(?::[0-9]{1,5})?$/', $host)) {
        return '';
    }
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/'));
    $directory = rtrim(dirname($scriptName), '/.');
    $basePath = $directory === '' ? '' : $directory;
    return $scheme . '://' . $host . $basePath;
}

function qqSeoCanonical(string $path): string
{
    $base = qqSeoBaseUrl();
    return $base === '' ? '' : $base . '/' . ltrim($path, '/');
}

function qqSeoEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
