<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
start_app_session();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Sign out - Pharma Cloud</title></head><body>';
    echo '<h1>Sign out</h1><form method="post" action="/logout.php">' . csrf_field() . '<button type="submit">Sign out</button></form>';
    echo '<a href="/dashboard.php">Cancel</a></body></html>';
    exit;
}

if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>Sign out - Pharma Cloud</title></head><body>';
    echo '<h1>Session expired</h1><form method="post" action="/logout.php">' . csrf_field() . '<button type="submit">Sign out</button></form>';
    echo '<a href="/dashboard.php">Cancel</a></body></html>';
    exit;
}

$refresh = api_clean_token($_SESSION['refresh_token'] ?? null);
if ($refresh !== null) {
    api_request('POST', '/accounts/logout/', ['refresh' => $refresh]);
}
logout_user();
header('Location: /login.php');
exit;
