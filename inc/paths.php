<?php

function app_config(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require __DIR__ . '/../config/config.php';
    }
    return $cfg;
}

/**
 * Префикс URL при размещении в подпапке (например /org на Beget).
 * Пустая строка в config['base_path'] — авто по DOCUMENT_ROOT.
 */
function base_path(): string
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $cfg = app_config();
    if (array_key_exists('base_path', $cfg) && $cfg['base_path'] !== '') {
        $cached = rtrim((string) $cfg['base_path'], '/');
        return $cached;
    }

    $docRoot = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $projectRoot = realpath(__DIR__ . '/..');
    if ($docRoot !== '' && $projectRoot !== false) {
        $docNorm = str_replace('\\', '/', realpath($docRoot) ?: $docRoot);
        $projNorm = str_replace('\\', '/', $projectRoot);
        if (strpos($projNorm, $docNorm) === 0) {
            $cached = rtrim(substr($projNorm, strlen($docNorm)), '/');
            return $cached;
        }
    }

    $cached = '';
    return $cached;
}

/** Путь от корня сайта: url('helpdesk/login.php') → /org/helpdesk/login.php */
function url(string $path = ''): string
{
    $base = base_path();
    $path = ltrim($path, '/');
    if ($path === '') {
        return ($base === '' ? '' : $base) . '/';
    }
    return ($base === '' ? '' : $base) . '/' . $path;
}
