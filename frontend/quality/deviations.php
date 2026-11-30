<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('quality');
$config = app_config(); $pageTitle = 'QMS - Deviations'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        $allowed = ['submit', 'review', 'close'];
        $labels = ['submit' => 'submitted for investigation.', 'review' => 'sent for approval.', 'close' => 'closed.'];
        if ($id <= 0 || !in_array($workflow, $allowed, true)) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/quality/deviations/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'Deviation '.$labels[$workflow]; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/quality/deviations/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Deviation deleted.'; else $error = $resp['error'] ?? 'Failed to delete deviation.';
    } else {
        $payload = [
            'deviation_number' => trim($_POST['deviation_number'] ?? ''),
            'title' => trim($_POST['title'] ?? ''),
            'description' => trim($_POST['description'] ?? ''),
            'department' => trim($_POST['department'] ?? ''),
            'severity' => $_POST['severity'] ?? 'minor',
            'root_cause' => trim($_POST['root_cause'] ?? ''),
            'corrective_action' => trim($_POST['corrective_action'] ?? ''),
            'preventive_action' => trim($_POST['preventive_action'] ?? ''),
            'due_date' => $_POST['due_date'] ?? null,
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/quality/deviations/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Deviation updated successfully.'; else $error = $resp['error'] ?? 'Failed to update deviation.';
        } else {
            $resp = api_request('POST', '/quality/deviations/', $payload, $token);
            if ($resp['ok']) $message = 'Deviation recorded successfully.'; else $error = $resp['error'] ?? 'Failed to create deviation.';
        }
    }
}
$list = api_request('GET', '/quality/deviations/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Deviation & Non-Conformance Management</h2><p class="text-muted mb-0">Log deviations, investigations, root cause, and CAPA linkage.</p></div><a class="btn btn-outline-secondary btn-sm" href="/quality/">Back to QMS</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Deviation</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Deviation No. *</label><input name="deviation_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Title *</label><input name="title" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Description *</label><textarea name="description" class="form-control form-control-sm" rows="3" required></textarea></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Department</label><input name="department" class="form-control form-control-sm"></div>
        <div class="col-6 mb-2"><label class="form-label">Due date</label><input type="date" name="due_date" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Severity</label><select name="severity" class="form-select form-select-sm"><option value="minor">Minor</option><option value="major">Major</option><option value="critical">Critical</option></select></div>
        <div class="mb-2"><label class="form-label">Root cause</label><textarea name="root_cause" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-2"><label class="form-label">Corrective action</label><textarea name="corrective_action" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-3"><label class="form-label">Preventive action</label><textarea name="preventive_action" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save deviation</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>No.</th><th>Title</th><th>Dept</th><th>Severity</th><th>Status</th><th>Due</th><th>Reported by</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="8" class="text-muted p-3"><?php echo $list['ok']?'No deviations found.':'Unable to load ('.htmlspecialchars($list['error']??'API unavailable').').'; ?></td></tr>
      <?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['deviation_number']??''); ?></code></td>
        <td><div class="fw-semibold"><?php echo htmlspecialchars($r['title']??''); ?></div><div class="small text-muted text-truncate" style="max-width:260px"><?php echo htmlspecialchars($r['description']??''); ?></div></td>
        <td><?php echo htmlspecialchars($r['department']??'—'); ?></td>
        <td><span class="badge <?php $s=$r['severity']??''; echo $s==='critical'?'text-bg-danger':($s==='major'?'text-bg-warning':'text-bg-secondary'); ?>"><?php echo htmlspecialchars($s); ?></span></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['due_date']??'—'); ?></td>
        <td><?php echo htmlspecialchars($r['reported_by_name']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if (($r['status']??'') === 'open'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="submit"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Submit</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'investigation'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="review"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-info">Review</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'pending_approval'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="close"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-dark">Close</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this deviation?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
