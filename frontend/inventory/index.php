<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_auth();
require_module_access('inventory');
$config = app_config();
$pageTitle = 'Pharmaceutical Inventory Management';
$token = $_SESSION['access_token'] ?? null;

$products = api_request('GET', '/inventory/products/', null, $token);
$batches = api_request('GET', '/inventory/batches/', null, $token);
$warehouses = api_request('GET', '/inventory/warehouses/', null, $token);
$expiring = api_request('GET', '/inventory/batches/expiring/?days=30', null, $token);
$fefo = api_request('GET', '/inventory/batches/fefo/', null, $token);
$lowStock = api_request('GET', '/inventory/products/low-stock/', null, $token);

function rcount($resp): string {
    if (!$resp['ok'] || !is_array($resp['data'])) return '—';
    $d = $resp['data'];
    if (isset($d['count'])) return (string)(int)$d['count'];
    if (isset($d['results']) && is_array($d['results'])) return (string)count($d['results']);
    if (array_is_list($d)) return (string)count($d);
    return '—';
}
$expCount = ($expiring['ok'] && isset($expiring['data']['count'])) ? $expiring['data']['count'] : rcount($expiring);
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
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
          <div>
            <h2 class="h4 mb-1">Pharmaceutical Inventory Management</h2>
            <p class="text-muted mb-0">Medicine catalog, batch/lot tracking, expiry monitoring, warehouses, FEFO, transfers/adjustments, low-stock alerts, barcode/QR lookup.</p>
          </div>
          <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-sm btn-outline-secondary" href="/inventory/products.php"><i class="bi bi-capsule me-1"></i>Products</a>
            <a class="btn btn-sm btn-outline-secondary" href="/inventory/batches.php"><i class="bi bi-upc-scan me-1"></i>Batches</a>
            <a class="btn btn-sm btn-outline-secondary" href="/inventory/warehouses.php"><i class="bi bi-building me-1"></i>Warehouses</a>
            <a class="btn btn-sm btn-teal" href="/inventory/movements.php"><i class="bi bi-arrow-left-right me-1"></i>Stock Movements</a>
          </div>
        </div>

        <div class="row g-3 mb-4">
          <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Products</div><div class="stat-value"><?php echo rcount($products); ?></div><div class="small text-muted">Medicine & drug catalog</div></div></div></div>
          <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Batches/Lots</div><div class="stat-value"><?php echo rcount($batches); ?></div><div class="small text-muted">Batch & lot tracking</div></div></div></div>
          <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Warehouses</div><div class="stat-value"><?php echo rcount($warehouses); ?></div><div class="small text-muted">Storage locations</div></div></div></div>
          <div class="col-sm-6 col-xl-3"><div class="card h-100"><div class="card-body"><div class="text-muted small">Expiring (30 days)</div><div class="stat-value text-danger"><?php echo htmlspecialchars((string)$expCount); ?></div><div class="small text-muted">Expiry monitoring</div></div></div></div>
        </div>

        <div class="row g-3">
          <div class="col-lg-5">
            <div class="card mb-3">
              <div class="card-header bg-white"><strong><i class="bi bi-qr-code-scan me-1"></i>Barcode / QR code scanning</strong></div>
              <div class="card-body">
                <p class="small text-muted">Scan using camera or enter a barcode to look up a product via <code>/api/inventory/products/by-barcode/</code>.</p>
                <div class="input-group mb-2">
                  <input type="text" id="barcodeInput" class="form-control" placeholder="Enter or scan barcode">
                  <button class="btn btn-outline-secondary" type="button" id="barcodeLookupBtn">Lookup</button>
                </div>
                <div class="d-flex gap-2 mb-2">
                  <button class="btn btn-sm btn-outline-primary" type="button" id="startScanBtn"><i class="bi bi-camera me-1"></i>Start camera scan</button>
                  <button class="btn btn-sm btn-outline-secondary" type="button" id="stopScanBtn">Stop</button>
                </div>
                <div id="qr-reader" style="width:100%; max-width:360px;"></div>
                <div id="barcodeResult" class="mt-2 small"></div>
              </div>
            </div>

            <div class="card">
              <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong><i class="bi bi-exclamation-triangle me-1"></i>Low-stock notifications</strong><span class="badge text-bg-warning"><?php echo rcount($lowStock); ?></span></div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-sm mb-0">
                    <thead><tr><th>Product</th><th>SKU</th><th>On hand</th><th>Reorder</th></tr></thead>
                    <tbody>
                    <?php $ls = array_slice(api_list($lowStock), 0, 8); if (!$ls): ?>
                      <tr><td colspan="4" class="text-muted small p-3"><?php echo $lowStock['ok'] ? 'No low-stock items.' : 'Unavailable (connect API).'; ?></td></tr>
                    <?php else: foreach ($ls as $p): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($p['name'] ?? ''); ?></td>
                        <td><code><?php echo htmlspecialchars($p['sku'] ?? ''); ?></code></td>
                        <td><?php echo htmlspecialchars((string)($p['total_on_hand'] ?? '0')); ?></td>
                        <td><?php echo htmlspecialchars((string)($p['reorder_level'] ?? '0')); ?></td>
                      </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          </div>

          <div class="col-lg-7">
            <div class="card mb-3">
              <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong><i class="bi bi-hourglass-split me-1"></i>Expiry monitoring</strong><a href="/inventory/batches.php" class="small">View all batches</a></div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Product</th><th>Batch/Lot</th><th>Warehouse</th><th>Expiry</th><th>Qty</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php $ex = array_slice(api_list($expiring), 0, 8); if (!$ex): ?>
                      <tr><td colspan="6" class="text-muted small p-3"><?php echo $expiring['ok'] ? 'No batches expiring in the next 30 days.' : 'Unavailable (connect API).'; ?></td></tr>
                    <?php else: foreach ($ex as $b): ?>
                      <tr>
                        <td><?php echo htmlspecialchars($b['product_name'] ?? (string)($b['product'] ?? '')); ?></td>
                        <td><code><?php echo htmlspecialchars(($b['batch_number'] ?? '') . (($b['lot_number'] ?? '') ? ' / '.$b['lot_number'] : '')); ?></code></td>
                        <td><?php echo htmlspecialchars($b['warehouse_name'] ?? (string)($b['warehouse'] ?? '')); ?></td>
                        <td class="text-danger fw-semibold"><?php echo htmlspecialchars($b['expiry_date'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars((string)($b['quantity_on_hand'] ?? '')); ?></td>
                        <td><span class="badge text-bg-light border"><?php echo htmlspecialchars($b['status'] ?? ''); ?></span></td>
                      </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div class="card">
              <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong><i class="bi bi-sort-numeric-down me-1"></i>FEFO picking order (First Expired, First Out)</strong><span class="small text-muted">Released batches with stock</span></div>
              <div class="card-body p-0">
                <div class="table-responsive">
                  <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>#</th><th>Product</th><th>Batch</th><th>Expiry</th><th>Qty</th><th>Warehouse</th></tr></thead>
                    <tbody>
                    <?php $ff = array_slice(api_list($fefo), 0, 10); $i=1; if (!$ff): ?>
                      <tr><td colspan="6" class="text-muted small p-3"><?php echo $fefo['ok'] ? 'No released batches available for FEFO picking.' : 'Unavailable (connect API).'; ?></td></tr>
                    <?php else: foreach ($ff as $b): ?>
                      <tr>
                        <td><?php echo $i++; ?></td>
                        <td><?php echo htmlspecialchars($b['product_name'] ?? (string)($b['product'] ?? '')); ?></td>
                        <td><code><?php echo htmlspecialchars($b['batch_number'] ?? ''); ?></code></td>
                        <td><?php echo htmlspecialchars($b['expiry_date'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars((string)($b['quantity_on_hand'] ?? '')); ?></td>
                        <td><?php echo htmlspecialchars($b['warehouse_name'] ?? (string)($b['warehouse'] ?? '')); ?></td>
                      </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                  </table>
                </div>
              </div>
              <div class="card-footer bg-white small text-muted">Use FEFO to prioritize dispensing/issuing stock with the earliest expiry date to reduce waste.</div>
            </div>
          </div>
        </div>
      </main>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
  <script>
    const resultEl = document.getElementById('barcodeResult');
    function renderMessage(text, kind) {
      resultEl.replaceChildren();
      const box = document.createElement('div');
      box.className = 'alert alert-' + kind + ' py-2 mb-0';
      box.textContent = text;
      resultEl.appendChild(box);
    }
    function renderBarcode(data) {
      resultEl.replaceChildren();
      const box = document.createElement('div');
      box.className = 'alert alert-success py-2 mb-0';
      const name = document.createElement('strong');
      name.textContent = data.name || '';
      box.append(name, document.createTextNode(' (' + (data.sku || '') + ')'));
      box.appendChild(document.createElement('br'));
      const detail = document.createElement('span');
      detail.className = 'small';
      detail.textContent = 'Strength: ' + (data.strength || '-') + ' · Form: ' + (data.dosage_form || '-') + ' · On hand: ' + (data.total_on_hand ?? '-') + ' · Reorder: ' + (data.reorder_level ?? '-');
      box.appendChild(detail);
      resultEl.appendChild(box);
    }
    async function lookupBarcode(code) {
      if (!code) return;
      renderMessage('Looking up...', 'secondary');
      try {
        const res = await fetch('/inventory/barcode_lookup.php?barcode=' + encodeURIComponent(code), {
          headers: {'Accept': 'application/json'},
          credentials: 'same-origin'
        });
        const data = await res.json().catch(()=>null);
        if (!res.ok) { renderMessage((data && data.detail) || 'Not found', 'warning'); return; }
        renderBarcode(data || {});
      } catch (e) { renderMessage('Lookup failed. Check API connection.', 'danger'); }
    }
    document.getElementById('barcodeLookupBtn').addEventListener('click', ()=>lookupBarcode(document.getElementById('barcodeInput').value.trim()));
    let html5QrCode = null;
    document.getElementById('startScanBtn').addEventListener('click', async () => {
      if (!window.Html5Qrcode) { renderMessage('Scanner library unavailable.', 'warning'); return; }
      try {
        html5QrCode = new Html5Qrcode('qr-reader');
        await html5QrCode.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, (decodedText) => {
          document.getElementById('barcodeInput').value = decodedText;
          lookupBarcode(decodedText);
        }, () => {});
      } catch (e) { renderMessage('Camera access denied or unavailable. Use manual entry.', 'warning'); }
    });
    document.getElementById('stopScanBtn').addEventListener('click', async () => {
      if (html5QrCode) { try { await html5QrCode.stop(); await html5QrCode.clear(); } catch(e) {} html5QrCode = null; }
    });
  </script>
  <script src="/assets/js/app.js"></script>
</body>
</html>

