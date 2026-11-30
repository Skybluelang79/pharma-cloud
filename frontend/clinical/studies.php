<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('clinical');
$config = app_config(); $pageTitle = 'Clinical - Studies'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'study_id' => trim($_POST['study_id'] ?? ''),
        'title' => trim($_POST['title'] ?? ''),
        'protocol_number' => trim($_POST['protocol_number'] ?? ''),
        'phase' => $_POST['phase'] ?? 'I',
        'therapeutic_area' => trim($_POST['therapeutic_area'] ?? ''),
        'sponsor' => trim($_POST['sponsor'] ?? ''),
        'principal_investigator' => trim($_POST['principal_investigator'] ?? ''),
        'status' => $_POST['status'] ?? 'planned',
        'start_date' => $_POST['start_date'] ?: null,
        'end_date' => $_POST['end_date'] ?: null,
        'target_enrollment' => $_POST['target_enrollment'] !== '' ? (int)$_POST['target_enrollment'] : null,
        'description' => trim($_POST['description'] ?? ''),
    ];
    $resp = api_request('POST', '/clinical/studies/', $payload, $token);
    if ($resp['ok']) $message = 'Clinical study created.'; else $error = $resp['error'] ?? 'Failed to create study.';
}
$list = api_request('GET', '/clinical/studies/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Clinical Studies</h2><p class="text-muted mb-0">Register and track clinical trials, phases, sponsors, and enrollment targets.</p></div><a class="btn btn-outline-secondary btn-sm" href="/clinical/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Study</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Study ID *</label><input name="study_id" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Title *</label><input name="title" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Protocol No.</label><input name="protocol_number" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Phase</label><select name="phase" class="form-select form-select-sm"><option value="I">Phase I</option><option value="II">Phase II</option><option value="III">Phase III</option><option value="IV">Phase IV</option><option value="observational">Observational</option></select></div>
        <div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="planned">Planned</option><option value="recruiting">Recruiting</option><option value="active">Active</option><option value="suspended">Suspended</option><option value="completed">Completed</option><option value="terminated">Terminated</option></select></div></div>
        <div class="mb-2"><label class="form-label">Therapeutic area</label><input name="therapeutic_area" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label">Sponsor</label><input name="sponsor" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label">Principal Investigator</label><input name="principal_investigator" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-4 mb-2"><label class="form-label">Start</label><input type="date" name="start_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">End</label><input type="date" name="end_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Target enroll.</label><input type="number" name="target_enrollment" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Create study</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Study ID</th><th>Title</th><th>Phase</th><th>Status</th><th>Sponsor</th><th>Dates</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No studies found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['study_id']??''); ?></code></td><td><?php echo htmlspecialchars($r['title']??''); ?></td>
        <td><?php echo htmlspecialchars($r['phase']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['sponsor']??'—'); ?></td><td class="small"><?php echo htmlspecialchars(($r['start_date']??'—').' → '.($r['end_date']??'—')); ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

