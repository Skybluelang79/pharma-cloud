<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('documents');
$config = app_config(); $pageTitle = 'DMS - Approvals'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    $payload = [
        'document' => $_POST['document'] ?? null,
        'version' => !empty($_POST['version']) ? $_POST['version'] : null,
        'role' => $_POST['role'] ?? 'approver',
        'comments' => trim($_POST['comments'] ?? ''),
    ];
    if (in_array($workflow, ['approve', 'reject'], true) && $id > 0) {
        $resp = api_request('POST', '/documents/approvals/' . $id . '/' . $workflow . '/', [], $token);
        if ($resp['ok']) $message = $workflow === 'approve' ? 'Approval signed.' : 'Approval rejected.'; else $error = $resp['error'] ?? 'Failed to update approval.';
    } elseif ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', '/documents/approvals/' . $id . '/', null, $token);
        if ($resp['ok']) $message = 'Approval deleted.'; else $error = $resp['error'] ?? 'Failed to delete approval.';
    } elseif ($action === 'update' && $id > 0) {
        $resp = api_request('PATCH', '/documents/approvals/' . $id . '/', $payload, $token);
        if ($resp['ok']) $message = 'Approval updated.'; else $error = $resp['error'] ?? 'Failed to update approval.';
    } else {
        $resp = api_request('POST', '/documents/approvals/', $payload, $token);
        if ($resp['ok']) $message = 'Approval record created.'; else $error = $resp['error'] ?? 'Failed to create approval.';
    }
}
$docs = api_request('GET', '/documents/records/', null, $token);
$versions = api_request('GET', '/documents/versions/', null, $token);
$list = api_request('GET', '/documents/approvals/', null, $token);
$docList = api_list($docs); $verList = api_list($versions); $rows = api_list($list);
$docLabels = []; $verLabels = [];
foreach ($docList as $d) { $docLabels[(string) $d['id']] = ($d['document_number'] ?? '') . ' - ' . ($d['title'] ?? ''); }
foreach ($verList as $v) { $verLabels[(string) $v['id']] = 'v' . ($v['version'] ?? ''); }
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Document Approvals & E-Signature</h2><p class="text-muted mb-0">Track review/approval workflow with enforced sign-off and document owner separation.</p></div><a class="btn btn-outline-secondary btn-sm" href="/documents/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Approval Record</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="recordId" value="">
        <input type="hidden" name="action" id="recordAction" value="create">
        <div class="mb-2"><label class="form-label">Document *</label><select name="document" class="form-select form-select-sm" required><option value="">Select document</option><?php foreach($docList as $d): ?><option value="<?php echo htmlspecialchars((string)$d['id']); ?>"><?php echo htmlspecialchars($docLabels[(string)$d['id']] ?? ''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Version</label><select name="version" class="form-select form-select-sm"><option value="">None</option><?php foreach($verList as $v): ?><option value="<?php echo htmlspecialchars((string)$v['id']); ?>"><?php echo htmlspecialchars($verLabels[(string)$v['id']] ?? ''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Role</label><select name="role" class="form-select form-select-sm"><option value="author">Author</option><option value="reviewer">Reviewer</option><option value="approver" selected>Approver</option><option value="qa">QA</option></select></div>
        <div class="mb-3"><label class="form-label">Comments</label><textarea name="comments" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-grid gap-2"><button class="btn btn-teal" type="submit">Save approval</button><button class="btn btn-outline-secondary btn-sm reset-create" type="button">New</button></div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Document</th><th>Role</th><th>Status</th><th>Meaning</th><th>Signed at</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No approvals found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $recordJson = htmlspecialchars(json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
        <tr>
          <td class="small"><?php echo htmlspecialchars($docLabels[(string)($r['document'] ?? '')] ?? ($r['document'] ?? '')); ?></td>
          <td><?php echo htmlspecialchars($r['role']??''); ?></td>
          <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
          <td class="small"><?php echo htmlspecialchars($r['signature_meaning']??'—'); ?></td>
          <td class="small"><?php echo htmlspecialchars($r['signed_at']??'—'); ?></td>
          <td class="small">
            <button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record="<?php echo $recordJson; ?>">Edit</button>
            <?php if (($r['status'] ?? '') === 'pending'): ?>
              <form method="post" class="d-inline-block"><input type="hidden" name="workflow" value="approve"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-success" type="submit">Approve</button></form>
              <form method="post" class="d-inline-block"><input type="hidden" name="workflow" value="reject"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit">Reject</button></form>
            <?php endif; ?>
            <form method="post" class="d-inline-block"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>"><?php echo csrf_field(); ?><button class="btn btn-sm btn-outline-secondary" type="submit">Delete</button></form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
