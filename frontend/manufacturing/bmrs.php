<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('manufacturing');
$config = app_config(); $pageTitle = 'Manufacturing - Batch Manufacturing Records'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $workflow = $_POST['workflow'] ?? '';
    if ($workflow !== '') {
        $allowed = ['review', 'approve', 'release'];
        $labels = ['review' => 'sent for QA review.', 'approve' => 'approved.', 'release' => 'released.'];
        if ($id <= 0 || !in_array($workflow, $allowed, true)) {
            $error = 'Invalid workflow action.';
        } else {
            $resp = api_request('POST', '/manufacturing/bmrs/'.$id.'/'.$workflow.'/', [], $token);
            if ($resp['ok']) $message = 'BMR '.$labels[$workflow]; else $error = $resp['error'] ?? 'Workflow action failed.';
        }
    } elseif ($action === 'delete') {
        $resp = api_request('DELETE', '/manufacturing/bmrs/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'BMR deleted.'; else $error = $resp['error'] ?? 'Failed to delete BMR.';
    } else {
        $payload = [
            'bmr_number' => trim($_POST['bmr_number'] ?? ''),
            'production_order' => $_POST['production_order'] ?? null,
            'product' => $_POST['product'] ?? null,
            'batch' => $_POST['batch'] ?? null,
            'batch_size' => $_POST['batch_size'] ?? null,
            'yield_quantity' => $_POST['yield_quantity'] ?? null,
            'manufacturing_date' => $_POST['manufacturing_date'] ?? null,
            'steps_summary' => trim($_POST['steps_summary'] ?? ''),
            'quality_check_results' => trim($_POST['quality_check_results'] ?? ''),
            'deviations_noted' => trim($_POST['deviations_noted'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/manufacturing/bmrs/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'BMR updated.'; else $error = $resp['error'] ?? 'Failed to update BMR.';
        } else {
            $resp = api_request('POST', '/manufacturing/bmrs/', $payload, $token);
            if ($resp['ok']) $message = 'BMR created.'; else $error = $resp['error'] ?? 'Failed to create BMR.';
        }
    }
}
$products = api_request('GET', '/inventory/products/', null, $token);
$batches = api_request('GET', '/inventory/batches/', null, $token);
$orders = api_request('GET', '/manufacturing/orders/', null, $token);
$bmrs = api_request('GET', '/manufacturing/bmrs/', null, $token);
$prodList = api_list($products); $batchList = api_list($batches); $orderList = api_list($orders); $rows = api_list($bmrs);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Batch Manufacturing Records (BMR)</h2><p class="text-muted mb-0">Document batch execution, yields, quality checks, and deviations for compliance.</p></div><a class="btn btn-outline-secondary btn-sm" href="/manufacturing/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New BMR</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">BMR No. *</label><input name="bmr_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Product *</label><select name="product" class="form-select form-select-sm" required><option value="">Select</option><?php foreach($prodList as $p): ?><option value="<?php echo htmlspecialchars((string)$p['id']); ?>"><?php echo htmlspecialchars($p['name']??''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Production Order</label><select name="production_order" class="form-select form-select-sm"><option value="">None</option><?php foreach($orderList as $o): ?><option value="<?php echo htmlspecialchars((string)$o['id']); ?>"><?php echo htmlspecialchars($o['order_number']??''); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Inventory Batch</label><select name="batch" class="form-select form-select-sm"><option value="">None</option><?php foreach($batchList as $b): ?><option value="<?php echo htmlspecialchars((string)$b['id']); ?>"><?php echo htmlspecialchars(($b['batch_number']??'').' ('.($b['product_name']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-4 mb-2"><label class="form-label">Batch size</label><input type="number" step="0.01" name="batch_size" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Yield</label><input type="number" step="0.01" name="yield_quantity" class="form-control form-control-sm"></div><div class="col-4 mb-2"><label class="form-label">Mfg date</label><input type="date" name="manufacturing_date" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Steps summary</label><textarea name="steps_summary" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-2"><label class="form-label">Quality check results</label><textarea name="quality_check_results" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="mb-3"><label class="form-label">Deviations noted</label><textarea name="deviations_noted" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Save BMR</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>BMR No.</th><th>Product</th><th>Mfg date</th><th>Batch/Yield</th><th>Status</th><th>Prepared by</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $bmrs['ok']?'No BMRs found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['bmr_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td>
        <td><?php echo htmlspecialchars($r['manufacturing_date']??'—'); ?></td>
        <td><?php echo htmlspecialchars(($r['batch_size']??'—').' / '.($r['yield_quantity']??'—')); ?></td>
        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['prepared_by_name']??'—'); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <?php if (in_array(($r['status']??''), ['draft', 'in_progress'], true)): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="review"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-info">Review</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'qa_review'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="approve"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-success">Approve</button></form><?php endif; ?>
          <?php if (($r['status']??'') === 'approved'): ?><form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="workflow" value="release"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-dark">Release</button></form><?php endif; ?>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this BMR?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
