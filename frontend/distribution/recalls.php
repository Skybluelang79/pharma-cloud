<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('distribution');
$config = app_config(); $pageTitle = 'Distribution - Product Recalls'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'recall_number' => trim($_POST['recall_number'] ?? ''),
        'product' => $_POST['product'] ?? null,
        'batch' => $_POST['batch'] ?: null,
        'reason' => trim($_POST['reason'] ?? ''),
        'severity' => $_POST['severity'] ?? 'class_ii',
        'status' => $_POST['status'] ?? 'initiated',
        'initiated_date' => $_POST['initiated_date'] ?: null,
        'closed_date' => $_POST['closed_date'] ?: null,
        'quantity_affected' => $_POST['quantity_affected'] !== '' ? $_POST['quantity_affected'] : null,
        'actions_taken' => trim($_POST['actions_taken'] ?? ''),
        'regulatory_notified' => isset($_POST['regulatory_notified']),
    ];
    $resp = api_request('POST', '/distribution/recalls/', $payload, $token);
    if ($resp['ok']) $message = 'Recall record created.'; else $error = $resp['error'] ?? 'Failed to create recall.';
}
$products = api_request('GET', '/inventory/products/', null, $token);
$batches = api_request('GET', '/inventory/batches/', null, $token);
$list = api_request('GET', '/distribution/recalls/', null, $token);
$productList = api_list($products); $batchList = api_list($batches); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Product Recalls</h2><p class="text-muted mb-0">Initiate and track product recalls, affected batches, severity, and regulatory notification.</p></div><a class="btn btn-outline-secondary btn-sm" href="/distribution/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Recall</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Recall No. *</label><input name="recall_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Product *</label><select name="product" class="form-select form-select-sm" required><option value="">Select product</option><?php foreach($productList as $p): ?><option value="<?php echo htmlspecialchars((string)$p['id']); ?>"><?php echo htmlspecialchars(($p['sku']??'').' - '.($p['name']??'')); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Batch</label><select name="batch" class="form-select form-select-sm"><option value="">None</option><?php foreach($batchList as $b): ?><option value="<?php echo htmlspecialchars((string)$b['id']); ?>"><?php echo htmlspecialchars($b['batch_number']??''); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Severity</label><select name="severity" class="form-select form-select-sm"><option value="class_i">Class I</option><option value="class_ii" selected>Class II</option><option value="class_iii">Class III</option></select></div><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="initiated">Initiated</option><option value="in_progress">In Progress</option><option value="completed">Completed</option><option value="closed">Closed</option></select></div></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Initiated date</label><input type="date" name="initiated_date" class="form-control form-control-sm"></div><div class="col-6 mb-2"><label class="form-label">Qty affected</label><input type="number" step="0.01" name="quantity_affected" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Reason *</label><textarea name="reason" class="form-control form-control-sm" rows="2" required></textarea></div>
        <div class="mb-2"><label class="form-label">Actions taken</label><textarea name="actions_taken" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-3 form-check"><input class="form-check-input" type="checkbox" name="regulatory_notified" id="rn"><label class="form-check-label" for="rn">Regulatory notified</label></div>
        <button class="btn btn-teal w-100" type="submit">Create recall</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Recall No.</th><th>Product/Batch</th><th>Severity</th><th>Status</th><th>Initiated</th><th>Notified</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No recalls found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['recall_number']??''); ?></code></td>
        <td><div><?php echo htmlspecialchars($r['product_name']??(string)($r['product']??'')); ?></div><div class="small text-muted"><?php echo htmlspecialchars($r['batch_number']??''); ?></div></td>
        <td><span class="badge <?php echo ($r['severity']??'')==='class_i'?'text-bg-danger':'text-bg-warning'; ?>"><?php echo htmlspecialchars($r['severity']??''); ?></span></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['initiated_date']??'—'); ?></td><td><?php echo !empty($r['regulatory_notified'])?'Yes':'No'; ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

