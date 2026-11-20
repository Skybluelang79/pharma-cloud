<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('clinical');
$config = app_config(); $pageTitle = 'Clinical Trial Management'; $token = $_SESSION['access_token'] ?? null;
$summary = api_request('GET', '/clinical/summary/', null, $token);
$studies = api_request('GET', '/clinical/studies/', null, $token);
$aes = api_request('GET', '/clinical/adverse-events/', null, $token);
function ccount($resp,$key=null){ if(!$resp['ok']||!is_array($resp['data'])) return '—'; if($key!==null && isset($resp['data'][$key])) return (string)$resp['data'][$key]; $d=$resp['data']; if(isset($d['results'])) return (string)count($d['results']); return array_is_list($d)?(string)count($d):'—'; }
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
    <div><h2 class="h4 mb-1">Clinical Trial Management</h2><p class="text-muted mb-0">Studies, sites, investigators, participants, milestones, documents, and adverse event reporting.</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/clinical/studies.php">Studies</a>
      <a class="btn btn-sm btn-outline-secondary" href="/clinical/sites.php">Sites</a>
      <a class="btn btn-sm btn-outline-secondary" href="/clinical/participants.php">Participants</a>
      <a class="btn btn-sm btn-teal" href="/clinical/adverse_events.php">Adverse Events</a>
    </div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Total Studies</div><div class="stat-value"><?php echo ccount($summary,'total_studies'); ?></div><div class="small text-muted">Clinical study registry</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Active Studies</div><div class="stat-value text-success"><?php echo ccount($summary,'active_studies'); ?></div><div class="small text-muted">Recruiting/active</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Enrolled Participants</div><div class="stat-value"><?php echo ccount($summary,'enrolled_participants'); ?></div><div class="small text-muted">Enrolled/active</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Open Adverse Events</div><div class="stat-value text-danger"><?php echo ccount($summary,'open_adverse_events'); ?></div><div class="small text-muted">Requiring review/follow-up</div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Studies</strong><a href="/clinical/studies.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>ID</th><th>Title</th><th>Phase</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($studies),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $studies['ok']?'No studies.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['study_id']??''); ?></code></td><td><?php echo htmlspecialchars($r['title']??''); ?></td><td><?php echo htmlspecialchars($r['phase']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent Adverse Events</strong><a href="/clinical/adverse_events.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Event</th><th>Term</th><th>Severity</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($aes),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $aes['ok']?'No adverse events.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['event_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['event_term']??''); ?></td><td><?php echo htmlspecialchars($r['severity']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

