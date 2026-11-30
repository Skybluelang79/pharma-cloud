<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('documents');
$config = app_config(); $pageTitle = 'DMS - Documents'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    $payload = [
        'document_number' => trim($_POST['document_number'] ?? ''),
        'title' => trim($_POST['title'] ?? ''),
        'document_type' => $_POST['document_type'] ?? 'other',
        'department' => trim($_POST['department'] ?? ''),
        'current_version' => trim($_POST['current_version'] ?? '1.0'),
        'effective_date' => !empty($_POST['effective_date']) ? $_POST['effective_date'] : null,
        'review_due_date' => !empty($_POST['review_due_date']) ? $_POST['review_due_date'] : null,
        'expiry_date' => !empty($_POST['expiry_date']) ? $_POST['expiry_date'] : null,
        'description' => trim($_POST['description'] ?? ''),
    ];
    if ($workflow === 'effective' && $id > 0) {
        $resp = api_request('POST', '/documents/records/' . $id . '/effective/', [], $token);
        if ($resp['ok']) $message = 'Document is now effective.'; else $error = $resp['error'] ?? 'Failed to make document effective.';
    } elseif ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', '/documents/records/' . $id . '/', null, $token);
        if ($resp['ok']) $message = 'Document deleted.'; else $error = $resp['error'] ?? 'Failed to delete document.';
    } elseif ($action === 'update' && $id > 0) {
        $resp = api_request('PATCH', '/documents/records/' . $id . '/', $payload, $token);
        if ($resp['ok']) $message = 'Document updated.'; else $error = $resp['error'] ?? 'Failed to update document.';
    } else {
        $resp = api_request('POST', '/documents/records/', $payload, $token);
        if ($resp['ok']) $message = 'Document created.'; else $error = $resp['error'] ?? 'Failed to create document.';
    }
}
$list = api_request('GET', '/documents/records/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Document Register</h2><p class="text-muted mb-0">Manage SOPs, policies, protocols, and controlled documents with lifecycle status.</p></div><a class="btn btn-outline-secondary btn-sm" href="/documents/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Document</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="recordId" value="">
        <input type="hidden" name="action" id="recordAction" value="create">
        <div class="mb-2"><label class="form-label">Document No. *</label><input name="document_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Title *</label><input name="title" class="form-control form-control-sm" required></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Type</label><select name="document_type" class="form-select form-select-sm"><option value="sop">SOP</option><option value="policy">Policy</option><option value="protocol">Protocol</option><option value="report">Report</option><option value="form">Form</option><option value="manual">Manual</option><option value="specification">Specification</option><option value="other" selected>Other</option></select></div>
          <div class="col-6 mb-2"><label class="form-label">Department</label><input name="department" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Current version</label><input name="current_version" class="form-control form-control-sm" value="1.0"></div>
        <div class="row g-2"><div class="col-4 mb-2"><label class="form-label">Effective</label><input type="date" name="effective_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Review due</label><input type="date" name="review_due_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Expiry</label><input type="date" name="expiry_date" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-grid gap-2"><button class="btn btn-teal" type="submit">Create document</button><button class="btn btn-outline-secondary btn-sm reset-create" type="button">New</button></div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Doc No.</th><th>Title</th><th>Type</th><th>Version</th><th>Status</th><th>Review due</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No documents found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $recordJson = htmlspecialchars(json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
        <tr>
          <td><code><?php echo htmlspecialchars($r['document_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['title']??''); ?></td>
          <td><?php echo htmlspecialchars($r['document_type']??''); ?></td><td><?php echo htmlspecialchars($r['current_version']??''); ?></td>
          <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
          <td><?php echo htmlspecialchars($r['review_due_date']??'—'); ?></td>
          <td class="small">
            <button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record="<?php echo $recordJson; ?>">Edit</button>
            <?php if (($r['status'] ?? '') !== 'effective'): ?><form method="post" class="d-inline-block"><input type="hidden" name="workflow" value="effective"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-success" type="submit">Make effective</button></form><?php endif; ?>
            <form method="post" class="d-inline-block"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
