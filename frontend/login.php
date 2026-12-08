<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth_ui.php';
start_app_session();
$config = app_config();

$error = null;
$notice = null;
if (isset($_GET['reset'])) {
    $notice = 'Your password has been reset. Sign in with your new password.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $resp = api_request('POST', '/accounts/token/', ['username' => $username, 'password' => $password]);
        $access = $resp['ok'] ? api_clean_token($resp['data']['access'] ?? null) : null;
        if ($access !== null) {
            $refresh = api_clean_token($resp['data']['refresh'] ?? null);
            $me = api_request('GET', '/accounts/me/', null, $access);
            $user = ($me['ok'] && is_array($me['data'])) ? $me['data'] : ['username' => $username, 'name' => $username];
            if (empty($user['name'])) {
                $user['name'] = trim((string)($user['first_name'] ?? '') . ' ' . (string)($user['last_name'] ?? '')) ?: ($user['username'] ?? $username);
            }
            login_user($user, $access, $refresh);
            header('Location: /dashboard.php');
            exit;
        }

        $error = $resp['error'] ?: 'Invalid credentials or API unavailable.';
    }
}

auth_page_start('Sign in', 'Access your pharmaceutical workspace.', $config);
if ($error): ?>
  <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif;
if ($notice): ?>
  <div class="alert alert-success py-2"><i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($notice, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<form method="post" action="/login.php" novalidate>
  <?php echo csrf_field(); ?>
  <div class="mb-3">
    <label for="username" class="form-label">Username</label>
    <div class="input-group">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-person text-muted"></i></span>
      <input id="username" name="username" type="text" class="form-control border-start-0 ps-0" autocomplete="username" placeholder="Enter your username" value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
    </div>
  </div>
  <div class="mb-2">
    <label for="password" class="form-label">Password</label>
    <div class="input-group">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-lock text-muted"></i></span>
      <input id="password" name="password" type="password" class="form-control border-start-0 ps-0" autocomplete="current-password" placeholder="Enter your password" required>
    </div>
  </div>
  <div class="auth-links">
    <a href="/forgot_password.php">Forgot password?</a>
    <a href="/signup.php">Create an account</a>
  </div>
  <button class="btn btn-teal w-100 py-2 mt-4" type="submit"><i class="bi bi-box-arrow-in-right me-2"></i> Sign in securely</button>
</form>
<div class="auth-divider">Protected workspace</div>
<div class="auth-note">
  <i class="bi bi-shield-lock"></i>
  <span>Authentication is handled by the Django REST API with JWT sessions. Access is governed by backend role policies.</span>
</div>
<?php auth_page_end(); ?>
