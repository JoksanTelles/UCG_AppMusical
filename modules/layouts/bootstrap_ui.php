<?php
declare(strict_types=1);

/**
 * Calcula dinámicamente el prefijo base de la aplicación ("" en php -S raíz,
 * o "/UCG_AppMusical" si corre dentro de htdocs/UCG_AppMusical en XAMPP/MAMP).
 */
function getAppBasePath(): string
{
    $docRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = realpath(dirname(__DIR__, 2));

    if ($docRoot && $appRoot && str_starts_with($appRoot, $docRoot)) {
        $rel = str_replace('\\', '/', substr($appRoot, strlen($docRoot)));
        return rtrim($rel, '/');
    }
    return '';
}

$APP_BASE = getAppBasePath();
