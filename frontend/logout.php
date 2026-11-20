<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
start_app_session();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $refresh = $_SESSION['refresh_token'] ?? null;
    if ($refresh) {
        api_request('POST', '/accounts/logout/', ['refresh' => $refresh]);
    }
}
logout_user();
header('Location: /login.php');
exit;
