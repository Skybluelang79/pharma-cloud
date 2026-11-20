<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('distribution');
$config = app_config(); $pageTitle = 'Distribution & Supply Chain'; $token = $_SESSION['access_token'] ?? null;
$summary = api_request('GET', '/distribution/summary/', null, $token);
$shipments = api_request('GET', '/distribution/shipments/in-transit/', null, $token);
$recalls = api_request('GET', '/distribution/recalls/', null, $token);
function dcount($resp,$key=null){ if(!$resp['ok']||!is_array($resp['data'])) return '—'; if($key!==null && isset($resp['data'][$key])) return (string)$resp['data'][$key]; $d=$resp['data']; if(isset($d['results'])) return (string)count($d['results']); return array_is_list($d)?(string)count($d):'—'; }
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
    <div><h2 class="h4 mb-1">Distribution & Supply Chain</h2><p class="text-muted mb-0">Suppliers, purchase orders, shipments, cold chain monitoring, and product recalls.</p></div>
    <div class="d-flex flex-wrap gap-2">
      <a class="btn btn-sm btn-outline-secondary" href="/distribution/suppliers.php">Suppliers</a>
      <a class="btn btn-sm btn-outline-secondary" href="/distribution/purchase_orders.php">Purchase Orders</a>
      <a class="btn btn-sm btn-outline-secondary" href="/distribution/shipments.php">Shipments</a>
      <a class="btn btn-sm btn-outline-secondary" href="/distribution/cold_chain.php">Cold Chain</a>
      <a class="btn btn-sm btn-teal" href="/distribution/recalls.php">Recalls</a>
    </div>
  </div>
  <div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Active Suppliers</div><div class="stat-value"><?php echo dcount($summary,'active_suppliers'); ?></div><div class="small text-muted">Qualified/active suppliers</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Open Purchase Orders</div><div class="stat-value text-primary"><?php echo dcount($summary,'open_purchase_orders'); ?></div><div class="small text-muted">Pending receipt/completion</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Shipments In Transit</div><div class="stat-value text-warning"><?php echo dcount($summary,'shipments_in_transit'); ?></div><div class="small text-muted">Dispatched/in transit/delayed</div></div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Open Recalls</div><div class="stat-value text-danger"><?php echo dcount($summary,'open_recalls'); ?></div><div class="small text-muted">Active recall actions</div></div></div></div>
  </div>
  <div class="row g-3">
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Shipments in transit</strong><a href="/distribution/shipments.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Shipment</th><th>Carrier</th><th>Status</th><th>Cold chain</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($shipments),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $shipments['ok']?'No shipments in transit.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['shipment_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['carrier']??'—'); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td><td><?php echo !empty($r['requires_cold_chain'])?'<span class="badge text-bg-info">Yes</span>':'—'; ?></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header bg-white d-flex justify-content-between"><strong>Product Recalls</strong><a href="/distribution/recalls.php" class="small">Manage</a></div><div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Recall</th><th>Product</th><th>Severity</th><th>Status</th></tr></thead><tbody>
      <?php $rows=array_slice(api_list($recalls),0,8); if(!$rows): ?><tr><td colspan="4" class="text-muted p-3"><?php echo $recalls['ok']?'No recalls.':'API unavailable.'; ?></td></tr><?php else: foreach($rows as $r): ?>
      <tr><td><code><?php echo htmlspecialchars($r['recall_number']??''); ?></code></td><td><?php echo htmlspecialchars($r['product_name']??''); ?></td><td><?php echo htmlspecialchars($r['severity']??''); ?></td><td><span class="badge text-bg-light border"><?php echo htmlspecialchars($r['status']??''); ?></span></td></tr>
      <?php endforeach; endif; ?></tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

