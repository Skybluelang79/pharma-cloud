<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth_ui.php';
start_app_session();
$config = app_config();

$error = null;
$message = null;
$resetPath = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $email = trim((string)($_POST['email'] ?? ''));
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Enter a valid work email address.';
        } else {
            $resp = api_request('POST', '/accounts/password-reset/', ['email' => $email], null, false, true);
            if ($resp['ok']) {
                $message = $resp['data']['detail'] ?? 'If the account exists, a reset link has been sent.';
                $candidate = $resp['data']['reset_url'] ?? null;
                if (is_string($candidate) && preg_match('#^/reset_password\.php\?uid=[^&\s]+&token=[^&\s]+$#', $candidate) === 1) {
                    $resetPath = $candidate;
                }
            } else {
                $error = $resp['error'] ?: 'Could not start a password reset. Please try again.';
            }
        }
    }
}

auth_page_start('Reset password', 'We will send a secure link to your work email.', $config);
if ($error): ?>
  <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif;
if ($message): ?>
  <div class="alert alert-success py-2"><i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<?php if ($resetPath !== null): ?>
  <div class="alert alert-info py-2">
    <i class="bi bi-info-circle me-2"></i>
    Development mode: <a href="<?php echo htmlspecialchars($resetPath, ENT_QUOTES, 'UTF-8'); ?>">open your reset link</a>.
  </div>
<?php endif; ?>
<form method="post" action="/forgot_password.php" novalidate>
  <?php echo csrf_field(); ?>
  <div class="mb-3">
    <label for="email" class="form-label">Work email</label>
    <div class="input-group">
      <span class="input-group-text bg-white border-end-0"><i class="bi bi-envelope text-muted"></i></span>
      <input id="email" name="email" type="email" class="form-control border-start-0 ps-0" autocomplete="email" placeholder="name@company.com" value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
    </div>
  </div>
  <button class="btn btn-teal w-100 py-2 mt-3" type="submit"><i class="bi bi-send me-2"></i> Send reset link</button>
</form>
<div class="auth-divider">Remembered it?</div>
<div class="auth-note">
  <i class="bi bi-arrow-left-circle"></i>
  <span>Return to <a href="/login.php" class="fw-semibold">sign in</a>.</span>
</div>
<?php auth_page_end(); ?>
