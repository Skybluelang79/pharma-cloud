<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('manufacturing');
$config = app_config(); $pageTitle = 'Manufacturing - BOMs'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/manufacturing/boms/'.$id.'/', [], $token);
        if ($resp['ok']) $message = 'BOM deleted.'; else $error = $resp['error'] ?? 'Failed to delete BOM.';
    } else {
        $payload = [
            'bom_number' => trim($_POST['bom_number'] ?? ''),
            'product' => $_POST['product'] ?? null,
            'version' => trim($_POST['version'] ?? '1.0'),
            'status' => $_POST['status'] ?? 'draft',
            'effective_date' => $_POST['effective_date'] ?? null,
            'notes' => trim($_POST['notes'] ?? ''),
        ];
        if ($action === 'update') {
            $resp = api_request('PATCH', '/manufacturing/boms/'.$id.'/', $payload, $token);
            if ($resp['ok']) $message = 'BOM updated.'; else $error = $resp['error'] ?? 'Failed to update BOM.';
        } else {
            $resp = api_request('POST', '/manufacturing/boms/', $payload, $token);
            if ($resp['ok']) $message = 'Bill of Materials created.'; else $error = $resp['error'] ?? 'Failed to create BOM.';
        }
    }
}
$products = api_request('GET', '/inventory/products/', null, $token);
$boms = api_request('GET', '/manufacturing/boms/', null, $token);
$prodList = api_list($products); $rows = api_list($boms);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Bill of Materials (BOM)</h2><p class="text-muted mb-0">Define materials and quantities required for each product.</p></div><a class="btn btn-outline-secondary btn-sm" href="/manufacturing/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New BOM</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <input type="hidden" id="recordId" name="id" value="">
        <input type="hidden" id="recordAction" name="action" value="create">
        <div class="mb-2"><label class="form-label">BOM No. *</label><input name="bom_number" class="form-control form-control-sm" required></div>
        <div class="mb-2"><label class="form-label">Product *</label><select name="product" class="form-select form-select-sm" required><option value="">Select product</option><?php foreach($prodList as $p): ?><option value="<?php echo htmlspecialchars((string)$p['id']); ?>"><?php echo htmlspecialchars(($p['name']??'').' ('.($p['sku']??'').')'); ?></option><?php endforeach; ?></select></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Version</label><input name="version" class="form-control form-control-sm" value="1.0"></div><div class="col-6 mb-2"><label class="form-label">Status</label><select name="status" class="form-select form-select-sm"><option value="draft">Draft</option><option value="active">Active</option><option value="obsolete">Obsolete</option></select></div></div>
        <div class="mb-2"><label class="form-label">Effective date</label><input type="date" name="effective_date" class="form-control form-control-sm"></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <div class="d-flex gap-2">
          <button class="btn btn-teal w-100" type="submit">Create BOM</button>
          <button type="button" class="reset-create btn btn-outline-secondary">New</button>
        </div>
      </form>
      <div class="small text-muted mt-3">Add BOM line items via API <code>/api/manufacturing/bom-items/</code> or Django admin.</div>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>BOM No.</th><th>Product</th><th>Version</th><th>Status</th><th>Effective</th><th>Items</th><th>Actions</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="7" class="text-muted p-3"><?php echo $boms['ok']?'No BOMs found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): $items=is_array($r['items']??null)?$r['items']:[]; $record = htmlspecialchars((string)json_encode($r, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?><tr>
        <td><code><?php echo htmlspecialchars($r['bom_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td>
        <td><?php echo htmlspecialchars($r['version']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td>
        <td><?php echo htmlspecialchars($r['effective_date']??'—'); ?></td><td><?php echo count($items); ?></td>
        <td class="text-nowrap">
          <button type="button" class="edit-row btn btn-sm btn-outline-primary" data-record="<?php echo $record; ?>">Edit</button>
          <form method="post" class="d-inline" onsubmit="return confirm('Delete this BOM?');"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)($r['id']??0); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
        </td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
