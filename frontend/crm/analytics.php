<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM - Analytics';
$token = $_SESSION['access_token'] ?? null;

function crm_count_by(array $rows, string $field): array
{
    $counts = [];
    foreach ($rows as $row) {
        $value = $row[$field] ?? '';
        if (is_bool($value)) {
            $key = $value ? 'Active' : 'Inactive';
        } else {
            $key = trim((string)$value);
            if ($key === '') {
                $key = 'Unspecified';
            }
        }
        $counts[$key] = ($counts[$key] ?? 0) + 1;
    }
    ksort($counts);
    return $counts;
}

$summaryResp = api_request('GET', '/crm/summary/', null, $token);
$summary = $summaryResp['ok'] && is_array($summaryResp['data']) ? $summaryResp['data'] : [];
$accountRows = api_list(api_request('GET', '/crm/accounts/', null, $token));
$hcpRows = api_list(api_request('GET', '/crm/hcps/', null, $token));
$relationshipRows = api_list(api_request('GET', '/crm/relationships/', null, $token));
$catalogRows = api_list(api_request('GET', '/crm/catalog-items/', null, $token));
$supportRows = api_list(api_request('GET', '/crm/support-cases/', null, $token));
$statCards = [
    ['label' => 'Accounts', 'key' => 'accounts'],
    ['label' => 'Active accounts', 'key' => 'active_accounts'],
    ['label' => 'HCPs', 'key' => 'hcps'],
    ['label' => 'Consented HCPs', 'key' => 'consented_hcps'],
    ['label' => 'Representatives', 'key' => 'representatives'],
    ['label' => 'Relationships', 'key' => 'relationships'],
    ['label' => 'Catalog items', 'key' => 'catalog_items'],
    ['label' => 'Open support cases', 'key' => 'open_support_cases'],
];
$groups = [
    ['title' => 'Accounts by type', 'rows' => crm_count_by($accountRows, 'account_type')],
    ['title' => 'Accounts by status', 'rows' => crm_count_by($accountRows, 'status')],
    ['title' => 'HCPs by specialty', 'rows' => crm_count_by($hcpRows, 'specialty')],
    ['title' => 'Relationships by strength', 'rows' => crm_count_by($relationshipRows, 'strength')],
    ['title' => 'Catalog by status', 'rows' => crm_count_by($catalogRows, 'is_active')],
    ['title' => 'Support cases by status', 'rows' => crm_count_by($supportRows, 'status')],
    ['title' => 'Support cases by priority', 'rows' => crm_count_by($supportRows, 'priority')],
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
        <div><h2 class="h4 mb-1">CRM Analytics</h2><p class="text-muted mb-0">Portfolio counts and distribution summaries.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/crm/index.php">Back to CRM</a>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/hcps.php">HCPs</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/representatives.php">Representatives</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/relationships.php">Relationships</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/catalog.php">Catalog</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/support.php">Support</a></li>
        <li class="nav-item"><a class="nav-link active" href="/crm/analytics.php">Analytics</a></li>
      </ul>
      <?php if (!$summaryResp['ok']): ?><div class="alert alert-warning py-2">Summary data unavailable: <?php echo htmlspecialchars((string)($summaryResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="row g-3 mb-3">
        <?php foreach ($statCards as $card): ?>
          <div class="col-6 col-md-3">
            <div class="card h-100"><div class="card-body">
              <div class="text-muted small"><?php echo htmlspecialchars($card['label'], ENT_QUOTES, 'UTF-8'); ?></div>
              <div class="h3 mb-0"><?php echo htmlspecialchars((string)($summary[$card['key']] ?? 0), ENT_QUOTES, 'UTF-8'); ?></div>
            </div></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="row g-3">
        <?php foreach ($groups as $group): ?>
          <div class="col-md-6 col-xl-4">
            <div class="card h-100">
              <div class="card-header bg-white"><strong><?php echo htmlspecialchars($group['title'], ENT_QUOTES, 'UTF-8'); ?></strong></div>
              <div class="table-responsive"><table class="table table-sm mb-0">
                <thead><tr><th>Group</th><th class="text-end">Count</th></tr></thead>
                <tbody>
                <?php if (!$group['rows']): ?>
                  <tr><td colspan="2" class="text-muted">No data</td></tr>
                <?php else: foreach ($group['rows'] as $label => $count): ?>
                  <tr>
                    <td><?php echo htmlspecialchars((string)$label, ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="text-end"><?php echo htmlspecialchars((string)$count, ENT_QUOTES, 'UTF-8'); ?></td>
                  </tr>
                <?php endforeach; endif; ?>
                </tbody>
              </table></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
