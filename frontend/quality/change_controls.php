<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('quality');
$config = app_config(); $pageTitle = 'QMS - Change Control'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        $allowed = ['submit', 'approve', 'reject', 'complete'];
        $labels = ['submit' => 'submitted.', 'approve' => 'approved.', 'reject' => 'rejected.', 'complete' => 'completed.'];
        if ($id <= 0 || !in_array($workflow, $allowed, true)) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/quality/change-controls/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'Change control '.$labels[$workflow]; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/quality/change-controls/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Change control deleted.'; else $error = $resp['error'] ?? 'Failed to delete change control.';
    } else {
        $payload = [
            'change_number' => trim($_POST['change_number'] ?? ''),
            'title' => trim($_POST['title'] ?? ''),
            'change_type' => $_POST['change_type'] ?? 'other',
            'description' => trim($_POST['description'] ?? ''),
            'justification' => trim($_POST['justification'] ?? ''),
            'impact_assessment' => trim($_POST['impact_assessment'] ?? ''),
            'affected_areas' => trim($_POST['affected_areas'] ?? ''),
            'implementation_date' => $_POST['implementation_date'] ?? null,
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/quality/change-controls/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Change control updated.'; else $error = $resp['error'] ?? 'Failed to update change control.';
        } else {
            $resp = api_request('POST', '/quality/change-controls/', $payload, $token);
            if ($resp['ok']) $message = 'Change control record created.'; else $error = $resp['error'] ?? 'Failed to create change control.';
        }
    }
}
$list = api_request('GET', '/quality/change-controls/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Change Control Management</h2><p class="text-muted mb-0">Manage process, equipment, document, and system changes with impact assessment and approvals.</p></div><a class="btn btn-outline-secondary btn-sm" href="/quality/">Back to QMS</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Change Request</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Change No. *</label><input name="change_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Title *</label><input name="title" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Type</label><select name="change_type" class="form-select form-select-sm"><option value="process">Process</option><option value="equipment">Equipment</option><option value="document">Document</option><option value="material">Material</option><option value="system">System</option><option value="other" selected>Other</option></select></div>
        <div class="mb-2"><label class="form-label">Description *</label><textarea name="description" class="form-control form-control-sm" rows="3" required></textarea></div>
        <div class="mb-2"><label class="form-label">Justification</label><textarea name="justification" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-2"><label class="form-label">Impact assessment</label><textarea name="impact_assessment" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-2"><label class="form-label">Affected areas</label><input name="affected_areas" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label">Implementation date</label><input type="date" name="implementation_date" class="form-control form-control-sm"></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save change control</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>No.</th><th>Title</th><th>Type</th><th>Affected</th><th>Status</th><th>Impl. date</th><th>Requested by</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="8" class="text-muted p-3"><?php echo $list['ok']?'No change controls found.':'Unable to load ('.htmlspecialchars($list['error']??'API unavailable').').'; ?></td></tr>
      <?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['change_number']??''); ?></code></td>
        <td><?php echo htmlspecialchars($r['title']??''); ?></td>
        <td><?php echo htmlspecialchars($r['change_type']??''); ?></td>
        <td><?php echo htmlspecialchars($r['affected_areas']??'—'); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['implementation_date']??'—'); ?></td>
        <td><?php echo htmlspecialchars($r['requested_by_name']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if (($r['status']??'') === 'draft'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="submit"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Submit</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'submitted'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="approve"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-info">Approve</button></form><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="reject"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-warning">Reject</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'approved'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="complete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-dark">Complete</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this change control?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
