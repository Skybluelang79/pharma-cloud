<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('documents');
$config = app_config(); $pageTitle = 'DMS - Training Records'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $payload = [
        'document' => $_POST['document'] ?? null,
        'trainee' => !empty($_POST['trainee']) ? $_POST['trainee'] : null,
        'status' => $_POST['status'] ?? 'assigned',
        'assigned_date' => !empty($_POST['assigned_date']) ? $_POST['assigned_date'] : null,
        'due_date' => !empty($_POST['due_date']) ? $_POST['due_date'] : null,
        'completed_date' => !empty($_POST['completed_date']) ? $_POST['completed_date'] : null,
        'score' => trim($_POST['score'] ?? '') !== '' ? $_POST['score'] : null,
        'trainer' => !empty($_POST['trainer']) ? $_POST['trainer'] : null,
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    if ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', '/documents/training/' . $id . '/', null, $token);
        if ($resp['ok']) $message = 'Training record deleted.'; else $error = $resp['error'] ?? 'Failed to delete training record.';
    } elseif ($action === 'update' && $id > 0) {
        $resp = api_request('PATCH', '/documents/training/' . $id . '/', $payload, $token);
        if ($resp['ok']) $message = 'Training record updated.'; else $error = $resp['error'] ?? 'Failed to update training record.';
    } else {
        $resp = api_request('POST', '/documents/training/', $payload, $token);
        if ($resp['ok']) $message = 'Training record created.'; else $error = $resp['error'] ?? 'Failed to create training record.';
    }
}
$docs = api_request('GET', '/documents/records/', null, $token);
$list = api_request('GET', '/documents/training/', null, $token);
$docList = api_list($docs); $rows = api_list($list);
$docLabels = [];
foreach ($docList as $d) { $docLabels[(string) $d['id']] = ($d['document_number'] ?? '') . ' - ' . ($d['title'] ?? ''); }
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Training Records</h2><p class="text-muted mb-0">Assign and track document/SOP training completion, due dates, and scores.</p></div><a class="btn btn-outline-secondary btn-sm" href="/documents/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Training Record</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="recordId" value="">
        <input type="hidden" name="action" id="recordAction" value="create">
        <div class="mb-2"><label class="form-label">Document *</label><select name="document" class="form-select form-select-sm" required><option value="">Select document</option><?php foreach($docList as $d): ?><option value="<?php echo htmlspecialchars((string)$d['id']); ?>"><?php echo htmlspecialchars($docLabels[(string)$d['id']] ?? ''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Trainee user ID *</label><input name="trainee" class="form-control form-control-sm" placeholder="User ID" required></div>
        <div class="mb-2"><label class="form-label">Trainer user ID</label><input name="trainer" class="form-control form-control-sm" placeholder="User ID"></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="assigned">Assigned</option><option value="in_progress">In Progress</option><option value="completed">Completed</option><option value="overdue">Overdue</option><option value="waived">Waived</option></select></div>
        <div class="row g-2"><div class="col-4 mb-2"><label class="form-label">Assigned</label><input type="date" name="assigned_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Due</label><input type="date" name="due_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Completed</label><input type="date" name="completed_date" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Score</label><input type="number" step="0.01" name="score" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-grid gap-2"><button class="btn btn-teal" type="submit">Save record</button><button class="btn btn-outline-secondary btn-sm reset-create" type="button">New</button></div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Document</th><th>Trainee</th><th>Status</th><th>Due</th><th>Completed</th><th>Score</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No training records.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $recordJson = htmlspecialchars(json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
        <tr>
          <td><div><?php echo htmlspecialchars($r['document_number']??($docLabels[(string)($r['document'] ?? '')] ?? '')); ?></div><div class="small text-muted"><?php echo htmlspecialchars($r['document_title']??''); ?></div></td>
          <td><?php echo htmlspecialchars($r['trainee_name']??(string)($r['trainee']??'')); ?></td>
          <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
          <td><?php echo htmlspecialchars($r['due_date']??'—'); ?></td><td><?php echo htmlspecialchars($r['completed_date']??'—'); ?></td><td><?php echo ($r['score']??null)!==null?htmlspecialchars((string)$r['score']):'—'; ?></td>
          <td class="small">
            <button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record="<?php echo $recordJson; ?>">Edit</button>
            <form method="post" class="d-inline-block"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
