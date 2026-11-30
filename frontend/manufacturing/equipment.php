<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('manufacturing');
$config = app_config(); $pageTitle = 'Manufacturing - Equipment'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/manufacturing/equipment/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Equipment deleted.'; else $error = $resp['error'] ?? 'Failed to delete equipment.';
    } else {
        $payload = [
            'equipment_code' => trim($_POST['equipment_code'] ?? ''),
            'name' => trim($_POST['name'] ?? ''),
            'equipment_type' => trim($_POST['equipment_type'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'status' => $_POST['status'] ?? 'available',
            'last_maintenance_date' => $_POST['last_maintenance_date'] ?? null,
            'next_maintenance_date' => $_POST['next_maintenance_date'] ?? null,
            'calibration_due_date' => $_POST['calibration_due_date'] ?? null,
            'notes' => trim($_POST['notes'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/manufacturing/equipment/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Equipment updated.'; else $error = $resp['error'] ?? 'Failed to update equipment.';
        } else {
            $resp = api_request('POST', '/manufacturing/equipment/', $payload, $token);
            if ($resp['ok']) $message = 'Equipment registered.'; else $error = $resp['error'] ?? 'Failed to create equipment.';
        }
    }
}
$list = api_request('GET', '/manufacturing/equipment/', null, $token); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Equipment Management</h2><p class="text-muted mb-0">Track production equipment, maintenance, and calibration schedules.</p></div><a class="btn btn-outline-secondary btn-sm" href="/manufacturing/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Equipment</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Code *</label><input name="equipment_code" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Name *</label><input name="name" class="form-control form-control-sm" required></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Type</label><input name="equipment_type" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="available">Available</option><option value="in_use">In Use</option><option value="maintenance">Maintenance</option><option value="out_of_service">Out of Service</option></select></div></div>
        <div class="mb-2"><label class="form-label">Location</label><input name="location" class="form-control form-control-sm"></div>
        <div class="row g-2"><div class="col-4 mb-2"><label class="form-label">Last maint.</label><input type="date" name="last_maintenance_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Next maint.</label><input type="date" name="next_maintenance_date" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Calibration</label><input type="date" name="calibration_due_date" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save equipment</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Code</th><th>Name</th><th>Type</th><th>Location</th><th>Status</th><th>Next maint.</th><th>Calibration</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="8" class="text-muted p-3"><?php echo $list['ok']?'No equipment found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['equipment_code']??''); ?></code></td><td><?php echo htmlspecialchars($r['name']??''); ?></td>
        <td><?php echo htmlspecialchars($r['equipment_type']??'—'); ?></td><td><?php echo htmlspecialchars($r['location']??'—'); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['next_maintenance_date']??'—'); ?></td><td><?php echo htmlspecialchars($r['calibration_due_date']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this equipment?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
