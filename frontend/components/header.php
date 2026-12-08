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
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$current = $current ?? $currentPath;
$parts = array_values(array_filter(explode('/', $currentPath), static fn($p) => $p !== ''));
$segment = $parts[0] ?? '';
$moduleLabels = [
    'dashboard.php' => 'Dashboard',
    'inventory' => 'Inventory',
    'quality' => 'Quality',
    'regulatory' => 'Regulatory',
    'manufacturing' => 'Manufacturing',
    'clinical' => 'Clinical',
    'distribution' => 'Distribution',
    'documents' => 'Documents',
    'crm' => 'CRM',
    'audit' => 'Audit',
    'notifications' => 'Notifications',
    'support' => 'Support Chat',
    'ai' => 'AI Assistant',
    'search.php' => 'Search',
    'profile.php' => 'Profile',
];
$moduleLabel = $moduleLabels[$segment] ?? 'Workspace';
$pageTitle = $pageTitle ?? 'Dashboard';
$displayName = (string) ($user['name'] ?? $user['username'] ?? 'User');
$initials = strtoupper(substr(preg_replace('/\s+/', '', $displayName) ?: 'U', 0, 2));
?>
<div class="sidebar-backdrop" onclick="document.body.classList.remove('sidebar-open')"></div>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom px-3 px-lg-4 topbar">
  <div class="d-flex align-items-center gap-2">
    <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="document.body.classList.toggle('sidebar-open')" aria-label="Toggle navigation" aria-controls="appSidebar"><i class="bi bi-list" aria-hidden="true"></i></button>
    <div>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb">
          <li class="breadcrumb-item"><a href="/dashboard.php">Home</a></li>
          <li class="breadcrumb-item <?php echo ($current === '/dashboard.php' || count($parts) < 2) ? 'active' : ''; ?>"><?php echo htmlspecialchars($moduleLabel); ?></li>
          <?php if (count($parts) >= 2 && $pageTitle !== $moduleLabel): ?>
            <li class="breadcrumb-item active" aria-current="page"><?php echo htmlspecialchars($pageTitle); ?></li>
          <?php endif; ?>
        </ol>
      </nav>
      <span class="navbar-brand mb-0 h6 fs-6"><?php echo htmlspecialchars($pageTitle); ?></span>
    </div>
  </div>
  <div class="ms-auto d-flex align-items-center gap-2 gap-lg-3">
    <form class="d-none d-lg-flex topbar-search" method="get" action="/search.php" role="search">
      <div class="input-group input-group-sm">
        <input class="form-control" type="search" name="q" placeholder="Search products, accounts, documents..." aria-label="Global search">
        <button class="btn btn-soft" type="submit" aria-label="Search"><i class="bi bi-search" aria-hidden="true"></i></button>
      </div>
    </form>
    <?php if ($user): ?>
      <?php if (function_exists('can_access_module') && can_access_module('notifications')): ?>
        <a class="btn btn-sm btn-outline-secondary position-relative" href="/notifications/" aria-label="Notifications, <?php echo $unreadCount; ?> unread"><i class="bi bi-bell" aria-hidden="true"></i><?php if ($unreadCount > 0): ?><span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $unreadCount; ?></span><?php endif; ?></a>
      <?php endif; ?>
      <div class="dropdown">
        <button class="btn p-0 border-0 bg-transparent" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">
          <span class="avatar" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
          <li class="dropdown-header">
            <div class="fw-semibold text-dark small"><?php echo htmlspecialchars($displayName); ?></div>
            <?php if ($role): ?><div><?php echo htmlspecialchars($role); ?></div><?php endif; ?>
          </li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item" href="/profile.php"><i class="bi bi-person me-2" aria-hidden="true"></i>My profile</a></li>
          <li><a class="dropdown-item" href="/notifications/"><i class="bi bi-bell me-2" aria-hidden="true"></i>Notifications</a></li>
          <?php if (function_exists('can_access_module') && can_access_module('audit')): ?>
            <li><a class="dropdown-item" href="/audit/"><i class="bi bi-journal-check me-2" aria-hidden="true"></i>Audit trail</a></li>
          <?php endif; ?>
          <li><hr class="dropdown-divider"></li>
          <li>
            <form method="post" action="/logout.php" class="m-0"><?php echo csrf_field(); ?><button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Logout</button></form>
          </li>
        </ul>
      </div>
    <?php endif; ?>
  </div>
</nav>
