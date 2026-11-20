<?php
$modules = [
  ['href' => '/dashboard.php', 'label' => 'Dashboard', 'icon' => 'bi-speedometer2', 'module' => 'dashboard'],
  ['href' => '/inventory/', 'label' => 'Inventory', 'icon' => 'bi-box-seam', 'module' => 'inventory'],
  ['href' => '/quality/', 'label' => 'Quality (QMS)', 'icon' => 'bi-shield-check', 'module' => 'quality'],
  ['href' => '/regulatory/', 'label' => 'Regulatory', 'icon' => 'bi-file-earmark-text', 'module' => 'regulatory'],
  ['href' => '/manufacturing/', 'label' => 'Manufacturing', 'icon' => 'bi-gear-wide-connected', 'module' => 'manufacturing'],
  ['href' => '/clinical/', 'label' => 'Clinical', 'icon' => 'bi-clipboard2-pulse', 'module' => 'clinical'],
  ['href' => '/distribution/', 'label' => 'Distribution', 'icon' => 'bi-truck', 'module' => 'distribution'],
  ['href' => '/documents/', 'label' => 'Documents', 'icon' => 'bi-folder2-open', 'module' => 'documents'],
  ['href' => '/crm/', 'label' => 'CRM & Sales', 'icon' => 'bi-people', 'module' => 'crm'],
  ['href' => '/audit/', 'label' => 'Audit', 'icon' => 'bi-journal-check', 'module' => 'audit'],
  ['href' => '/notifications/', 'label' => 'Notifications', 'icon' => 'bi-bell', 'module' => 'notifications'],
];
$current = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
?>
<aside class="sidebar d-flex flex-column p-3">
  <a href="/dashboard.php" class="d-flex align-items-center mb-3 text-white text-decoration-none">
    <span class="fs-4 fw-bold">Pharma Cloud</span>
  </a>
  <hr class="border-secondary">
  <ul class="nav nav-pills flex-column mb-auto gap-1">
    <?php foreach ($modules as $m): ?>
      <?php if (function_exists('can_access_module') && !can_access_module($m['module'])) continue; ?>
      <?php $active = ($current === $m['href'] || ($m['href'] !== '/dashboard.php' && str_starts_with($current, rtrim($m['href'], '/')))) ? 'active' : 'text-white'; ?>
      <li class="nav-item">
        <a href="<?php echo htmlspecialchars($m['href']); ?>" class="nav-link <?php echo $active; ?>">
          <i class="bi <?php echo htmlspecialchars($m['icon']); ?> me-2"></i><?php echo htmlspecialchars($m['label']); ?>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
  <hr class="border-secondary">
  <div class="small text-light opacity-75">Enterprise · Compliance · Operations</div>
  <?php if (function_exists('user_primary_role') && user_primary_role()): ?>
    <div class="small text-info mt-1">Role: <?php echo htmlspecialchars(user_primary_role()); ?></div>
  <?php endif; ?>
</aside>

