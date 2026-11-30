<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('distribution');
$config = app_config(); $pageTitle = 'Distribution - Shipments'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'shipment_number' => trim($_POST['shipment_number'] ?? ''),
        'purchase_order' => $_POST['purchase_order'] ?: null,
        'supplier' => $_POST['supplier'] ?: null,
        'origin' => trim($_POST['origin'] ?? ''),
        'destination' => trim($_POST['destination'] ?? ''),
        'carrier' => trim($_POST['carrier'] ?? ''),
        'tracking_number' => trim($_POST['tracking_number'] ?? ''),
        'status' => $_POST['status'] ?? 'planned',
        'requires_cold_chain' => isset($_POST['requires_cold_chain']),
        'dispatched_at' => $_POST['dispatched_at'] ?: null,
        'expected_delivery_at' => $_POST['expected_delivery_at'] ?: null,
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $resp = api_request('POST', '/distribution/shipments/', $payload, $token);
    if ($resp['ok']) $message = 'Shipment created.'; else $error = $resp['error'] ?? 'Failed to create shipment.';
}
$pos = api_request('GET', '/distribution/purchase-orders/', null, $token);
$suppliers = api_request('GET', '/distribution/suppliers/', null, $token);
$list = api_request('GET', '/distribution/shipments/', null, $token);
$poList = api_list($pos); $supplierList = api_list($suppliers); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Shipments</h2><p class="text-muted mb-0">Track logistics, carriers, cold-chain requirements, and delivery status.</p></div><a class="btn btn-outline-secondary btn-sm" href="/distribution/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Shipment</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Shipment No. *</label><input name="shipment_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Purchase Order</label><select name="purchase_order" class="form-select form-select-sm"><option value="">None</option><?php foreach($poList as $p): ?><option value="<?php echo htmlspecialchars((string)$p['id']); ?>"><?php echo htmlspecialchars($p['po_number']??''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Supplier</label><select name="supplier" class="form-select form-select-sm"><option value="">None</option><?php foreach($supplierList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars($s['name']??''); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Origin</label><input name="origin" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Destination</label><input name="destination" class="form-control form-control-sm"></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Carrier</label><input name="carrier" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Tracking No.</label><input name="tracking_number" class="form-control form-control-sm"></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="planned">Planned</option><option value="dispatched">Dispatched</option><option value="in_transit">In Transit</option><option value="delivered">Delivered</option><option value="delayed">Delayed</option><option value="returned">Returned</option><option value="cancelled">Cancelled</option></select></div>
        <div class="col-6 mb-2 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" name="requires_cold_chain" id="cc"><label class="form-check-label" for="cc">Cold chain</label></div></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Dispatched at</label><input type="datetime-local" name="dispatched_at" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Expected delivery</label><input type="datetime-local" name="expected_delivery_at" class="form-control form-control-sm"></div></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Create shipment</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Shipment</th><th>PO/Supplier</th><th>Route</th><th>Carrier</th><th>Status</th><th>Cold chain</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No shipments found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['shipment_number']??''); ?></code><div class="small text-muted"><?php echo htmlspecialchars($r['tracking_number']??''); ?></div></td>
        <td><div><?php echo htmlspecialchars($r['po_number']??'—'); ?></div><div class="small text-muted"><?php echo htmlspecialchars($r['supplier_name']??''); ?></div></td>
        <td class="small"><?php echo htmlspecialchars(($r['origin']??'').' → '.($r['destination']??'')); ?></td>
        <td><?php echo htmlspecialchars($r['carrier']??'—'); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo !empty($r['requires_cold_chain'])?'<span class="badge text-bg-info">Yes</span>':'—'; ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

