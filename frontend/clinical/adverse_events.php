<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('clinical');
$config = app_config(); $pageTitle = 'Clinical - Adverse Events'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'study' => $_POST['study'] ?? null,
        'site' => $_POST['site'] ?: null,
        'participant' => $_POST['participant'] ?: null,
        'event_number' => trim($_POST['event_number'] ?? ''),
        'event_term' => trim($_POST['event_term'] ?? ''),
        'description' => trim($_POST['description'] ?? ''),
        'onset_date' => $_POST['onset_date'] ?: null,
        'resolution_date' => $_POST['resolution_date'] ?: null,
        'severity' => $_POST['severity'] ?? 'mild',
        'seriousness' => $_POST['seriousness'] ?? 'non_serious',
        'related_to_drug' => isset($_POST['related_to_drug']),
        'status' => $_POST['status'] ?? 'reported',
    ];
    $resp = api_request('POST', '/clinical/adverse-events/', $payload, $token);
    if ($resp['ok']) $message = 'Adverse event reported.'; else $error = $resp['error'] ?? 'Failed to report adverse event.';
}
$studies = api_request('GET', '/clinical/studies/', null, $token);
$list = api_request('GET', '/clinical/adverse-events/', null, $token);
$studyList = api_list($studies); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Adverse Event Reporting</h2><p class="text-muted mb-0">Report and track adverse events, severity/seriousness, causality, and follow-up status.</p></div><a class="btn btn-outline-secondary btn-sm" href="/clinical/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>Report Adverse Event</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Study *</label><select name="study" class="form-select form-select-sm" required><option value="">Select study</option><?php foreach($studyList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars(($s['study_id']??'').' - '.($s['title']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Event No. *</label><input name="event_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Event term *</label><input name="event_term" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Description *</label><textarea name="description" class="form-control form-control-sm" rows="3" required></textarea></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Onset date</label><input type="date" name="onset_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Resolution date</label><input type="date" name="resolution_date" class="form-control form-control-sm"></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Severity</label><select name="severity" class="form-select form-select-sm"><option value="mild">Mild</option><option value="moderate">Moderate</option><option value="severe">Severe</option><option value="life_threatening">Life-threatening</option><option value="fatal">Fatal</option></select></div>
        <div class="col-6 mb-2"><label class="form-label">Seriousness</label><select name="seriousness" class="form-select form-select-sm"><option value="non_serious">Non-serious</option><option value="serious">Serious</option></select></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="reported">Reported</option><option value="under_review">Under Review</option><option value="follow_up">Follow-up</option><option value="resolved">Resolved</option><option value="closed">Closed</option></select></div>
        <div class="col-6 mb-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="related_to_drug" id="rel"><label class="form-check-label" for="rel">Related to drug</label></div></div></div>
        <button class="btn btn-teal w-100 mt-2" type="submit">Submit report</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Event No.</th><th>Term</th><th>Study</th><th>Severity</th><th>Serious</th><th>Status</th><th>Onset</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No adverse events.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $sev=$r['severity']??''; ?><tr>
        <td><code><?php echo htmlspecialchars($r['event_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['event_term']??''); ?></td>
        <td><?php echo htmlspecialchars($r['study_title']??(string)($r['study']??'')); ?></td>
        <td><span class="badge <?php echo ($sev==='severe'||$sev==='life_threatening'||$sev==='fatal')?'text-bg-danger':($sev==='moderate'?'text-bg-warning':'text-bg-secondary'); ?>"><?php echo htmlspecialchars($sev); ?></span></td>
        <td><?php echo htmlspecialchars($r['seriousness']??''); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['onset_date']??'—'); ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

