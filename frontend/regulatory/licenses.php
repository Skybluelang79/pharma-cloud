<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('regulatory');
$config = app_config(); $pageTitle = 'Regulatory - Licenses & Renewals'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        if ($workflow !== 'renew' || $id <= 0) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/regulatory/licenses/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'License renewed.'; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/regulatory/licenses/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'License deleted.'; else $error = $resp['error'] ?? 'Failed to delete license.';
    } else {
        $payload = [
            'license_number' => trim($_POST['license_number'] ?? ''),
            'license_type' => $_POST['license_type'] ?? 'other',
            'holder_name' => trim($_POST['holder_name'] ?? ''),
            'issuing_authority' => trim($_POST['issuing_authority'] ?? ''),
            'country' => trim($_POST['country'] ?? ''),
            'issue_date' => $_POST['issue_date'] ?? null,
            'expiry_date' => $_POST['expiry_date'] ?? null,
            'renewal_reminder_days' => (int)($_POST['renewal_reminder_days'] ?? 60),
            'notes' => trim($_POST['notes'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/regulatory/licenses/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'License updated successfully.'; else $error = $resp['error'] ?? 'Failed to update license.';
        } else {
            $resp = api_request('POST', '/regulatory/licenses/', $payload, $token);
            if ($resp['ok']) $message = 'License saved successfully.'; else $error = $resp['error'] ?? 'Failed to save license.';
        }
    }
}
$list = api_request('GET', '/regulatory/licenses/', null, $token); $rows = api_list($list);
$expiring = api_request('GET', '/regulatory/licenses/expiring/?days=60', null, $token); $exRows = api_list($expiring);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Drug Licenses & Renewal Tracking</h2><p class="text-muted mb-0">Manage manufacturing/import/distribution/product licenses and renewal reminders.</p></div><a class="btn btn-outline-secondary btn-sm" href="/regulatory/">Back to Regulatory</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>

  <div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New License</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">License No. *</label><input name="license_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Holder name *</label><input name="holder_name" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Type</label><select name="license_type" class="form-select form-select-sm"><option value="manufacturing">Manufacturing</option><option value="import">Import</option><option value="distribution">Distribution</option><option value="pharmacy">Pharmacy</option><option value="product">Product</option><option value="establishment">Establishment</option><option value="other" selected>Other</option></select></div>
        <div class="mb-2"><label class="form-label">Issuing authority *</label><input name="issuing_authority" class="form-control form-control-sm" placeholder="e.g. NAFDAC" required></div>
        <div class="mb-2"><label class="form-label">Country</label><input name="country" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Issue date</label><input type="date" name="issue_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Expiry date</label><input type="date" name="expiry_date" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Renewal reminder (days)</label><input type="number" name="renewal_reminder_days" class="form-control form-control-sm" value="60"></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save license</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>

    <div class="col-lg-8">
      <div class="card mb-3"><div class="card-header bg-white"><strong>Expiring / renewal due (next 60 days)</strong></div><div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>License No.</th><th>Holder</th><th>Authority</th><th>Expiry</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if(!$exRows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $expiring['ok']?'No licenses expiring soon.':'Unavailable.'; ?></td></tr><?php else: foreach($exRows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>
        <tr><td><code><?php echo htmlspecialchars($r['license_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['holder_name']??''); ?></td><td><?php echo htmlspecialchars($r['issuing_authority']??''); ?></td><td class="text-danger fw-semibold"><?php echo htmlspecialchars($r['expiry_date']??'—'); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td class="text-nowrap"><button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="renew"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Renew</button></form><form method="post" class="d-inline" onsubmit="return confirm('Delete this license?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; endif; ?>
      </tbody></table></div></div>

      <div class="card"><div class="card-header bg-white"><strong>All licenses</strong></div><div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>License No.</th><th>Type</th><th>Holder</th><th>Authority</th><th>Expiry</th><th>Status</th><th>Actions</th></tr></thead><tbody>
        <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $list['ok']?'No licenses found.':'Unable to load.'; ?></td></tr><?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>
        <tr><td><code><?php echo htmlspecialchars($r['license_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['license_type']??''); ?></td><td><?php echo htmlspecialchars($r['holder_name']??''); ?></td><td><?php echo htmlspecialchars($r['issuing_authority']??''); ?></td><td><?php echo htmlspecialchars($r['expiry_date']??'—'); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td class="text-nowrap"><button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="renew"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Renew</button></form><form method="post" class="d-inline" onsubmit="return confirm('Delete this license?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
        <?php endforeach; endif; ?>
      </tbody></table></div></div>
    </div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
