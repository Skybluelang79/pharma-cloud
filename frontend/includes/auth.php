<?php
declare(strict_types=1);

require_once __DIR__ . '/api.php';

function start_app_session(): void
{
    $config = app_config();
    if (session_status() === PHP_SESSION_NONE) {
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_name($config['session_name']);
        session_start();
    }
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }
}

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return (string) $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function verify_csrf_token(?string $token): bool
{
    start_app_session();
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($expected) && $expected !== '' && is_string($token) && hash_equals($expected, $token);
}

function current_user(): ?array
{
    start_app_session();
    return $_SESSION['user'] ?? null;
}

function require_auth(): void
{
    if (!current_user()) {
        header('Location: /login.php');
        exit;
    }
}

function login_user(array $user, ?string $accessToken = null, ?string $refreshToken = null): void
{
    start_app_session();
    session_regenerate_id(true);
    $_SESSION['user'] = $user;
    unset($_SESSION['access_token'], $_SESSION['refresh_token'], $_SESSION['csrf_token']);
    if ($accessToken) $_SESSION['access_token'] = $accessToken;
    if ($refreshToken) $_SESSION['refresh_token'] = $refreshToken;
    csrf_token();
}

function logout_user(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function user_roles(): array
{
    $user = current_user();
    if (!$user) return [];
    $roles = $user['roles'] ?? [];
    if (is_array($roles) && $roles) return array_values($roles);
    if (!empty($user['is_superuser']) || !empty($user['is_staff'])) return ['Super Admin'];
    return [];
}

function user_primary_role(): ?string
{
    $user = current_user();
    if (!$user) return null;
    if (!empty($user['primary_role'])) return (string)$user['primary_role'];
    $roles = user_roles();
    return $roles[0] ?? null;
}

function is_read_only_user(): bool
{
    $roles = user_roles();
    return $roles && count(array_diff($roles, ['Auditor', 'Viewer'])) === 0;
}

function can_access_module(string $module): bool
{
    $roles = user_roles();
    if (!$roles) return false;
    if (in_array('Super Admin', $roles, true)) return true;
    $access = [
        'accounts' => ['Super Admin', 'Company Admin'],
        'organizations' => ['Super Admin', 'Company Admin'],
        'inventory' => ['Super Admin', 'Company Admin', 'Pharmacist', 'Warehouse Manager', 'Viewer'],
        'quality' => ['Super Admin', 'Company Admin', 'Quality Manager', 'Viewer'],
        'regulatory' => ['Super Admin', 'Company Admin', 'Regulatory Officer', 'Viewer'],
        'manufacturing' => ['Super Admin', 'Company Admin', 'Production Manager', 'Viewer'],
        'clinical' => ['Super Admin', 'Company Admin', 'Clinical Researcher', 'Viewer'],
        'distribution' => ['Super Admin', 'Company Admin', 'Warehouse Manager', 'Viewer'],
        'documents' => ['Super Admin', 'Company Admin', 'Quality Manager', 'Regulatory Officer', 'Production Manager', 'Viewer'],
        'crm' => ['Super Admin', 'Company Admin', 'Sales Representative', 'Viewer'],
        'audit' => ['Super Admin', 'Company Admin', 'Auditor', 'Viewer'],
        'notifications' => ['Super Admin','Company Admin','Pharmacist','Quality Manager','Regulatory Officer','Production Manager','Warehouse Manager','Clinical Researcher','Sales Representative','Auditor','Viewer'],
        'dashboard' => ['Super Admin','Company Admin','Pharmacist','Quality Manager','Regulatory Officer','Production Manager','Warehouse Manager','Clinical Researcher','Sales Representative','Auditor','Viewer'],
    ];
    $allowed = $access[$module] ?? [];
    foreach ($roles as $r) {
        if (in_array($r, $allowed, true)) return true;
    }
    return false;
}

function require_module_access(string $module): void
{
    require_auth();
    if (!can_access_module($module)) {
        http_response_code(403);
        $pageTitle = 'Access Denied';
        $config = app_config();
        $role = user_primary_role() ?? 'Unknown';
        include __DIR__ . '/../403.php';
        exit;
    }
}
