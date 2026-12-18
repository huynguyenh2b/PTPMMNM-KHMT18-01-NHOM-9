<?php
declare(strict_types=1);

$file = basename((string)($_GET['file'] ?? ''));
if ($file === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $file)) {
    http_response_code(400);
    exit('Invalid file');
}

$path = dirname(__DIR__) . '/storage/uploads/' . $file;
if (!is_file($path)) {
    http_response_code(404);
    exit('Not found');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($path) ?: 'application/octet-stream';
header('Content-Type: ' . $mime);
header('Content-Length: ' . (string)filesize($path));
readfile($path);
