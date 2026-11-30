<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('clinical');
$config = app_config(); $pageTitle = 'Clinical - Participants'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'study' => $_POST['study'] ?? null,
        'site' => $_POST['site'] ?: null,
        'participant_id' => trim($_POST['participant_id'] ?? ''),
        'initials' => trim($_POST['initials'] ?? ''),
        'status' => $_POST['status'] ?? 'screening',
        'enrollment_date' => $_POST['enrollment_date'] ?: null,
        'completion_date' => $_POST['completion_date'] ?: null,
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $resp = api_request('POST', '/clinical/participants/', $payload, $token);
    if ($resp['ok']) $message = 'Participant record created.'; else $error = $resp['error'] ?? 'Failed to create participant.';
}
$studies = api_request('GET', '/clinical/studies/', null, $token);
$sites = api_request('GET', '/clinical/sites/', null, $token);
$list = api_request('GET', '/clinical/participants/', null, $token);
$studyList = api_list($studies); $siteList = api_list($sites); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Study Participants</h2><p class="text-muted mb-0">Track participant screening, enrollment, status, and completion (de-identified records).</p></div><a class="btn btn-outline-secondary btn-sm" href="/clinical/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Participant</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Study *</label><select name="study" class="form-select form-select-sm" required><option value="">Select study</option><?php foreach($studyList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars(($s['study_id']??'').' - '.($s['title']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Site</label><select name="site" class="form-select form-select-sm"><option value="">None</option><?php foreach($siteList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars(($s['site_number']??'').' - '.($s['name']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Participant ID *</label><input name="participant_id" class="form-control form-control-sm" required></div><div class="col-6 mb-2"><label class="form-label">Initials</label><input name="initials" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="screening">Screening</option><option value="enrolled">Enrolled</option><option value="active">Active</option><option value="completed">Completed</option><option value="withdrawn">Withdrawn</option><option value="screen_failure">Screen Failure</option></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Enrollment date</label><input type="date" name="enrollment_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Completion date</label><input type="date" name="completion_date" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Save participant</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Participant ID</th><th>Study</th><th>Site</th><th>Status</th><th>Enrollment</th><th>Completion</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No participants found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['participant_id']??''); ?></code> <?php if(!empty($r['initials'])): ?><span class="small text-muted">(<?php echo htmlspecialchars($r['initials']); ?>)</span><?php endif; ?></td>
        <td><?php echo htmlspecialchars($r['study_title']??(string)($r['study']??'')); ?></td><td><?php echo htmlspecialchars($r['site_name']??'—'); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['enrollment_date']??'—'); ?></td><td><?php echo htmlspecialchars($r['completion_date']??'—'); ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

