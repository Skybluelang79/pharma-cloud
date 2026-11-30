<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('regulatory');
$config = app_config(); $pageTitle = 'Regulatory - Submissions'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        $allowed = ['submit', 'approve', 'decision'];
        $labels = ['submit' => 'submitted.', 'approve' => 'approved.', 'decision' => 'updated with a decision.'];
        if ($id <= 0 || !in_array($workflow, $allowed, true)) {
            $error = 'Invalid workflow action.';
        } else {
            $data = $workflow === 'decision' ? ['decision' => $_POST['decision'] ?? ''] : [];
            $resp = api_request('POST', '/regulatory/submissions/'.$id.'/'.$workflow.'/', $data, $token);
            if ($resp['ok']) $message = 'Submission '.$labels[$workflow]; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/regulatory/submissions/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Submission deleted.'; else $error = $resp['error'] ?? 'Failed to delete submission.';
    } else {
        $payload = [
            'submission_number' => trim($_POST['submission_number'] ?? ''),
            'submission_type' => $_POST['submission_type'] ?? 'initial',
            'title' => trim($_POST['title'] ?? ''),
            'regulatory_authority' => trim($_POST['regulatory_authority'] ?? ''),
            'submission_date' => $_POST['submission_date'] ?? null,
            'due_date' => $_POST['due_date'] ?? null,
            'reference_number' => trim($_POST['reference_number'] ?? ''),
            'summary' => trim($_POST['summary'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/regulatory/submissions/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Submission updated successfully.'; else $error = $resp['error'] ?? 'Failed to update submission.';
        } else {
            $resp = api_request('POST', '/regulatory/submissions/', $payload, $token);
            if ($resp['ok']) $message = 'Submission saved successfully.'; else $error = $resp['error'] ?? 'Failed to save submission.';
        }
    }
}
$list = api_request('GET', '/regulatory/submissions/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Regulatory Submissions</h2><p class="text-muted mb-0">Manage applications, variations, renewals, amendments, and authority responses.</p></div><a class="btn btn-outline-secondary btn-sm" href="/regulatory/">Back to Regulatory</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Submission</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Submission No. *</label><input name="submission_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Title *</label><input name="title" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Type</label><select name="submission_type" class="form-select form-select-sm"><option value="initial">Initial Application</option><option value="variation">Variation</option><option value="renewal">Renewal</option><option value="amendment">Amendment</option><option value="response">Response to Query</option><option value="other">Other</option></select></div>
        <div class="mb-2"><label class="form-label">Regulatory authority *</label><input name="regulatory_authority" class="form-control form-control-sm" required></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Submitted</label><input type="date" name="submission_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Due</label><input type="date" name="due_date" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Reference number</label><input name="reference_number" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label">Summary</label><textarea name="summary" class="form-control form-control-sm" rows="3"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save submission</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Sub. No.</th><th>Title</th><th>Type</th><th>Authority</th><th>Status</th><th>Due</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No submissions found.':'Unable to load ('.htmlspecialchars($list['error']??'API unavailable').').'; ?></td></tr>
      <?php else: foreach($rows as $r): $status=$r['status']??''; $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['submission_number']??''); ?></code></td>
        <td><?php echo htmlspecialchars($r['title']??''); ?></td>
        <td><?php echo htmlspecialchars($r['submission_type']??''); ?></td>
        <td><?php echo htmlspecialchars($r['regulatory_authority']??''); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($status); ?></span></td>
        <td><?php echo htmlspecialchars($r['due_date']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if ($status === 'draft'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="submit"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Submit</button></form><?php endif; ?>
          <?php if (in_array($status, ['submitted', 'acknowledged', 'under_review'], true)): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="approve"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-info">Approve</button></form><?php endif; ?>
          <?php if (in_array($status, ['submitted', 'acknowledged', 'under_review', 'query_received'], true)): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="decision"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><select name="decision" class="form-select form-select-sm d-inline w-auto"><option value="approved">Approved</option><option value="rejected">Rejected</option><option value="withdrawn">Withdrawn</option></select><button type="submit" class="btn btn-sm btn-outline-dark">Decide</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this submission?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
