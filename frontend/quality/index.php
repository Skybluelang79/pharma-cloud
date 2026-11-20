<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('quality');
$config = app_config(); $pageTitle = 'Quality Management (QMS)'; $token = $_SESSION['access_token'] ?? null;
$summary = api_request('GET', '/quality/summary/', null, $token);
$devs = api_request('GET', '/quality/deviations/', null, $token);
$capas = api_request('GET', '/quality/capas/', null, $token);
function qcount($resp, $key=null){ if(!$resp['ok']||!is_array($resp['data'])) return '—'; if($key!==null && isset($resp['data'][$key])) return (string)$resp['data'][$key]; $d=$resp['data']; if(isset($d['results'])) return (string)count($d['results']); return array_is_list($d)?(string)count($d):'—'; }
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
    <div><h2 class="h4 mb-1">Quality Management System (QMS)</h2><p class="text-muted mb-0">Deviations, CAPA, change control, inspections, and quality workflows.</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/quality/deviations.php">Deviations</a>
      <a class="btn btn-sm btn-outline-secondary" href="/quality/capas.php">CAPA</a>
      <a class="btn btn-sm btn-outline-secondary" href="/quality/change_controls.php">Change Control</a>
      <a class="btn btn-sm btn-teal" href="/quality/inspections.php">Inspections</a>
    </div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Open Deviations</div><div class="stat-value text-danger"><?php echo qcount($summary,'open_deviations'); ?></div><div class="small text-muted">Non-conformance & deviations</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Open CAPAs</div><div class="stat-value text-warning"><?php echo qcount($summary,'open_capas'); ?></div><div class="small text-muted">Corrective & preventive actions</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending Changes</div><div class="stat-value"><?php echo qcount($summary,'pending_changes'); ?></div><div class="small text-muted">Change control workflow</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending Inspections</div><div class="stat-value"><?php echo qcount($summary,'pending_inspections'); ?></div><div class="small text-muted">Quality inspections</div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent Deviations</strong><a href="/quality/deviations.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>No.</th><th>Title</th><th>Severity</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($devs),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $devs['ok']?'No deviations.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['deviation_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['title']??''); ?></td><td><?php echo htmlspecialchars($r['severity']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent CAPAs</strong><a href="/quality/capas.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>No.</th><th>Title</th><th>Type</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($capas),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $capas['ok']?'No CAPAs.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['capa_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['title']??''); ?></td><td><?php echo htmlspecialchars($r['capa_type']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

