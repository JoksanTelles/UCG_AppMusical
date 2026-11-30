<?php
declare(strict_types=1);

require_once __DIR__ . '/_helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendError('Método no permitido. Usa POST multipart/form-data.', 405);
}

$type = trim((string) ($_POST['type'] ?? $_GET['type'] ?? ''));
if (!in_array($type, ['cover', 'audio'], true)) {
    sendError('Tipo de archivo no válido. Usa type="cover" o type="audio".', 400);
}

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
    sendError('No se recibió ningún archivo en el campo "file".', 400);
}

$file = $_FILES['file'];
$errCode = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

if ($errCode !== UPLOAD_ERR_OK) {
    $maxUpload = ini_get('upload_max_filesize') ?: '2M';
    $msg = match ($errCode) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => "El archivo excede el límite configurado en PHP ({$maxUpload}). Inicia PHP con -d upload_max_filesize=32M -d post_max_size=36M o pega una URL externa.",
        UPLOAD_ERR_PARTIAL => 'La subida del archivo se interrumpió.',
        UPLOAD_ERR_NO_FILE => 'No seleccionaste ningún archivo.',
        default => "Error al subir el archivo (código {$errCode}).",
    };
    sendError($msg, 400);
}

$tmpPath = (string) ($file['tmp_name'] ?? '');
$origName = (string) ($file['name'] ?? '');
$size = (int) ($file['size'] ?? 0);
$ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    sendError('Archivo subido no válido.', 400);
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = (string) ($finfo->file($tmpPath) ?: '');

$rootDir = dirname(__DIR__);

if ($type === 'cover') {
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
    $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
        sendError('Formato de portada no soportado. Usa JPG, PNG, WEBP o GIF.', 400);
    }
    if ($size > 8 * 1024 * 1024) {
        sendError('La imagen de portada no debe superar 8 MB.', 400);
    }

    $targetDir = $rootDir . '/uploads/covers';
    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0775, true);
    }
    $filename = sprintf('cover_%s_%s.%s', date('Ymd_His'), bin2hex(random_bytes(4)), $ext === 'jpeg' ? 'jpg' : $ext);
    $destPath = $targetDir . '/' . $filename;
    $relPath = 'uploads/covers/' . $filename;

    if (!move_uploaded_file($tmpPath, $destPath)) {
        sendError('No se pudo guardar la imagen de portada en el servidor.', 500);
    }

    sendJson([
        'ok'      => true,
        'type'    => 'cover',
        'path'    => $relPath,
        'mime'    => $mime,
        'size'    => $size,
        'mensaje' => 'Portada subida y almacenada correctamente.',
    ], 201);
}

// type === 'audio' (MP3)
$allowedAudioExt = ['mp3'];
$allowedAudioMime = ['audio/mpeg', 'audio/mp3', 'audio/x-mpeg', 'application/octet-stream'];
if (!in_array($ext, $allowedAudioExt, true) || !in_array($mime, $allowedAudioMime, true)) {
    sendError('Solo se permiten archivos de audio en formato MP3 (.mp3).', 400);
}
if ($size > 30 * 1024 * 1024) {
    sendError('El archivo MP3 no debe superar 30 MB.', 400);
}

$targetDir = $rootDir . '/uploads/audio';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0775, true);
}
$filename = sprintf('audio_%s_%s.mp3', date('Ymd_His'), bin2hex(random_bytes(4)));
$destPath = $targetDir . '/' . $filename;
$relPath = 'uploads/audio/' . $filename;

if (!move_uploaded_file($tmpPath, $destPath)) {
    sendError('No se pudo guardar el archivo MP3 en el servidor.', 500);
}

sendJson([
    'ok'      => true,
    'type'    => 'audio',
    'path'    => $relPath,
    'mime'    => $mime,
    'size'    => $size,
    'mensaje' => 'Archivo MP3 subido y almacenado correctamente.',
], 201);
