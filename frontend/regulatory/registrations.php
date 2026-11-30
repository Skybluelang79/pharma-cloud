<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('regulatory');
$config = app_config(); $pageTitle = 'Regulatory - Product Registrations'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        if ($workflow !== 'approve' || $id <= 0) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/regulatory/registrations/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'Registration approved.'; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/regulatory/registrations/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Registration deleted.'; else $error = $resp['error'] ?? 'Failed to delete registration.';
    } else {
        $payload = [
            'registration_number' => trim($_POST['registration_number'] ?? ''),
            'product_name' => trim($_POST['product_name'] ?? ''),
            'regulatory_authority' => trim($_POST['regulatory_authority'] ?? ''),
            'country' => trim($_POST['country'] ?? ''),
            'application_date' => $_POST['application_date'] ?? null,
            'expiry_date' => $_POST['expiry_date'] ?? null,
            'dossier_reference' => trim($_POST['dossier_reference'] ?? ''),
            'notes' => trim($_POST['notes'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/regulatory/registrations/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Registration updated successfully.'; else $error = $resp['error'] ?? 'Failed to update registration.';
        } else {
            $resp = api_request('POST', '/regulatory/registrations/', $payload, $token);
            if ($resp['ok']) $message = 'Product registration saved successfully.'; else $error = $resp['error'] ?? 'Failed to save registration.';
        }
    }
}
$list = api_request('GET', '/regulatory/registrations/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Product Registrations</h2><p class="text-muted mb-0">Track product registrations with authorities (e.g. NAFDAC, FDA, EMA), approvals, and expiry.</p></div><a class="btn btn-outline-secondary btn-sm" href="/regulatory/">Back to Regulatory</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Registration</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Registration No. *</label><input name="registration_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Product name *</label><input name="product_name" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Regulatory authority *</label><input name="regulatory_authority" class="form-control form-control-sm" placeholder="e.g. NAFDAC" required></div>
        <div class="mb-2"><label class="form-label">Country</label><input name="country" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Application</label><input type="date" name="application_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Expiry</label><input type="date" name="expiry_date" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Dossier reference</label><input name="dossier_reference" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save registration</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Reg. No.</th><th>Product</th><th>Authority</th><th>Country</th><th>Status</th><th>Expiry</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No registrations found.':'Unable to load ('.htmlspecialchars($list['error']??'API unavailable').').'; ?></td></tr>
      <?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['registration_number']??''); ?></code></td>
        <td><?php echo htmlspecialchars($r['product_name']??''); ?></td>
        <td><?php echo htmlspecialchars($r['regulatory_authority']??''); ?></td>
        <td><?php echo htmlspecialchars($r['country']??'—'); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['expiry_date']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if (in_array(($r['status']??''), ['submitted', 'under_review'], true)): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="approve"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Approve</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this registration?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
