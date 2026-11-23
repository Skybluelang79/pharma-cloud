<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_auth();
$config = app_config();
$pageTitle = 'Profile';
$user = current_user() ?? [];
$roles = user_roles();
$modules = [
    'dashboard' => 'Dashboard',
    'inventory' => 'Inventory',
    'quality' => 'Quality',
    'regulatory' => 'Regulatory',
    'manufacturing' => 'Manufacturing',
    'clinical' => 'Clinical',
    'distribution' => 'Distribution',
    'documents' => 'Documents',
    'crm' => 'CRM & Sales',
    'audit' => 'Audit',
    'notifications' => 'Notifications',
];
$name = (string) ($user['name'] ?? $user['username'] ?? 'User');
$initials = strtoupper(substr(preg_replace('/\s+/', '', $name) ?: 'U', 0, 2));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Your Pharma Cloud account, roles, and module access.">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo htmlspecialchars($config['app_name']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell d-flex">
  <?php include __DIR__ . '/components/sidebar.php'; ?>
  <div class="main flex-grow-1">
    <?php include __DIR__ . '/components/header.php'; ?>
    <main class="content container-fluid">
      <div class="page-header d-flex justify-content-between align-items-center mb-4">
        <div><h2 class="h4 mb-1">My profile</h2><p class="page-subtitle mb-0">Account identity, assigned roles, and module permissions.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/dashboard.php">Back to dashboard</a>
      </div>
      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card h-100">
            <div class="card-body text-center p-4">
              <div class="avatar mx-auto mb-3" style="width:64px;height:64px;font-size:1.25rem;"><?php echo htmlspecialchars($initials); ?></div>
              <h3 class="h5 mb-1"><?php echo htmlspecialchars($name); ?></h3>
              <div class="text-muted small">@<?php echo htmlspecialchars((string)($user['username'] ?? 'user')); ?></div>
              <div class="mt-3 d-flex flex-wrap gap-1 justify-content-center">
                <?php foreach ($roles as $role): ?><span class="badge text-bg-info"><?php echo htmlspecialchars((string)$role); ?></span><?php endforeach; ?>
                <?php if (!$roles): ?><span class="badge text-bg-secondary">No explicit role</span><?php endif; ?>
              </div>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card mb-3">
            <div class="card-header bg-white"><strong>Account details</strong></div>
            <div class="card-body">
              <dl class="row mb-0">
                <dt class="col-sm-4">User ID</dt><dd class="col-sm-8"><?php echo htmlspecialchars((string)($user['id'] ?? '-')); ?></dd>
                <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?php echo htmlspecialchars((string)($user['email'] ?? '-')); ?></dd>
                <dt class="col-sm-4">Active</dt><dd class="col-sm-8"><?php echo !empty($user['is_active']) ? 'Yes' : 'No'; ?></dd>
                <dt class="col-sm-4">Staff</dt><dd class="col-sm-8"><?php echo !empty($user['is_staff']) ? 'Yes' : 'No'; ?></dd>
              </dl>
            </div>
          </div>
          <div class="card">
            <div class="card-header bg-white"><strong>Module access</strong></div>
            <div class="card-body d-flex flex-wrap gap-2">
              <?php foreach ($modules as $module => $label): ?>
                <span class="badge <?php echo can_access_module($module) ? 'text-bg-success' : 'text-bg-light border text-muted'; ?>"><?php echo htmlspecialchars($label); ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
