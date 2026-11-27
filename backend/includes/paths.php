<?php

function app_web_base(): string
{
    $script = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    foreach (['/backend/', '/frontend/'] as $marker) {
        $pos = strpos($script, $marker);
        if ($pos !== false) {
            return rtrim(substr($script, 0, $pos), '/');
        }
    }
    return '';
}

function app_upload_web_path(string $subdir, string $filename): string
{
    return app_web_base() . '/uploads/' . trim($subdir, '/') . '/' . $filename;
}

function app_normalize_web_path(?string $path): string
{
    $path = trim((string) $path);
    if ($path === '' || preg_match('/^(https?:)?\/\//i', $path) || str_starts_with($path, 'data:')) {
        return $path;
    }

    $path = str_replace('\\', '/', $path);
    $base = app_web_base();
    if ($base !== '' && str_starts_with($path, $base . '/uploads/')) {
        return $path;
    }
    if (str_starts_with($path, '/uploads/')) {
        return $base . $path;
    }

    $path = preg_replace('#^(\.\./)+#', '', $path);
    $path = ltrim($path, '/');

    if (str_starts_with($path, 'uploads/')) {
        return app_web_base() . '/' . $path;
    }

    return $path;
}

function app_project_root(): string
{
    return dirname(__DIR__, 2);
}
