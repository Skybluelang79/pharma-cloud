<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('quality');
$config = app_config(); $pageTitle = 'QMS - Inspections'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        if ($workflow !== 'complete' || $id <= 0) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/quality/inspections/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'Inspection completed.'; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/quality/inspections/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Inspection deleted.'; else $error = $resp['error'] ?? 'Failed to delete inspection.';
    } else {
        $payload = [
            'inspection_number' => trim($_POST['inspection_number'] ?? ''),
            'title' => trim($_POST['title'] ?? ''),
            'inspection_type' => $_POST['inspection_type'] ?? 'routine',
            'checklist' => trim($_POST['checklist'] ?? ''),
            'findings' => trim($_POST['findings'] ?? ''),
            'inspection_date' => $_POST['inspection_date'] ?? null,
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/quality/inspections/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Inspection updated successfully.'; else $error = $resp['error'] ?? 'Failed to update inspection.';
        } else {
            $resp = api_request('POST', '/quality/inspections/', $payload, $token);
            if ($resp['ok']) $message = 'Inspection recorded successfully.'; else $error = $resp['error'] ?? 'Failed to create inspection.';
        }
    }
}
$list = api_request('GET', '/quality/inspections/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Quality Inspections</h2><p class="text-muted mb-0">Incoming, in-process, final, and supplier inspections with findings and results.</p></div><a class="btn btn-outline-secondary btn-sm" href="/quality/">Back to QMS</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Inspection</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Inspection No. *</label><input name="inspection_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Title *</label><input name="title" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Type</label><select name="inspection_type" class="form-select form-select-sm"><option value="incoming">Incoming</option><option value="in_process">In-Process</option><option value="final">Final</option><option value="supplier">Supplier</option><option value="routine" selected>Routine</option></select></div>
        <div class="mb-2"><label class="form-label">Inspection date</label><input type="date" name="inspection_date" class="form-control form-control-sm"></div>
        <div class="mb-2"><label class="form-label">Checklist / criteria</label><textarea name="checklist" class="form-control form-control-sm" rows="3"></textarea></div>
        <div class="mb-3"><label class="form-label">Findings</label><textarea name="findings" class="form-control form-control-sm" rows="3"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save inspection</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>No.</th><th>Title</th><th>Type</th><th>Result</th><th>Date</th><th>Inspector</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No inspections found.':'Unable to load ('.htmlspecialchars($list['error']??'API unavailable').').'; ?></td></tr>
      <?php else: foreach($rows as $r): $res=$r['result']??''; $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['inspection_number']??''); ?></code></td>
        <td><?php echo htmlspecialchars($r['title']??''); ?></td>
        <td><?php echo htmlspecialchars($r['inspection_type']??''); ?></td>
        <td><span class="badge <?php echo $res==='pass'?'text-bg-success':($res==='fail'?'text-bg-danger':($res==='conditional'?'text-bg-warning':'text-bg-secondary')); ?>"><?php echo htmlspecialchars($res); ?></span></td>
        <td><?php echo htmlspecialchars($r['inspection_date']??'—'); ?></td>
        <td><?php echo htmlspecialchars($r['inspector_name']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if ($res === 'pending'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="complete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Complete</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this inspection?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
