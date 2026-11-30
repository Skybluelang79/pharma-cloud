<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('inventory');
$config = app_config(); $pageTitle = 'Inventory - Stock Movements'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'batch' => $_POST['batch'] ?? null,
        'movement_type' => $_POST['movement_type'] ?? 'receipt',
        'quantity' => $_POST['quantity'] ?? 0,
        'from_warehouse' => $_POST['from_warehouse'] ?: null,
        'to_warehouse' => $_POST['to_warehouse'] ?: null,
        'reference' => trim($_POST['reference'] ?? ''),
        'reason' => trim($_POST['reason'] ?? ''),
    ];
    $resp = api_request('POST', '/inventory/movements/', $payload, $token);
    if ($resp['ok']) $message = 'Stock movement recorded. Batch quantity updated by backend rules.'; else $error = $resp['error'] ?? 'Failed to record movement.';
}
$batches = api_request('GET', '/inventory/batches/', null, $token);
$warehouses = api_request('GET', '/inventory/warehouses/', null, $token);
$movements = api_request('GET', '/inventory/movements/', null, $token);
$batchList = api_list($batches); $whList = api_list($warehouses); $rows = api_list($movements);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Stock Transfers & Adjustments</h2><p class="text-muted mb-0">Record receipts, issues, transfers, adjustments, returns, and disposals with traceability.</p></div><a class="btn btn-outline-secondary btn-sm" href="/inventory/">Back to Inventory</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>Record Movement</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Batch *</label><select name="batch" class="form-select form-select-sm" required><option value="">Select batch</option><?php foreach($batchList as $b): ?><option value="<?php echo htmlspecialchars((string)$b['id']); ?>"><?php echo htmlspecialchars(($b['product_name']??'Product').' - '.($b['batch_number']??'').' (exp '.($b['expiry_date']??'').', qty '.($b['quantity_on_hand']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Movement type *</label><select name="movement_type" class="form-select form-select-sm" required>
          <option value="receipt">Receipt</option><option value="issue">Issue (FEFO recommended)</option><option value="transfer_out">Transfer Out</option><option value="transfer_in">Transfer In</option><option value="adjustment">Adjustment (+)</option><option value="return">Return</option><option value="disposal">Disposal</option>
        </select></div>
        <div class="mb-2"><label class="form-label">Quantity *</label><input type="number" step="0.01" min="0" name="quantity" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">From warehouse</label><select name="from_warehouse" class="form-select form-select-sm"><option value="">-</option><?php foreach($whList as $w): ?><option value="<?php echo htmlspecialchars((string)$w['id']); ?>"><?php echo htmlspecialchars(($w['name']??'').' ('.($w['code']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">To warehouse</label><select name="to_warehouse" class="form-select form-select-sm"><option value="">-</option><?php foreach($whList as $w): ?><option value="<?php echo htmlspecialchars((string)$w['id']); ?>"><?php echo htmlspecialchars(($w['name']??'').' ('.($w['code']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Reference</label><input name="reference" class="form-control form-control-sm" placeholder="PO, transfer ref, doc #"></div>
        <div class="mb-3"><label class="form-label">Reason / notes</label><textarea name="reason" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Record movement</button>
      </form>
      <div class="small text-muted mt-3">Note: receipts/returns/adjustments/transfer-in increase batch quantity; issues/transfer-out/disposals decrease it. Transfers may be recorded as paired movements per policy.</div>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="card-header bg-white"><strong>Recent movements</strong></div><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Date</th><th>Type</th><th>Batch</th><th>Qty</th><th>From &rarr; To</th><th>Reference</th><th>By</th></tr></thead>
      <tbody>
      <?php if (!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $movements['ok'] ? 'No movements recorded.' : 'Unable to load movements ('.htmlspecialchars($movements['error'] ?? 'API unavailable').').'; ?></td></tr>
      <?php else: foreach ($rows as $m): ?>
        <tr>
          <td class="small"><?php echo htmlspecialchars(substr((string)($m['created_at'] ?? ''),0,19)); ?></td>
          <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($m['movement_type'] ?? ''); ?></span></td>
          <td><?php echo htmlspecialchars((string)($m['batch'] ?? '')); ?></td>
          <td><?php echo htmlspecialchars((string)($m['quantity'] ?? '')); ?></td>
          <td class="small"><?php echo htmlspecialchars((string)($m['from_warehouse'] ?? '-')); ?> &rarr; <?php echo htmlspecialchars((string)($m['to_warehouse'] ?? '-')); ?></td>
          <td><?php echo htmlspecialchars($m['reference'] ?? '-'); ?></td>
          <td><?php echo htmlspecialchars((string)($m['performed_by'] ?? '-')); ?></td>
        </tr>
      <?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script></body></html>

