<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM & Sales';
$token = $_SESSION['access_token'] ?? null;
$summaryResp = api_request('GET', '/crm/summary/', null, $token);
$statusResp = api_request('GET', '/crm/', null, $token);
$summary = $summaryResp['ok'] && is_array($summaryResp['data']) ? $summaryResp['data'] : [];
$accounts = array_slice(api_list(api_request('GET', '/crm/accounts/', null, $token)), 0, 5);
$hcps = array_slice(api_list(api_request('GET', '/crm/hcps/', null, $token)), 0, 5);
$supportCases = array_slice(api_list(api_request('GET', '/crm/support-cases/', null, $token)), 0, 5);
$statCards = [
    ['label' => 'Accounts', 'key' => 'accounts', 'link' => '/crm/accounts.php'],
    ['label' => 'HCPs', 'key' => 'hcps', 'link' => '/crm/hcps.php'],
    ['label' => 'Representatives', 'key' => 'representatives', 'link' => '/crm/representatives.php'],
    ['label' => 'Relationships', 'key' => 'relationships', 'link' => '/crm/relationships.php'],
    ['label' => 'Catalog items', 'key' => 'catalog_items', 'link' => '/crm/catalog.php'],
    ['label' => 'Open support', 'key' => 'open_support_cases', 'link' => '/crm/support.php'],
];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8'); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell d-flex">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="main flex-grow-1">
    <?php include __DIR__ . '/../components/header.php'; ?>
    <main class="content container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h2 class="h4 mb-1">CRM &amp; Sales</h2><p class="text-muted mb-0">Accounts, HCPs, representatives, and performance tracking.</p></div>
        <span class="badge text-bg-<?php echo $statusResp['ok'] ? 'success' : 'warning'; ?>"><?php echo $statusResp['ok'] ? 'API connected' : 'API limited'; ?></span>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link active" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/hcps.php">HCPs</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/representatives.php">Representatives</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/relationships.php">Relationships</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/catalog.php">Catalog</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/support.php">Support</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/analytics.php">Analytics</a></li>
      </ul>
      <?php if (!$summaryResp['ok']): ?><div class="alert alert-warning py-2">Summary data unavailable: <?php echo htmlspecialchars((string)($summaryResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="row g-3 mb-3">
        <?php foreach ($statCards as $card): ?>
          <div class="col-6 col-md-4 col-xl-2">
            <a class="text-decoration-none" href="<?php echo htmlspecialchars($card['link'], ENT_QUOTES, 'UTF-8'); ?>">
              <div class="card h-100"><div class="card-body">
                <div class="text-muted small"><?php echo htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="h3 mb-0"><?php echo htmlspecialchars((string)($summary[$card['key']] ?? 0), ENT_QUOTES, 'UTF-8'); ?></div>
              </div></div>
            </a>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="row g-3">
        <div class="col-xl-4">
          <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Recent accounts</strong><a class="small" href="/crm/accounts.php">View all</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
              <thead><tr><th>Name</th><th>Type</th><th>Status</th></tr></thead>
              <tbody>
              <?php if (!$accounts): ?>
                <tr><td colspan="3" class="text-muted">No accounts yet.</td></tr>
              <?php else: foreach ($accounts as $account): ?>
                <tr>
                  <td class="fw-semibold"><?php echo htmlspecialchars((string)($account['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($account['account_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($account['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table></div>
          </div>
        </div>
        <div class="col-xl-4">
          <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Recent HCPs</strong><a class="small" href="/crm/hcps.php">View all</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
              <thead><tr><th>Name</th><th>Specialty</th><th>Account</th></tr></thead>
              <tbody>
              <?php if (!$hcps): ?>
                <tr><td colspan="3" class="text-muted">No HCPs yet.</td></tr>
              <?php else: foreach ($hcps as $hcp): ?>
                <tr>
                  <td class="fw-semibold"><?php echo htmlspecialchars(trim((string)($hcp['first_name'] ?? '') . ' ' . (string)($hcp['last_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($hcp['specialty'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($hcp['account_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table></div>
          </div>
        </div>
        <div class="col-xl-4">
          <div class="card h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Recent support cases</strong><a class="small" href="/crm/support.php">View all</a></div>
            <div class="table-responsive"><table class="table table-sm mb-0">
              <thead><tr><th>Case</th><th>Subject</th><th>Status</th></tr></thead>
              <tbody>
              <?php if (!$supportCases): ?>
                <tr><td colspan="3" class="text-muted">No support cases yet.</td></tr>
              <?php else: foreach ($supportCases as $supportCase): ?>
                <tr>
                  <td><code><?php echo htmlspecialchars((string)($supportCase['case_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></code></td>
                  <td><?php echo htmlspecialchars((string)($supportCase['subject'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($supportCase['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table></div>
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
