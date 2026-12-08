<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!current_user()) {
    http_response_code(401);
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}
if (!can_access_module('support')) {
    http_response_code(403);
    echo json_encode(['error' => 'Access denied.']);
    exit;
}

$threadId = (int) ($_GET['thread'] ?? 0);
$after = (int) ($_GET['after'] ?? 0);
if ($threadId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'A valid thread id is required.']);
    exit;
}

$path = '/support/threads/' . $threadId . '/messages/';
if ($after > 0) {
    $path .= '?after=' . $after;
}

$response = api_request('GET', $path, null, $_SESSION['access_token'] ?? null);
if (!$response['ok']) {
    $status = (int) ($response['status'] ?? 502);
    if (!in_array($status, [400, 401, 403, 404, 429], true)) {
        $status = 502;
    }
    http_response_code($status);
    echo json_encode(['error' => (string) ($response['error'] ?? 'Unable to load messages.')]);
    exit;
}

$messages = is_array($response['data']) ? $response['data'] : [];
echo json_encode(['messages' => $messages]);
