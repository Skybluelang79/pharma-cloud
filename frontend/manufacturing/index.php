<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('manufacturing');
$config = app_config(); $pageTitle = 'Manufacturing Management'; $token = $_SESSION['access_token'] ?? null;
$summary = api_request('GET', '/manufacturing/summary/', null, $token);
$orders = api_request('GET', '/manufacturing/orders/', null, $token);
$bmrs = api_request('GET', '/manufacturing/bmrs/', null, $token);
function mcount($resp,$key=null){ if(!$resp['ok']||!is_array($resp['data'])) return '—'; if($key!==null && isset($resp['data'][$key])) return (string)$resp['data'][$key]; $d=$resp['data']; if(isset($d['results'])) return (string)count($d['results']); return array_is_list($d)?(string)count($d):'—'; }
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
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div><h2 class="h4 mb-1">Manufacturing Management</h2><p class="text-muted mb-0">Production planning, BOM, manufacturing orders, batch records, materials, and equipment tracking.</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/manufacturing/boms.php">BOMs</a>
      <a class="btn btn-sm btn-outline-secondary" href="/manufacturing/equipment.php">Equipment</a>
      <a class="btn btn-sm btn-outline-secondary" href="/manufacturing/orders.php">Orders</a>
      <a class="btn btn-sm btn-teal" href="/manufacturing/bmrs.php">BMRs</a>
    </div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Active BOMs</div><div class="stat-value"><?php echo mcount($summary,'active_boms'); ?></div><div class="small text-muted">Bills of materials</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Open Orders</div><div class="stat-value text-primary"><?php echo mcount($summary,'open_orders'); ?></div><div class="small text-muted">Planned/in-progress production</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">BMRs In Review</div><div class="stat-value text-warning"><?php echo mcount($summary,'bmrs_in_review'); ?></div><div class="small text-muted">Batch manufacturing records</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Total Equipment</div><div class="stat-value"><?php echo mcount($summary,'total_equipment'); ?></div><div class="small text-muted">Production equipment assets</div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent Production Orders</strong><a href="/manufacturing/orders.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Order</th><th>Product</th><th>Qty</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($orders),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $orders['ok']?'No orders.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['order_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td><td><?php echo htmlspecialchars(($r['produced_quantity']??'0').'/'.($r['planned_quantity']??'')); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Recent BMRs</strong><a href="/manufacturing/bmrs.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>BMR</th><th>Product</th><th>Date</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($bmrs),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $bmrs['ok']?'No BMRs.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['bmr_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td><td><?php echo htmlspecialchars($r['manufacturing_date']??'—'); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

