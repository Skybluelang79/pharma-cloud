<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
start_app_session();
$config = app_config();

$error = null;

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
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Sign in to your Pharma Cloud enterprise workspace.">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title>Login - <?php echo htmlspecialchars($config['app_name']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
  <div class="auth-wrap">
    <div class="card auth-card">
      <div class="card-body p-4 p-md-5">
        <div class="mb-4 text-center">
          <img class="auth-logo" src="/assets/img/logo.svg" alt="Pharma Cloud">
          <div class="text-muted">Enterprise management · Compliance · Operations</div>
        </div>
        <h1 class="h4 mb-1">Sign in</h1>
        <p class="text-muted mb-4">Access your pharmaceutical workspace</p>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <form method="post" action="/login.php" novalidate>
          <?php echo csrf_field(); ?>
          <div class="mb-3">
            <label for="username" class="form-label">Username</label>
            <input id="username" name="username" type="text" class="form-control" autocomplete="username" required>
          </div>
          <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" name="password" type="password" class="form-control" autocomplete="current-password" required>
          </div>
          <button class="btn btn-teal w-100 py-2" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i> Sign in</button>
        </form>
        <hr class="my-4">
        <div class="small text-muted">
          <i class="bi bi-shield-lock me-1"></i> Authentication via Django REST API (JWT/OAuth2-ready). MFA and RBAC enforced by backend policies.
        </div>
        <div class="small text-muted text-center mt-3">
          Need an account? <a href="/signup.php">Create one</a>
        </div>
      </div>
    </div>
  </div>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="/assets/js/app.js"></script>
</body>
</html>
