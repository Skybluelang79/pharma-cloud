<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('documents');

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    echo 'Invalid document version.';
    exit;
}

$resp = api_download('/documents/versions/' . $id . '/download/');
if (!$resp['ok']) {
    http_response_code($resp['status'] >= 400 && $resp['status'] < 600 ? $resp['status'] : 502);
    header('Content-Type: text/plain; charset=UTF-8');
    echo htmlspecialchars(is_string($resp['error']) ? $resp['error'] : 'Download failed.', ENT_QUOTES, 'UTF-8');
    exit;
}

$contentType = str_replace(["\r", "\n"], '', (string) ($resp['content_type'] ?? 'application/octet-stream'));
$disposition = str_replace(["\r", "\n"], '', (string) ($resp['content_disposition'] ?? 'attachment'));
$body = (string) ($resp['data'] ?? '');

header('Content-Type: ' . $contentType);
header('Content-Disposition: ' . $disposition);
header('Content-Length: ' . strlen($body));
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
echo $body;
