<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('documents');
$config = app_config(); $pageTitle = 'DMS - Versions'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $payload = [
        'document' => $_POST['document'] ?? null,
        'version' => trim($_POST['version'] ?? ''),
        'change_summary' => trim($_POST['change_summary'] ?? ''),
        'file_reference' => trim($_POST['file_reference'] ?? ''),
    ];
    if ($action === 'upload' && $id > 0) {
        $resp = api_upload('/documents/versions/' . $id . '/upload/', 'file');
        if ($resp['ok']) $message = 'File uploaded.'; else $error = $resp['error'] ?? 'Failed to upload file.';
    } elseif ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', '/documents/versions/' . $id . '/', null, $token);
        if ($resp['ok']) $message = 'Version deleted.'; else $error = $resp['error'] ?? 'Failed to delete version.';
    } elseif ($action === 'update' && $id > 0) {
        $resp = api_request('PATCH', '/documents/versions/' . $id . '/', $payload, $token);
        if ($resp['ok']) $message = 'Version updated.'; else $error = $resp['error'] ?? 'Failed to update version.';
    } else {
        $resp = api_request('POST', '/documents/versions/', $payload, $token);
        if ($resp['ok']) $message = 'Version added.'; else $error = $resp['error'] ?? 'Failed to add version.';
    }
}
$docs = api_request('GET', '/documents/records/', null, $token);
$list = api_request('GET', '/documents/versions/', null, $token);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Document Versions</h2><p class="text-muted mb-0">Maintain version history, change summaries, and controlled file uploads.</p></div><a class="btn btn-outline-secondary btn-sm" href="/documents/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Version</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="recordId" value="">
        <input type="hidden" name="action" id="recordAction" value="create">
        <div class="mb-2"><label class="form-label">Document *</label><select name="document" class="form-select form-select-sm" required><option value="">Select document</option><?php foreach($docList as $d): ?><option value="<?php echo htmlspecialchars((string)$d['id']); ?>"><?php echo htmlspecialchars($docLabels[(string)$d['id']] ?? ''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Version *</label><input name="version" class="form-control form-control-sm" placeholder="e.g. 1.1" required></div>
        <div class="mb-2"><label class="form-label">File reference (path/key/URL)</label><input name="file_reference" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label">Change summary</label><textarea name="change_summary" class="form-control form-control-sm" rows="3"></textarea></div>
        <div class="d-grid gap-2"><button class="btn btn-teal" type="submit">Add version</button><button class="btn btn-outline-secondary btn-sm reset-create" type="button">New</button></div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Document</th><th>Version</th><th>File</th><th>Summary</th><th>Created</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No versions found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $recordJson = htmlspecialchars(json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT), ENT_QUOTES, 'UTF-8'); ?>
        <tr>
          <td class="small"><?php echo htmlspecialchars($docLabels[(string)($r['document'] ?? '')] ?? ($r['document'] ?? '')); ?></td>
          <td><code><?php echo htmlspecialchars($r['version']??''); ?></code></td>
          <td class="small">
            <?php echo htmlspecialchars($r['file']??'—'); ?>
            <?php if (!empty($r['file'])): ?><a class="d-block" href="/documents/download.php?id=<?php echo (int)($r['id'] ?? 0); ?>">Download</a><?php endif; ?>
          </td>
          <td class="small"><?php echo htmlspecialchars($r['change_summary']??'—'); ?></td>
          <td class="small"><?php echo htmlspecialchars($r['created_at']??'—'); ?></td>
          <td class="small">
            <button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record="<?php echo $recordJson; ?>">Edit</button>
            <form method="post" enctype="multipart/form-data" class="d-inline-block mt-1">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="upload"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>">
              <input type="file" name="file" class="form-control form-control-sm" required>
              <button class="btn btn-sm btn-outline-teal mt-1" type="submit">Upload</button>
            </form>
            <form method="post" class="d-inline-block">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id'] ?? 0); ?>">
              <button class="btn btn-sm btn-outline-danger mt-1" type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
