<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('inventory');
$config = app_config(); $pageTitle = 'Inventory - Batches & Lots'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $path = '/inventory/batches/' . ($id > 0 ? $id . '/' : '');
    if ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', $path);
        if ($resp['ok']) { $message = 'Batch/lot deleted.'; } else { $error = $resp['error'] ?? 'Failed to delete batch.'; }
    } else {
        $payload = [
            'product' => $_POST['product'] ?? null,
            'warehouse' => $_POST['warehouse'] ?? null,
            'batch_number' => trim($_POST['batch_number'] ?? ''),
            'lot_number' => trim($_POST['lot_number'] ?? ''),
            'manufacture_date' => ($_POST['manufacture_date'] ?? '') ?: null,
            'expiry_date' => ($_POST['expiry_date'] ?? '') ?: null,
            'quantity_on_hand' => $_POST['quantity_on_hand'] ?? 0,
            'unit_cost' => ($_POST['unit_cost'] ?? '') !== '' ? $_POST['unit_cost'] : null,
            'status' => $_POST['status'] ?? 'quarantine',
        ];
        if ($action === 'update' && $id > 0) {
            $resp = api_request('PATCH', $path, $payload, $token);
            if ($resp['ok']) { $message = 'Batch/lot updated.'; }
        } else {
            $resp = api_request('POST', $path, $payload, $token);
            if ($resp['ok']) { $message = 'Batch/lot created successfully.'; }
        }
        if (!$resp['ok']) { $error = $resp['error'] ?? 'Failed to save batch.'; }
    }
}
$products = api_request('GET', '/inventory/products/', null, $token);
$warehouses = api_request('GET', '/inventory/warehouses/', null, $token);
$batches = api_request('GET', '/inventory/batches/', null, $token);
$expiring = api_request('GET', '/inventory/batches/expiring/?days=30', null, $token);
$fefo = api_request('GET', '/inventory/batches/fefo/', null, $token);
$prodList = api_list($products); $whList = api_list($warehouses); $batchRows = api_list($batches);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Batch & Lot Tracking / Expiry / FEFO</h2><p class="text-muted mb-0">Track batches, expiry dates, and FEFO (First Expired, First Out) picking priority.</p></div><a class="btn btn-outline-secondary btn-sm" href="/inventory/">Back to Inventory</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>

  <div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>Add Batch/Lot</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="id" id="recordId" value="">
        <input type="hidden" name="action" id="recordAction" value="create">
        <button type="button" class="btn btn-sm btn-outline-secondary mb-2 reset-create">New batch</button>
        <div class="mb-2"><label class="form-label">Product *</label><select name="product" class="form-select form-select-sm" required><option value="">Select product</option><?php foreach($prodList as $p): ?><option value="<?php echo htmlspecialchars((string)$p['id']); ?>"><?php echo htmlspecialchars(($p['name']??'').' ('.($p['sku']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Warehouse *</label><select name="warehouse" class="form-select form-select-sm" required><option value="">Select warehouse</option><?php foreach($whList as $w): ?><option value="<?php echo htmlspecialchars((string)$w['id']); ?>"><?php echo htmlspecialchars(($w['name']??'').' ('.($w['code']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Batch no. *</label><input name="batch_number" class="form-control form-control-sm" required></div><div class="col-6 mb-2"><label class="form-label">Lot no.</label><input name="lot_number" class="form-control form-control-sm"></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Manufacture date</label><input type="date" name="manufacture_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Expiry date *</label><input type="date" name="expiry_date" class="form-control form-control-sm" required></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Qty on hand</label><input type="number" step="0.01" name="quantity_on_hand" class="form-control form-control-sm" value="0"></div><div class="col-6 mb-2"><label class="form-label">Unit cost</label><input type="number" step="0.01" name="unit_cost" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="quarantine">Quarantine</option><option value="released">Released</option><option value="expired">Expired</option><option value="recalled">Recalled</option><option value="depleted">Depleted</option></select></div>
        <button class="btn btn-teal w-100" type="submit">Create batch</button>
      </form>
    </div></div></div>

    <div class="col-lg-8">
      <div class="card mb-3"><div class="card-header bg-white"><strong>Expiring soon (30 days)</strong></div><div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>Product</th><th>Batch/Lot</th><th>Expiry</th><th>Qty</th><th>Status</th></tr></thead><tbody>
        <?php $ex = api_list($expiring); if (!$ex): ?><tr><td colspan="5" class="text-muted p-3"><?php echo $expiring['ok']?'None.':'Unavailable.'; ?></td></tr><?php else: foreach($ex as $b): ?>
        <tr><td><?php echo htmlspecialchars($b['product_name']??(string)($b['product']??'')); ?></td><td><code><?php echo htmlspecialchars(($b['batch_number']??'').(($b['lot_number']??'')?' / '.$b['lot_number']:'')); ?></code></td><td class="text-danger fw-semibold"><?php echo htmlspecialchars($b['expiry_date']??''); ?></td><td><?php echo htmlspecialchars((string)($b['quantity_on_hand']??'')); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($b['status']??''); ?></span></td></tr>
        <?php endforeach; endif; ?>
      </tbody></table></div></div>

      <div class="card"><div class="card-header bg-white"><strong>FEFO picking order</strong> <span class="small text-muted ms-2">(released, in-stock, earliest expiry first)</span></div><div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>#</th><th>Product</th><th>Batch</th><th>Warehouse</th><th>Expiry</th><th>Qty</th></tr></thead><tbody>
        <?php $ff = api_list($fefo); $i=1; if (!$ff): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $fefo['ok']?'None available.':'Unavailable.'; ?></td></tr><?php else: foreach($ff as $b): ?>
        <tr><td><?php echo $i++; ?></td><td><?php echo htmlspecialchars($b['product_name']??(string)($b['product']??'')); ?></td><td><code><?php echo htmlspecialchars($b['batch_number']??''); ?></code></td><td><?php echo htmlspecialchars($b['warehouse_name']??(string)($b['warehouse']??'')); ?></td><td><?php echo htmlspecialchars($b['expiry_date']??''); ?></td><td><?php echo htmlspecialchars((string)($b['quantity_on_hand']??'')); ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody></table></div></div>
    </div>
  </div>

  <div class="card"><div class="card-header bg-white"><strong>All batches</strong></div><div class="table-responsive"><table class="table table-sm mb-0 align-middle"><thead><tr><th>Product</th><th>Batch</th><th>Lot</th><th>Warehouse</th><th>Expiry</th><th>Qty</th><th>Status</th><th>Actions</th></tr></thead><tbody>
    <?php if (!$batchRows): ?><tr><td colspan="8" class="text-muted p-3"><?php echo $batches['ok']?'No batches found.':'Unable to load batches.'; ?></td></tr><?php else: foreach($batchRows as $b): ?>
    <tr><td><?php echo htmlspecialchars($b['product_name']??(string)($b['product']??'')); ?></td><td><code><?php echo htmlspecialchars($b['batch_number']??''); ?></code></td><td><?php echo htmlspecialchars($b['lot_number']??'-'); ?></td><td><?php echo htmlspecialchars($b['warehouse_name']??(string)($b['warehouse']??'')); ?></td><td><?php echo htmlspecialchars($b['expiry_date']??''); ?></td><td><?php echo htmlspecialchars((string)($b['quantity_on_hand']??'')); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($b['status']??''); ?></span></td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record='<?php echo htmlspecialchars(json_encode($b, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>'>Edit</button><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($b['id']??'')); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
    <?php endforeach; endif; ?>
  </tbody></table></div></div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script></body></html>

