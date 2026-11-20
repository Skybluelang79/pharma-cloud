<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('regulatory');
$config = app_config(); $pageTitle = 'Regulatory Affairs'; $token = $_SESSION['access_token'] ?? null;
$summary = api_request('GET', '/regulatory/summary/', null, $token);
$regs = api_request('GET', '/regulatory/registrations/', null, $token);
$subs = api_request('GET', '/regulatory/submissions/', null, $token);
$lics = api_request('GET', '/regulatory/licenses/', null, $token);
function rcountv($resp,$key=null){ if(!$resp['ok']||!is_array($resp['data'])) return '—'; if($key!==null && isset($resp['data'][$key])) return (string)$resp['data'][$key]; $d=$resp['data']; if(isset($d['results'])) return (string)count($d['results']); return array_is_list($d)?(string)count($d):'—'; }
?>
<!doctype html><html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo htmlspecialchars($config['app_name']); ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link rel="stylesheet" href="/assets/css/app.css"></head>
<body><div class="app-shell d-flex"><?php include __DIR__ . '/../components/sidebar.php'; ?><div class="main flex-grow-1">
<?php include __DIR__ . '/../components/header.php'; ?>
<main class="content container-fluid">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div><h2 class="h4 mb-1">Regulatory Affairs Management</h2><p class="text-muted mb-0">Product registrations, submissions, licenses, renewals, and authority tracking (e.g. NAFDAC).</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/regulatory/registrations.php">Registrations</a>
      <a class="btn btn-sm btn-outline-secondary" href="/regulatory/submissions.php">Submissions</a>
      <a class="btn btn-sm btn-teal" href="/regulatory/licenses.php">Licenses & Renewals</a>
    </div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Product Registrations</div><div class="stat-value"><?php echo rcountv($summary,'total_registrations'); ?></div><div class="small text-muted">Registered products</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending Submissions</div><div class="stat-value text-warning"><?php echo rcountv($summary,'pending_submissions'); ?></div><div class="small text-muted">In progress/review</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Active Licenses</div><div class="stat-value text-success"><?php echo rcountv($summary,'active_licenses'); ?></div><div class="small text-muted">Valid licenses</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Licenses Expiring Soon</div><div class="stat-value text-danger"><?php echo rcountv($summary,'licenses_expiring_soon'); ?></div><div class="small text-muted">Renewal reminders (60 days)</div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent Registrations</strong><a href="/regulatory/registrations.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Reg. No.</th><th>Product</th><th>Authority</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($regs),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $regs['ok']?'No registrations.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['registration_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td><td><?php echo htmlspecialchars($r['regulatory_authority']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent Submissions & Licenses</strong><a href="/regulatory/submissions.php" class="small">View</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Submission</th><th>Type</th><th>Authority</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($subs),0,6); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $subs['ok']?'No submissions.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['submission_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['submission_type']??''); ?></td><td><?php echo htmlspecialchars($r['regulatory_authority']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

