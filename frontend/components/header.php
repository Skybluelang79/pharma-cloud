<?php
$config = app_config();
$user = function_exists('current_user') ? current_user() : null;
$role = function_exists('user_primary_role') ? user_primary_role() : null;
$unreadCount = 0;
if ($user && function_exists('can_access_module') && can_access_module('notifications')) {
    $unread = api_request('GET', '/notifications/unread/', null, $_SESSION['access_token'] ?? null);
    if ($unread['ok'] && is_array($unread['data'])) {
        $unreadCount = (int) ($unread['data']['count'] ?? 0);
    }
}
?>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom px-3 px-lg-4 topbar">
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Toggle menu">☰</button>
    <span class="navbar-brand mb-0 h1 fs-5"><?php echo htmlspecialchars($pageTitle ?? 'Dashboard'); ?></span>
  </div>
  <div class="ms-auto d-flex align-items-center gap-3">
    <span class="badge text-bg-light border">API: <?php echo htmlspecialchars(parse_url($config['api_base_url'], PHP_URL_HOST) ?: 'configured'); ?></span>
    <?php if ($user): ?>
      <?php if ($user && function_exists('can_access_module') && can_access_module('notifications')): ?>
        <a class="btn btn-sm btn-outline-secondary position-relative" href="/notifications/" aria-label="Notifications"><i class="bi bi-bell"></i><?php if ($unreadCount > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $unreadCount; ?></span><?php endif; ?></a>
      <?php endif; ?>
      <?php if ($role): ?><span class="badge text-bg-info"><?php echo htmlspecialchars($role); ?></span><?php endif; ?>
      <span class="text-muted small"><?php echo htmlspecialchars($user['name'] ?? $user['username'] ?? 'User'); ?></span>
      <form method="post" action="/logout.php" class="m-0"><?php echo csrf_field(); ?><button type="submit" class="btn btn-sm btn-outline-danger">Logout</button></form>
    <?php endif; ?>
  </div>
</nav>
