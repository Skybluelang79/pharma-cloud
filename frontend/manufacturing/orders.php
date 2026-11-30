<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('manufacturing');
$config = app_config(); $pageTitle = 'Manufacturing - Production Orders'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        $allowed = ['start', 'complete'];
        $labels = ['start' => 'started.', 'complete' => 'completed.'];
        if ($id <= 0 || !in_array($workflow, $allowed, true)) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/manufacturing/orders/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'Production order '.$labels[$workflow]; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/manufacturing/orders/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'Production order deleted.'; else $error = $resp['error'] ?? 'Failed to delete order.';
    } else {
        $payload = [
            'order_number' => trim($_POST['order_number'] ?? ''),
            'product' => $_POST['product'] ?? null,
            'bom' => $_POST['bom'] ?? null,
            'planned_quantity' => $_POST['planned_quantity'] ?? 0,
            'produced_quantity' => $_POST['produced_quantity'] ?? 0,
            'unit' => trim($_POST['unit'] ?? 'units'),
            'priority' => $_POST['priority'] ?? 'medium',
            'planned_start_date' => $_POST['planned_start_date'] ?? null,
            'planned_end_date' => $_POST['planned_end_date'] ?? null,
            'notes' => trim($_POST['notes'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/manufacturing/orders/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'Production order updated.'; else $error = $resp['error'] ?? 'Failed to update order.';
        } else {
            $resp = api_request('POST', '/manufacturing/orders/', $payload, $token);
            if ($resp['ok']) $message = 'Production order created.'; else $error = $resp['error'] ?? 'Failed to create order.';
        }
    }
}
$products = api_request('GET', '/inventory/products/', null, $token);
$boms = api_request('GET', '/manufacturing/boms/', null, $token);
$orders = api_request('GET', '/manufacturing/orders/', null, $token);
$prodList = api_list($products); $bomList = api_list($boms); $rows = api_list($orders);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Production Orders</h2><p class="text-muted mb-0">Plan and track manufacturing orders, quantities, and schedules.</p></div><a class="btn btn-outline-secondary btn-sm" href="/manufacturing/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Production Order</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">Order No. *</label><input name="order_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Product *</label><select name="product" class="form-select form-select-sm" required><option value="">Select product</option><?php foreach($prodList as $p): ?><option value="<?php echo htmlspecialchars((string)$p['id']); ?>"><?php echo htmlspecialchars(($p['name']??'').' ('.($p['sku']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">BOM</label><select name="bom" class="form-select form-select-sm"><option value="">None</option><?php foreach($bomList as $b): ?><option value="<?php echo htmlspecialchars((string)$b['id']); ?>"><?php echo htmlspecialchars(($b['bom_number']??'').' - '.($b['product_name']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-4 mb-2"><label class="form-label">Planned qty *</label><input type="number" step="0.01" name="planned_quantity" class="form-control form-control-sm" required></div><div class="col-4 mb-2"><label class="form-label">Produced</label><input type="number" step="0.01" name="produced_quantity" class="form-control form-control-sm" value="0"></div><div class="col-4 mb-2"><label class="form-label">Unit</label><input name="unit" class="form-control form-control-sm" value="units"></div></div>
        <div class="mb-2"><label class="form-label">Priority</label><select name="priority" class="form-select form-select-sm"><option value="low">Low</option><option value="medium" selected>Medium</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Planned start</label><input type="date" name="planned_start_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Planned end</label><input type="date" name="planned_end_date" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Create order</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Order</th><th>Product</th><th>BOM</th><th>Qty</th><th>Priority</th><th>Status</th><th>Schedule</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="8" class="text-muted p-3"><?php echo $orders['ok']?'No orders found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['order_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td><td><?php echo htmlspecialchars($r['bom_number']??'—'); ?></td>
        <td><?php echo htmlspecialchars(($r['produced_quantity']??'0').' / '.($r['planned_quantity']??'').' '.($r['unit']??'')); ?></td>
        <td><?php echo htmlspecialchars($r['priority']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td class="small"><?php echo htmlspecialchars(($r['planned_start_date']??'—').' → '.($r['planned_end_date']??'—')); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if (in_array(($r['status']??''), ['planned', 'released'], true)): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="start"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Start</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'in_progress'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="complete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-dark">Complete</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this order?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
