<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('distribution');
$config = app_config(); $pageTitle = 'Distribution - Purchase Orders'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'po_number' => trim($_POST['po_number'] ?? ''),
        'supplier' => $_POST['supplier'] ?? null,
        'status' => $_POST['status'] ?? 'draft',
        'order_date' => $_POST['order_date'] ?: null,
        'expected_delivery_date' => $_POST['expected_delivery_date'] ?: null,
        'total_amount' => $_POST['total_amount'] !== '' ? $_POST['total_amount'] : null,
        'currency' => trim($_POST['currency'] ?? 'USD'),
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $resp = api_request('POST', '/distribution/purchase-orders/', $payload, $token);
    if ($resp['ok']) $message = 'Purchase order created.'; else $error = $resp['error'] ?? 'Failed to create purchase order.';
}
$suppliers = api_request('GET', '/distribution/suppliers/', null, $token);
$list = api_request('GET', '/distribution/purchase-orders/', null, $token);
$supplierList = api_list($suppliers); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Purchase Orders</h2><p class="text-muted mb-0">Create and track purchase orders, expected deliveries, and status.</p></div><a class="btn btn-outline-secondary btn-sm" href="/distribution/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Purchase Order</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">PO Number *</label><input name="po_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Supplier *</label><select name="supplier" class="form-select form-select-sm" required><option value="">Select supplier</option><?php foreach($supplierList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars(($s['supplier_code']??'').' - '.($s['name']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="draft">Draft</option><option value="submitted">Submitted</option><option value="approved">Approved</option><option value="ordered">Ordered</option><option value="partially_received">Partially Received</option><option value="received">Received</option><option value="cancelled">Cancelled</option></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Order date</label><input type="date" name="order_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Expected delivery</label><input type="date" name="expected_delivery_date" class="form-control form-control-sm"></div></div>
        <div class="row g-2"><div class="col-8 mb-2"><label class="form-label">Total amount</label><input type="number" step="0.01" name="total_amount" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Currency</label><input name="currency" class="form-control form-control-sm" value="USD"></div></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Create PO</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>PO No.</th><th>Supplier</th><th>Status</th><th>Order date</th><th>Expected</th><th>Total</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No purchase orders found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['po_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['supplier_name']??(string)($r['supplier']??'')); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['order_date']??'—'); ?></td><td><?php echo htmlspecialchars($r['expected_delivery_date']??'—'); ?></td>
        <td><?php echo ($r['total_amount']??'')!==''?htmlspecialchars(($r['currency']??'').' '.(string)$r['total_amount']):'—'; ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

