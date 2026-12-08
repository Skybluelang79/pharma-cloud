<?php
$modules = [
  ['section' => 'Overview', 'href' => '/dashboard.php', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard'],
  ['section' => 'Operations', 'href' => '/inventory/', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'module' => 'inventory'],
  ['section' => 'Operations', 'href' => '/quality/', 'label' => 'Quality (QMS)', 'icon' => 'bi-shield-check', 'module' => 'quality'],
  ['section' => 'Operations', 'href' => '/regulatory/', 'label' => 'Regulatory', 'icon' => 'bi-file-earmark-text', 'module' => 'regulatory'],
  ['section' => 'Operations', 'href' => '/manufacturing/', 'label' => 'Manufacturing', 'icon' => 'bi-gear-wide-connected', 'module' => 'manufacturing'],
  ['section' => 'Operations', 'href' => '/clinical/', 'label' => 'Clinical', 'icon' => 'bi-clipboard2-pulse', 'module' => 'clinical'],
  ['section' => 'Operations', 'href' => '/distribution/', 'label' => 'Distribution', 'icon' => 'bi-truck', 'module' => 'distribution'],
  ['section' => 'Intelligence', 'href' => '/documents/', 'label' => 'Documents', 'icon' => 'bi-folder2-open', 'module' => 'documents'],
  ['section' => 'Intelligence', 'href' => '/crm/', 'label' => 'CRM & Sales', 'icon' => 'bi-people', 'module' => 'crm'],
  ['section' => 'Intelligence', 'href' => '/audit/', 'label' => 'Audit', 'icon' => 'bi-journal-check', 'module' => 'audit'],
  ['section' => 'Intelligence', 'href' => '/notifications/', 'label' => 'Notifications', 'icon' => 'bi-bell', 'module' => 'notifications'],
  ['section' => 'Assist', 'href' => '/support/', 'label' => 'Support Chat', 'icon' => 'bi-chat-dots', 'module' => 'support'],
  ['section' => 'Assist', 'href' => '/ai/', 'label' => 'AI Assistant', 'icon' => 'bi-robot', 'module' => 'ai'],
];
$current = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
$currentSection = null;
$readOnlyUser = function_exists('is_read_only_user') && is_read_only_user();
?>
<?php if ($readOnlyUser): ?>
  <style>
    form[method="post"]:not([action="/logout.php"]), .edit-row, .reset-create { display: none !important; }
  </style>
<?php endif; ?>
<aside id="appSidebar" class="sidebar d-flex flex-column p-3">
  <a href="/dashboard.php" class="sidebar-brand mb-3">
    <img src="/assets/img/logo.svg" alt="Pharma Cloud">
  </a>
  <hr class="border-secondary opacity-25">
  <ul class="nav nav-pills flex-column mb-auto gap-1">
    <?php foreach ($modules as $m): ?>
      <?php if (function_exists('can_access_module') && !can_access_module($m['module'])) continue; ?>
      <?php if ($currentSection !== $m['section']): $currentSection = $m['section']; ?>
        <li class="sidebar-section" role="presentation"><?php echo htmlspecialchars($currentSection); ?></li>
      <?php endif; ?>
      <?php $active = ($current === $m['href'] || ($m['href'] !== '/dashboard.php' && str_starts_with($current, rtrim($m['href'], '/')))); ?>
      <li class="nav-item">
        <a href="<?php echo htmlspecialchars($m['href']); ?>" class="nav-link <?php echo $active ? 'active' : 'text-white'; ?>" <?php echo $active ? 'aria-current="page"' : ''; ?>>
          <i class="bi <?php echo htmlspecialchars($m['icon']); ?>" aria-hidden="true"></i><?php echo htmlspecialchars($m['label']); ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <div class="sidebar-footer">
    <div class="d-flex align-items-center gap-2 mb-1">
      <span class="badge text-bg-success rounded-circle p-1" aria-hidden="true"></span>
      <span class="small fw-semibold text-white">Secure workspace</span>
    </div>
    <div class="small">Enterprise · Compliance · Operations</div>
    <?php if (function_exists('user_primary_role') && user_primary_role()): ?>
      <div class="small text-info mt-1">Role: <?php echo htmlspecialchars(user_primary_role()); ?></div>
    <?php endif; ?>
    <?php if ($readOnlyUser): ?><div class="small text-warning mt-1">Read-only access</div><?php endif; ?>
  </div>
</aside>
