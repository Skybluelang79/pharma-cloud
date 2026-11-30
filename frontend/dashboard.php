<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_module_access('dashboard');
$config = app_config();
$pageTitle = 'Dashboard';
$user = current_user();
$token = $_SESSION['access_token'] ?? null;

$health = api_request('GET', '/health/', null, $token);
$products = api_request('GET', '/inventory/products/', null, $token);
$batches = api_request('GET', '/inventory/batches/', null, $token);
$expiring = api_request('GET', '/inventory/batches/expiring/?days=30', null, $token);
$lowStock = api_request('GET', '/inventory/products/low-stock/', null, $token);

function count_results($resp): ?int {
    if (!$resp['ok'] || !is_array($resp['data'])) return null;
    if (isset($resp['data']['count']) && isset($resp['data']['results'])) return (int)$resp['data']['count'];
    if (array_is_list($resp['data'])) return count($resp['data']);
    if (isset($resp['data']['results']) && is_array($resp['data']['results'])) return count($resp['data']['results']);
    return null;
}
$expiringCount = ($expiring['ok'] && isset($expiring['data']['count'])) ? (int)$expiring['data']['count'] : count_results($expiring);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Pharma Cloud operations dashboard with inventory and compliance alerts.">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title>Dashboard - <?php echo htmlspecialchars($config['app_name']); ?></title>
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
        <div class="row g-3 mb-4">
          <div class="col-sm-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
              <div class="d-flex justify-content-between align-items-start"><span class="text-muted small">Total Products</span><i class="bi bi-capsule text-teal" aria-hidden="true"></i></div>
              <div class="stat-value"><?php echo count_results($products) ?? '—'; ?></div>
              <div class="small text-muted">Medicine & drug catalog</div>
            </div></div>
          </div>
          <div class="col-sm-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
              <div class="d-flex justify-content-between align-items-start"><span class="text-muted small">Active Batches</span><i class="bi bi-boxes text-teal" aria-hidden="true"></i></div>
              <div class="stat-value"><?php echo count_results($batches) ?? '—'; ?></div>
              <div class="small text-muted">Batch/lot records</div>
            </div></div>
          </div>
          <div class="col-sm-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
              <div class="d-flex justify-content-between align-items-start"><span class="text-muted small">Low Stock Items</span><i class="bi bi-exclamation-triangle text-warning" aria-hidden="true"></i></div>
              <div class="stat-value text-warning"><?php echo count_results($lowStock) ?? '—'; ?></div>
              <div class="small text-muted">At or below reorder level</div>
            </div></div>
          </div>
          <div class="col-sm-6 col-xl-3">
            <div class="card h-100"><div class="card-body">
              <div class="d-flex justify-content-between align-items-start"><span class="text-muted small">Expiring (30 days)</span><i class="bi bi-hourglass-split text-danger" aria-hidden="true"></i></div>
              <div class="stat-value text-danger"><?php echo $expiringCount ?? '—'; ?></div>
              <div class="small text-muted">Expiry monitoring / FEFO priority</div>
            </div></div>
          </div>
        </div>

        <div class="row g-3">
          <div class="col-lg-7">
            <div class="card h-100">
              <div class="card-header bg-white"><strong>Platform modules</strong></div>
              <div class="card-body">
                <div class="row g-2">
                  <?php
                  $mods = [
                    ['Inventory','/inventory/','Medicines, batches/lots, expiry, warehouses, FEFO, stock movements'],
                    ['Quality (QMS)','/quality/','Deviations, CAPA, change control, inspections'],
                    ['Regulatory','/regulatory/','Registrations, submissions, renewals'],
                    ['Manufacturing','/manufacturing/','BOM, production orders, batch records'],
                    ['Clinical','/clinical/','Studies, sites, investigators, adverse events'],
                    ['Distribution','/distribution/','Suppliers, shipments, cold chain, recalls'],
                    ['Documents','/documents/','SOPs, versioning, approvals, e-signatures'],
                    ['CRM & Sales','/crm/','Accounts, HCPs, reps, performance'],
                  ];
                  foreach ($mods as $m): ?>
                  <div class="col-md-6">
                    <a class="d-block p-3 border rounded text-decoration-none h-100" href="<?php echo $m[1]; ?>">
                      <div class="fw-semibold text-dark"><?php echo htmlspecialchars($m[0]); ?></div>
                      <div class="small text-muted"><?php echo htmlspecialchars($m[2]); ?></div>
                    </a>
                  </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
          <div class="col-lg-5">
            <div class="card mb-3">
              <div class="card-header bg-white"><strong>System status</strong></div>
              <div class="card-body">
                <div class="mb-2"><span class="text-muted small">Backend API</span><br><code><?php echo htmlspecialchars((string) parse_url($config['api_base_url'], PHP_URL_HOST)); ?></code></div>
                <?php if ($health['ok']): ?>
                  <span class="badge text-bg-success">Connected</span>
                  <div class="small text-muted mt-2"><?php echo $config['debug'] ? htmlspecialchars(json_encode($health['data'])) : 'Health check OK'; ?></div>
                <?php else: ?>
                  <span class="badge text-bg-danger">Unavailable</span>
                  <div class="small text-danger mt-2"><?php echo htmlspecialchars($health['error'] ?? 'Unable to reach API'); ?></div>
                  <div class="small text-muted mt-1">Start Django: <code>python manage.py runserver 8000</code> and ensure DB/Redis are configured.</div>
                <?php endif; ?>
              </div>
            </div>
            <div class="card">
              <div class="card-header bg-white"><strong>Session</strong></div>
              <div class="card-body">
                <div class="small text-muted">Signed in as</div>
                <div class="fw-semibold"><?php echo htmlspecialchars($user['name'] ?? $user['username'] ?? 'user'); ?></div>
                <?php if (is_read_only_user()): ?><div class="small text-warning mt-1">Read-only access</div><?php endif; ?>
                <div class="small text-muted mt-2">Frontend: PHP 8.3+ · Bootstrap 5 · JS<br>Backend: Django + DRF · JWT auth<br>Data: PostgreSQL · Redis · Object storage · Celery</div>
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
