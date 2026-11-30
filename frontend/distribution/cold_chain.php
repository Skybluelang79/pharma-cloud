<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('distribution');
$config = app_config(); $pageTitle = 'Distribution - Cold Chain Logs'; $token = $_SESSION['access_token'] ?? null;
$message = null; $error = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $payload = [
        'shipment' => $_POST['shipment'] ?? null,
        'recorded_at' => $_POST['recorded_at'] ?: null,
        'temperature_c' => $_POST['temperature_c'] ?? null,
        'humidity_percent' => $_POST['humidity_percent'] !== '' ? $_POST['humidity_percent'] : null,
        'location' => trim($_POST['location'] ?? ''),
        'within_range' => isset($_POST['within_range']),
        'notes' => trim($_POST['notes'] ?? ''),
    ];
    $resp = api_request('POST', '/distribution/cold-chain-logs/', $payload, $token);
    if ($resp['ok']) $message = 'Cold chain log recorded.'; else $error = $resp['error'] ?? 'Failed to record log.';
}
$shipments = api_request('GET', '/distribution/shipments/', null, $token);
$list = api_request('GET', '/distribution/cold-chain-logs/', null, $token);
$shipmentList = api_list($shipments); $rows = api_list($list);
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
  <div class="d-flex justify-content-between align-items-center mb-3"><div><h2 class="h4 mb-1">Cold Chain Monitoring</h2><p class="text-muted mb-0">Log temperature/humidity readings for cold-chain shipments and flag excursions.</p></div><a class="btn btn-outline-secondary btn-sm" href="/distribution/">Back</a></div>
  <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error)?$error:json_encode($error)); ?></div><?php endif; ?>
  <div class="row g-3">
    <div class="col-lg-4"><div class="card"><div class="card-header bg-white"><strong>New Reading</strong></div><div class="card-body">
      <form method="post">
        <?php echo csrf_field(); ?>
        <div class="mb-2"><label class="form-label">Shipment *</label><select name="shipment" class="form-select form-select-sm" required><option value="">Select shipment</option><?php foreach($shipmentList as $s): ?><option value="<?php echo htmlspecialchars((string)$s['id']); ?>"><?php echo htmlspecialchars(($s['shipment_number']??'').' '.(!empty($s['requires_cold_chain'])?'[CC]':'')); ?></option><?php endforeach; ?></select></div>
        <div class="mb-2"><label class="form-label">Recorded at *</label><input type="datetime-local" name="recorded_at" class="form-control form-control-sm" required></div>
        <div class="row g-2"><div class="col-6 mb-2"><label class="form-label">Temp (°C) *</label><input type="number" step="0.01" name="temperature_c" class="form-control form-control-sm" required></div><div class="col-6 mb-2"><label class="form-label">Humidity (%)</label><input type="number" step="0.01" name="humidity_percent" class="form-control form-control-sm"></div></div>
        <div class="mb-2"><label class="form-label">Location</label><input name="location" class="form-control form-control-sm"></div>
        <div class="mb-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="within_range" id="wr" checked><label class="form-check-label" for="wr">Within range</label></div></div>
        <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
        <button class="btn btn-teal w-100" type="submit">Record reading</button>
      </form>
    </div></div></div>
    <div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table table-sm align-middle mb-0">
      <thead><tr><th>Shipment</th><th>Recorded at</th><th>Temp (°C)</th><th>Humidity</th><th>Location</th><th>In range</th></tr></thead><tbody>
      <?php if(!$rows): ?><tr><td colspan="6" class="text-muted p-3"><?php echo $list['ok']?'No logs found.':'Unable to load.'; ?></td></tr>
      <?php else: foreach($rows as $r): ?><tr>
        <td><code><?php echo htmlspecialchars($r['shipment_number']??(string)($r['shipment']??'')); ?></code></td>
        <td><?php echo htmlspecialchars($r['recorded_at']??''); ?></td>
        <td><?php echo htmlspecialchars((string)($r['temperature_c']??'')); ?></td><td><?php echo ($r['humidity_percent']??null)!==null?htmlspecialchars((string)$r['humidity_percent']):'—'; ?></td>
        <td><?php echo htmlspecialchars($r['location']??'—'); ?></td>
        <td><?php echo !empty($r['within_range'])?'<span class="badge text-bg-success">Yes</span>':'<span class="badge text-bg-danger">Excursion</span>'; ?></td>
      </tr><?php endforeach; endif; ?>
      </tbody></table></div></div></div>
  </div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>

