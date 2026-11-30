<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('inventory');
$config = app_config(); $pageTitle = 'Inventory - Warehouses'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $path = '/inventory/warehouses/' . ($id > 0 ? $id . '/' : '');
    if ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', $path);
        if ($resp['ok']) { $message = 'Warehouse deleted.'; } else { $error = $resp['error'] ?? 'Failed to delete warehouse.'; }
    } else {
        $payload = [
            'name' => trim($_POST['name'] ?? ''),
            'code' => trim($_POST['code'] ?? ''),
            'location' => trim($_POST['location'] ?? ''),
            'is_cold_storage' => isset($_POST['is_cold_storage']),
            'is_active' => isset($_POST['is_active']),
        ];
        if ($action === 'update' && $id > 0) {
            $resp = api_request('PATCH', $path, $payload, $token);
            if ($resp['ok']) { $message = 'Warehouse updated.'; }
        } else {
            $resp = api_request('POST', $path, $payload, $token);
            if ($resp['ok']) { $message = 'Warehouse created successfully.'; }
        }
        if (!$resp['ok']) { $error = $resp['error'] ?? 'Failed to save warehouse.'; }
    }
}
$warehouses = api_request('GET', '/inventory/warehouses/', null, $token);
$rows = api_list($warehouses);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Warehouse & Stock Locations</h2><p class="text-muted mb-0">Manage warehouses, cold storage, and stock locations.</p></div><a class="btn btn-outline-secondary btn-sm" href="/inventory/">Back to Inventory</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>Add Warehouse</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="recordId" value="">
        <input type="hidden" name="action" id="recordAction" value="create">
        <button type="button" class="btn btn-sm btn-outline-secondary mb-2 reset-create">New warehouse</button>
        <div class="mb-2"><label class="form-label">Name *</label><input name="name" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Code *</label><input name="code" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Location</label><input name="location" class="form-control form-control-sm"></div>
        <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="is_cold_storage" id="cold"><label class="form-check-label" for="cold">Cold storage</label></div>
        <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="active" checked><label class="form-check-label" for="active">Active</label></div>
        <button class="btn btn-teal w-100" type="submit">Create warehouse</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Name</th><th>Code</th><th>Location</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $warehouses['ok'] ? 'No warehouses found.' : 'Unable to load warehouses ('.htmlspecialchars($warehouses['error'] ?? 'API unavailable').').'; ?></td></tr>
      <?php else: foreach ($rows as $w): ?>
        <tr><td class="fw-semibold"><?php echo htmlspecialchars($w['name'] ?? ''); ?></td><td><code><?php echo htmlspecialchars($w['code'] ?? ''); ?></code></td><td><?php echo htmlspecialchars($w['location'] ?? '-'); ?></td>
        <td><?php echo !empty($w['is_cold_storage']) ? '<span class="badge text-bg-info">Cold storage</span>' : 'Ambient'; ?></td>
        <td><?php echo (isset($w['is_active']) && !$w['is_active']) ? '<span class="badge text-bg-secondary">Inactive</span>' : '<span class="badge text-bg-success">Active</span>'; ?></td>
        <td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record='<?php echo htmlspecialchars(json_encode($w, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>'>Edit</button><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($w['id'] ?? '')); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
      <?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script></body></html>

