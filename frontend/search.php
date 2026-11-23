<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/auth.php';
require_auth();
$config = app_config();
$pageTitle = 'Search';
$token = $_SESSION['access_token'] ?? null;
$q = trim((string)($_GET['q'] ?? ''));
$groups = [];

if ($q !== '') {
    $needle = mb_strtolower($q, 'UTF-8');
    if (can_access_module('inventory')) {
        $resp = api_list(api_request('GET', '/inventory/products/?search=' . urlencode($q), null, $token));
        $items = [];
        foreach (array_slice($resp, 0, 8) as $row) {
            $items[] = [
                'title' => (string)($row['name'] ?? 'Product'),
                'subtitle' => trim((string)($row['sku'] ?? '') . ' ' . (string)($row['strength'] ?? '')),
                'url' => '/inventory/products.php?q=' . urlencode($q),
                'icon' => 'bi-capsule',
            ];
        }
        $groups[] = ['label' => 'Products', 'items' => $items];
    }
    if (can_access_module('crm')) {
        $resp = api_list(api_request('GET', '/crm/accounts/?search=' . urlencode($q), null, $token));
        $items = [];
        foreach (array_slice($resp, 0, 8) as $row) {
            $items[] = [
                'title' => (string)($row['name'] ?? 'Account'),
                'subtitle' => trim((string)($row['account_type'] ?? '') . ' · ' . (string)($row['region'] ?? '')),
                'url' => '/crm/accounts.php?q=' . urlencode($q),
                'icon' => 'bi-building',
            ];
        }
        $groups[] = ['label' => 'CRM accounts', 'items' => $items];
    }
    if (can_access_module('documents')) {
        $resp = api_list(api_request('GET', '/documents/records/', null, $token));
        $items = [];
        foreach ($resp as $row) {
            $haystack = mb_strtolower((string)($row['document_number'] ?? '') . ' ' . (string)($row['title'] ?? '') . ' ' . (string)($row['description'] ?? ''), 'UTF-8');
            if (!str_contains($haystack, $needle)) continue;
            $items[] = [
                'title' => (string)($row['title'] ?? 'Document'),
                'subtitle' => (string)($row['document_number'] ?? ''),
                'url' => '/documents/records.php',
                'icon' => 'bi-file-earmark-text',
            ];
            if (count($items) >= 8) break;
        }
        $groups[] = ['label' => 'Documents', 'items' => $items];
    }
    if (can_access_module('audit')) {
        $resp = api_list(api_request('GET', '/audit/events/?q=' . urlencode($q), null, $token));
        $items = [];
        foreach (array_slice($resp, 0, 8) as $row) {
            $items[] = [
                'title' => (string)($row['summary'] ?? 'Audit event'),
                'subtitle' => (string)($row['created_at'] ?? ''),
                'url' => '/audit/',
                'icon' => 'bi-journal-check',
            ];
        }
        $groups[] = ['label' => 'Audit events', 'items' => $items];
    }
}
$total = array_sum(array_map(static fn($g) => count($g['items']), $groups));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="Search across Pharma Cloud modules.">
  <link rel="icon" type="image/svg+xml" href="/assets/img/favicon.svg">
  <title><?php echo htmlspecialchars($pageTitle); ?> - <?php echo htmlspecialchars($config['app_name']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body>
<div class="app-shell d-flex">
  <?php include __DIR__ . '/components/sidebar.php'; ?>
  <div class="main flex-grow-1">
    <?php include __DIR__ . '/components/header.php'; ?>
    <main class="content container-fluid">
      <div class="page-header mb-4">
        <h2 class="h4 mb-1">Search</h2>
        <p class="page-subtitle mb-0">Find records across the modules you can access.</p>
      </div>
      <form class="card mb-4" method="get" action="/search.php" role="search">
        <div class="card-body p-3">
          <div class="input-group input-group-lg">
            <span class="input-group-text bg-white"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input class="form-control" type="search" name="q" value="<?php echo htmlspecialchars($q, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Product name, SKU, account, document..." aria-label="Search query" autofocus>
            <button class="btn btn-teal" type="submit">Search</button>
          </div>
        </div>
      </form>
      <?php if ($q === ''): ?>
        <div class="card">
          <div class="card-body text-center py-5">
            <div class="empty-icon"><i class="bi bi-search" aria-hidden="true"></i></div>
            <div class="empty-title">Start typing to search</div>
            <div class="text-muted small">Search spans products, CRM accounts, documents, and audit events available to your role.</div>
          </div>
        </div>
      <?php elseif ($total === 0): ?>
        <div class="card">
          <div class="card-body text-center py-5">
            <div class="empty-icon"><i class="bi bi-inbox" aria-hidden="true"></i></div>
            <div class="empty-title">No results for "<?php echo htmlspecialchars($q); ?>"</div>
            <div class="text-muted small">Try a SKU, document number, account name, or a shorter term.</div>
          </div>
        </div>
      <?php else: ?>
        <div class="row g-3">
          <?php foreach ($groups as $group): ?>
            <div class="col-md-6 col-xl-3">
              <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                  <strong><?php echo htmlspecialchars($group['label']); ?></strong>
                  <span class="badge text-bg-light"><?php echo count($group['items']); ?></span>
                </div>
                <div class="list-group list-group-flush">
                  <?php if (!$group['items']): ?>
                    <div class="list-group-item small text-muted">No matches</div>
                  <?php else: foreach ($group['items'] as $item): ?>
                    <a class="list-group-item list-group-item-action small" href="<?php echo htmlspecialchars($item['url']); ?>">
                      <i class="bi <?php echo htmlspecialchars($item['icon']); ?> me-2" aria-hidden="true"></i>
                      <span class="fw-semibold d-block text-truncate"><?php echo htmlspecialchars($item['title']); ?></span>
                      <span class="text-muted d-block text-truncate"><?php echo htmlspecialchars($item['subtitle']); ?></span>
                    </a>
                  <?php endforeach; endif; ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
