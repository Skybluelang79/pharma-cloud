<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth_ui.php';
start_app_session();
$config = app_config();

$uidPattern = '#^[A-Za-z0-9_-]{1,255}$#';
$tokenPattern = '#^[A-Za-z0-9_:-]{1,255}$#';
$uid = (string)($_GET['uid'] ?? $_POST['uid'] ?? '');
$token = (string)($_GET['token'] ?? $_POST['token'] ?? '');
$validLink = preg_match($uidPattern, $uid) === 1 && preg_match($tokenPattern, $token) === 1;

$error = null;
if (!$validLink) {
    $error = 'This password reset link is invalid or incomplete.';
}

if ($validLink && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');
        if ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            $resp = api_request('POST', '/accounts/password-reset/confirm/', ['uid' => $uid, 'token' => $token, 'password' => $password], null, false, true);
            if ($resp['ok']) {
                logout_user();
                header('Location: /login.php?reset=1');
                exit;
            }
            $detail = $resp['error_data'] ?? $resp['error'] ?? 'Could not reset your password.';
            if (is_array($detail)) {
                $parts = [];
                foreach ($detail as $key => $value) {
                    $parts[] = $key . ': ' . (is_array($value) ? implode(' ', array_map('strval', $value)) : (is_scalar($value) ? (string)$value : 'invalid'));
                }
                $error = $parts ? implode(' ', $parts) : 'Could not reset your password.';
            } else {
                $error = (string)$detail;
            }
        }
    }
}

auth_page_start('Choose a new password', 'Create a strong password for your account.', $config);
if ($error): ?>
  <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($validLink): ?>
<form method="post" action="/reset_password.php" novalidate>
  <?php echo csrf_field(); ?>
  <input type="hidden" name="uid" value="<?php echo htmlspecialchars($uid, ENT_QUOTES, 'UTF-8'); ?>">
  <input type="hidden" name="token" value="<?php echo htmlspecialchars($token, ENT_QUOTES, 'UTF-8'); ?>">
  <div class="mb-3">
    <label for="password" class="form-label">New password</label>
    <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" required>
  </div>
  <div class="mb-3">
    <label for="confirm_password" class="form-label">Confirm new password</label>
    <input id="confirm_password" name="confirm_password" type="password" class="form-control" autocomplete="new-password" minlength="8" placeholder="Repeat new password" required>
  </div>
  <button class="btn btn-teal w-100 py-2 mt-3" type="submit"><i class="bi bi-check2-circle me-2"></i> Update password</button>
</form>
<?php else: ?>
<div class="auth-note">
  <i class="bi bi-arrow-left-circle"></i>
  <span>Request a fresh link from <a href="/forgot_password.php" class="fw-semibold">forgot password</a>.</span>
</div>
<?php endif; ?>
<div class="auth-divider">Need help?</div>
<div class="auth-note">
  <i class="bi bi-envelope"></i>
  <span>Reset links expire and can be used only once.</span>
</div>
<?php auth_page_end(); ?>
