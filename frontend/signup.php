<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/auth_ui.php';
start_app_session();
$config = app_config();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'Your session expired. Please try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $firstName = trim((string)($_POST['first_name'] ?? ''));
        $lastName = trim((string)($_POST['last_name'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        if ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($username === '' || $email === '' || $firstName === '' || $lastName === '') {
            $error = 'Please complete all required fields.';
        } else {
            $resp = api_request('POST', '/accounts/register/', [
                'username' => $username,
                'email' => $email,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'password' => $password,
            ], null, true, true);
            if ($resp['ok']) {
                $tokenResp = api_request('POST', '/accounts/token/', ['username' => $username, 'password' => $password]);
                $access = $tokenResp['ok'] ? api_clean_token($tokenResp['data']['access'] ?? null) : null;
                if ($access !== null) {
                    $refresh = api_clean_token($tokenResp['data']['refresh'] ?? null);
                    $me = api_request('GET', '/accounts/me/', null, $access);
                    $user = ($me['ok'] && is_array($me['data'])) ? $me['data'] : ['username' => $username, 'name' => trim($firstName . ' ' . $lastName)];
                    login_user($user, $access, $refresh);
                    header('Location: /dashboard.php');
                    exit;
                }
                $error = 'Account created, but automatic sign-in failed. Please sign in.';
            } else {
                $detail = $resp['error_data'] ?? $resp['error'] ?? 'Could not create your account.';
                if (is_array($detail)) {
                    $parts = [];
                    foreach ($detail as $key => $value) {
                        $parts[] = $key . ': ' . (is_array($value) ? implode(' ', array_map('strval', $value)) : (is_scalar($value) ? (string)$value : 'invalid'));
                    }
                    $error = $parts ? implode(' ', $parts) : 'Could not create your account.';
                } else {
                    $error = (string)$detail;
                }
            }
        }
    }
}

auth_page_start('Create account', 'Start with read-only Viewer access to your workspace.', $config);
if ($error): ?>
  <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
<?php endif; ?>
<form method="post" action="/signup.php" novalidate>
  <?php echo csrf_field(); ?>
  <div class="row g-2">
    <div class="col-md-6 mb-3">
      <label for="first_name" class="form-label">First name</label>
      <input id="first_name" name="first_name" type="text" class="form-control" autocomplete="given-name" placeholder="First name" value="<?php echo htmlspecialchars($_POST['first_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
    </div>
    <div class="col-md-6 mb-3">
      <label for="last_name" class="form-label">Last name</label>
      <input id="last_name" name="last_name" type="text" class="form-control" autocomplete="family-name" placeholder="Last name" value="<?php echo htmlspecialchars($_POST['last_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
    </div>
  </div>
  <div class="mb-3">
    <label for="username" class="form-label">Username</label>
    <input id="username" name="username" type="text" class="form-control" autocomplete="username" placeholder="Choose a username" value="<?php echo htmlspecialchars($_POST['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
  </div>
  <div class="mb-3">
    <label for="email" class="form-label">Work email</label>
    <input id="email" name="email" type="email" class="form-control" autocomplete="email" placeholder="name@company.com" value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
  </div>
  <div class="row g-2">
    <div class="col-md-6 mb-3">
      <label for="password" class="form-label">Password</label>
      <input id="password" name="password" type="password" class="form-control" autocomplete="new-password" minlength="8" placeholder="At least 8 characters" required>
    </div>
    <div class="col-md-6 mb-3">
      <label for="confirm_password" class="form-label">Confirm password</label>
      <input id="confirm_password" name="confirm_password" type="password" class="form-control" autocomplete="new-password" minlength="8" placeholder="Repeat password" required>
    </div>
  </div>
  <button class="btn btn-teal w-100 py-2 mt-2" type="submit"><i class="bi bi-person-plus me-2"></i> Create account</button>
</form>
<div class="auth-divider">Already registered?</div>
<div class="auth-note">
  <i class="bi bi-person-check"></i>
  <span>Have an account? <a href="/login.php" class="fw-semibold">Sign in</a> to continue.</span>
</div>
<?php auth_page_end(); ?>
