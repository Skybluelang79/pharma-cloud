<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('documents');
$config = app_config(); $pageTitle = 'Document Management System (DMS)'; $token = $_SESSION['access_token'] ?? null;
$summary = api_request('GET', '/documents/summary/', null, $token);
$docs = api_request('GET', '/documents/records/', null, $token);
$training = api_request('GET', '/documents/training/', null, $token);
function doccount($resp,$key=null){ if(!$resp['ok']||!is_array($resp['data'])) return '—'; if($key!==null && isset($resp['data'][$key])) return (string)$resp['data'][$key]; $d=$resp['data']; if(isset($d['results'])) return (string)count($d['results']); return array_is_list($d)?(string)count($d):'—'; }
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
    <div><h2 class="h4 mb-1">Document Management System (DMS)</h2><p class="text-muted mb-0">SOPs, version control, approvals/e-signatures, access, training records, and document history.</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/documents/records.php">Documents</a>
      <a class="btn btn-sm btn-outline-secondary" href="/documents/versions.php">Versions</a>
      <a class="btn btn-sm btn-outline-secondary" href="/documents/approvals.php">Approvals</a>
      <a class="btn btn-sm btn-teal" href="/documents/training.php">Training</a>
    </div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Total Documents</div><div class="stat-value"><?php echo doccount($summary,'total_documents'); ?></div><div class="small text-muted">Controlled documents</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Effective Documents</div><div class="stat-value text-success"><?php echo doccount($summary,'effective_documents'); ?></div><div class="small text-muted">Current effective SOPs/docs</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending Approvals</div><div class="stat-value text-warning"><?php echo doccount($summary,'pending_approvals'); ?></div><div class="small text-muted">Awaiting review/sign-off</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Pending Training</div><div class="stat-value text-primary"><?php echo doccount($summary,'pending_training'); ?></div><div class="small text-muted">Assigned/in-progress/overdue</div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-7"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Document Register</strong><a href="/documents/records.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Doc No.</th><th>Title</th><th>Type</th><th>Version</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($docs),0,8); if(!$rows): ?><tr><td colspan="5" class="text-muted p-3"><?php echo $docs['ok']?'No documents.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['document_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['title']??''); ?></td><td><?php echo htmlspecialchars($r['document_type']??''); ?></td><td><?php echo htmlspecialchars($r['current_version']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
    <div class="col-lg-5"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Training Records</strong><a href="/documents/training.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Document</th><th>Trainee</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($training),0,8); if(!$rows): ?><tr><td colspan="3" class="text-muted p-3"><?php echo $training['ok']?'No training records.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><?php echo htmlspecialchars($r['document_number']??''); ?></td><td><?php echo htmlspecialchars($r['trainee_name']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

