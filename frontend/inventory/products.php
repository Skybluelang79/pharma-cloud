<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('inventory');
$config = app_config();
$pageTitle = 'Inventory - Products';
$token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int) ($_POST['id'] ?? 0);
    $path = '/inventory/products/';
    if ($id > 0) {
        $path .= $id . '/';
    }
    if ($action === 'delete' && $id > 0) {
        $resp = api_request('DELETE', $path);
        $message = $resp['ok'] ? 'Product deleted.' : null;
        if (!$resp['ok']) { $error = $resp['error'] ?? 'Failed to delete product.'; }
    } else {
        $payload = [
            'name' => trim($_POST['name'] ?? ''),
            'generic_name' => trim($_POST['generic_name'] ?? ''),
            'sku' => trim($_POST['sku'] ?? ''),
            'barcode' => trim($_POST['barcode'] ?? '') ?: null,
            'dosage_form' => $_POST['dosage_form'] ?? 'other',
            'strength' => trim($_POST['strength'] ?? ''),
            'unit' => trim($_POST['unit'] ?? 'units'),
            'reorder_level' => $_POST['reorder_level'] ?? 0,
            'manufacturer' => trim($_POST['manufacturer'] ?? ''),
            'requires_cold_chain' => isset($_POST['requires_cold_chain']),
            'is_active' => isset($_POST['is_active']),
            'description' => trim($_POST['description'] ?? ''),
        ];
        if ($action === 'update' && $id > 0) {
            $resp = api_request('PATCH', $path, $payload, $token);
            $message = $resp['ok'] ? 'Product updated.' : null;
        } else {
            $resp = api_request('POST', $path, $payload, $token);
            $message = $resp['ok'] ? 'Product created successfully.' : null;
        }
        if (!$resp['ok']) { $error = $resp['error'] ?? 'Failed to save product.'; }
    }
}

$search = trim($_GET['q'] ?? '');
$path = '/inventory/products/' . ($search !== '' ? ('?search=' . urlencode($search)) : '');
$products = api_request('GET', $path, null, $token);
$rows = api_list($products);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo htmlspecialchars($config['app_name']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell d-flex">
  <?php include __DIR__ . '/../components/sidebar.php'; ?>
  <div class="main flex-grow-1">
    <?php include __DIR__ . '/../components/header.php'; ?>
    <main class="content container-fluid">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <div><h2 class="h4 mb-1">Medicine & Drug Catalog</h2><p class="text-muted mb-0">Manage products, barcodes, reorder levels, and cold-chain flags.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/inventory/">Back to Inventory</a>
      </div>
      <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>

      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card"><div class="card-header bg-white"><strong>Add Product</strong></div><div class="card-body">
            <form method="post">
              <?php echo csrf_field(); ?>
              <input type="hidden" name="id" id="recordId" value="">
              <input type="hidden" name="action" id="recordAction" value="create">
              <button type="button" class="btn btn-sm btn-outline-secondary mb-2 reset-create">New product</button>
              <div class="mb-2"><label class="form-label">Name *</label><input name="name" class="form-control form-control-sm" required></div>
              <div class="mb-2"><label class="form-label">Generic name</label><input name="generic_name" class="form-control form-control-sm"></div>
              <div class="row g-2">
                <div class="col-6 mb-2"><label class="form-label">SKU *</label><input name="sku" class="form-control form-control-sm" required></div>
                <div class="col-6 mb-2"><label class="form-label">Barcode / QR</label><input name="barcode" class="form-control form-control-sm"></div>
              </div>
              <div class="row g-2">
                <div class="col-6 mb-2"><label class="form-label">Dosage form</label>
                  <select name="dosage_form" class="form-select form-select-sm">
                    <option value="tablet">Tablet</option><option value="capsule">Capsule</option><option value="syrup">Syrup</option>
                    <option value="injection">Injection</option><option value="cream">Cream</option><option value="ointment">Ointment</option>
                    <option value="drops">Drops</option><option value="inhaler">Inhaler</option><option value="other" selected>Other</option>
                  </select>
                </div>
                <div class="col-6 mb-2"><label class="form-label">Strength</label><input name="strength" class="form-control form-control-sm" placeholder="e.g. 500mg"></div>
              </div>
              <div class="row g-2">
                <div class="col-6 mb-2"><label class="form-label">Unit</label><input name="unit" class="form-control form-control-sm" value="units"></div>
                <div class="col-6 mb-2"><label class="form-label">Reorder level</label><input name="reorder_level" type="number" step="0.01" class="form-control form-control-sm" value="0"></div>
              </div>
              <div class="mb-2"><label class="form-label">Manufacturer</label><input name="manufacturer" class="form-control form-control-sm"></div>
              <div class="mb-2"><label class="form-label">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
              <div class="form-check mb-1"><input class="form-check-input" type="checkbox" name="requires_cold_chain" id="cold"><label class="form-check-label" for="cold">Requires cold chain</label></div>
              <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="is_active" id="active" checked><label class="form-check-label" for="active">Active</label></div>
              <button class="btn btn-teal w-100" type="submit">Create product</button>
            </form>
          </div></div>
        </div>
        <div class="col-lg-8">
          <div class="card"><div class="card-header bg-white">
            <form class="d-flex gap-2" method="get"><input name="q" class="form-control form-control-sm" placeholder="Search name, generic name, SKU" value="<?php echo htmlspecialchars($search); ?>"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
          </div>
          <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead><tr><th>Name</th><th>SKU</th><th>Barcode</th><th>Form/Strength</th><th>On hand</th><th>Reorder</th><th>Flags</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (!$rows): ?>
              <tr><td colspan="8" class="text-muted p-3"><?php echo $products['ok'] ? 'No products found.' : 'Unable to load products ('.htmlspecialchars($products['error'] ?? 'API unavailable').').'; ?></td></tr>
            <?php else: foreach ($rows as $p): $low = !empty($p['is_low_stock']); ?>
              <tr class="<?php echo $low ? 'table-warning' : ''; ?>">
                <td><div class="fw-semibold"><?php echo htmlspecialchars($p['name'] ?? ''); ?></div><div class="small text-muted"><?php echo htmlspecialchars($p['generic_name'] ?? ''); ?></div></td>
                <td><code><?php echo htmlspecialchars($p['sku'] ?? ''); ?></code></td>
                <td><?php echo htmlspecialchars($p['barcode'] ?? '-'); ?></td>
                <td><?php echo htmlspecialchars(($p['dosage_form'] ?? '').' '.($p['strength'] ?? '')); ?></td>
                <td><?php echo htmlspecialchars((string)($p['total_on_hand'] ?? '0')); ?></td>
                <td><?php echo htmlspecialchars((string)($p['reorder_level'] ?? '0')); ?></td>
                <td>
                  <?php if (!empty($p['requires_cold_chain'])): ?><span class="badge text-bg-info">Cold chain</span><?php endif; ?>
                  <?php if ($low): ?><span class="badge text-bg-warning">Low stock</span><?php endif; ?>
                  <?php if (isset($p['is_active']) && !$p['is_active']): ?><span class="badge text-bg-secondary">Inactive</span><?php endif; ?>
                </td>
                <td class="text-nowrap">
                  <button type="button" class="btn btn-sm btn-outline-primary edit-row" data-record='<?php echo htmlspecialchars(json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>'>Edit</button>
                  <form method="post" class="d-inline"><?php echo csrf_field(); ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($p['id'] ?? '')); ?>"><button type="submit" class="btn btn-sm btn-outline-danger">Delete</button></form>
                </td>
              </tr>
            <?php endforeach; endif; ?>
            </tbody>
          </table></div></div>
        </div>
      </div>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body></html>

