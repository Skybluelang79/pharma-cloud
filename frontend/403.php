<?php
declare(strict_types=1);
if (!isset($config)) { require_once __DIR__ . '/includes/auth.php'; $config = app_config(); start_app_session(); }
$role = function_exists('user_primary_role') ? (user_primary_role() ?? 'Unknown') : 'Unknown';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Access denied in Pharma Cloud.">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title>Access Denied - <?php echo htmlspecialchars($config['app_name'] ?? 'Pharma Cloud'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
  <div class="auth-wrap">
    <div class="card auth-card">
      <div class="card-body p-4 p-md-5 text-center">
        <div class="display-6 text-danger mb-2"><i class="bi bi-shield-lock"></i></div>
        <h1 class="h4">Access denied</h1>
        <p class="text-muted mb-3">Your role (<strong><?php echo htmlspecialchars($role); ?></strong>) does not have permission to access this module.</p>
        <div class="d-flex gap-2 justify-content-center">
          <a class="btn btn-teal" href="/dashboard.php">Go to dashboard</a>
          <form method="post" action="/logout.php" class="m-0"><?php echo csrf_field(); ?><button class="btn btn-outline-secondary" type="submit">Logout</button></form>
        </div>
      </div>
    </div>
  </div>
  <script src="/assets/js/app.js"></script>
</body>
</html>
