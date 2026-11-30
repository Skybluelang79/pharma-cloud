<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM - Relationships';
$token = $_SESSION['access_token'] ?? null;
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $hcp = trim((string)($_POST['hcp'] ?? ''));
    $representative = trim((string)($_POST['representative'] ?? ''));
    $lastInteraction = trim((string)($_POST['last_interaction'] ?? ''));
    $payload = [
        'hcp' => $hcp !== '' ? (int)$hcp : 0,
        'representative' => $representative !== '' ? (int)$representative : 0,
        'relationship_type' => (string)($_POST['relationship_type'] ?? 'professional'),
        'strength' => (string)($_POST['strength'] ?? 'moderate'),
        'last_interaction' => $lastInteraction !== '' ? $lastInteraction : null,
        'notes' => trim((string)($_POST['notes'] ?? '')),
    ];
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/crm/relationships/'.$id.'/');
    } elseif ($action === 'update') {
        $resp = api_request('PATCH', '/crm/relationships/'.$id.'/', $payload, $token);
    } else {
        $resp = api_request('POST', '/crm/relationships/', $payload, $token);
    }
    if ($resp['ok']) {
        $message = $action === 'delete' ? 'Relationship deleted.' : ($action === 'update' ? 'Relationship updated.' : 'Relationship created.');
    } else {
        $error = $resp['error'] ?? 'Request failed.';
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$path = '/crm/relationships/' . ($search !== '' ? ('?search=' . urlencode($search)) : '');
$listResp = api_request('GET', $path, null, $token);
$rows = api_list($listResp);
$hcpOptions = api_list(api_request('GET', '/crm/hcps/', null, $token));
$repOptions = api_list(api_request('GET', '/crm/representatives/', null, $token));
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?> - <?php echo htmlspecialchars($config['app_name'], ENT_QUOTES, 'UTF-8'); ?></title>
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
        <div><h2 class="h4 mb-1">HCP Relationships</h2><p class="text-muted mb-0">Track rep-to-HCP engagement strength and interactions.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/crm/index.php">Back to CRM</a>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/hcps.php">HCPs</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/representatives.php">Representatives</a></li>
        <li class="nav-item"><a class="nav-link active" href="/crm/relationships.php">Relationships</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/catalog.php">Catalog</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/support.php">Support</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/analytics.php">Analytics</a></li>
      </ul>
      <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error) ? $error : (string)json_encode($error), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Relationship Details</strong><button type="button" class="reset-create">New</button></div>
            <div class="card-body">
              <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" id="recordId" value="">
                <input type="hidden" name="action" id="recordAction" value="create">
                <div class="mb-2"><label class="form-label">HCP *</label>
                  <select name="hcp" class="form-select form-select-sm" required><option value="">Select HCP</option>
                  <?php foreach ($hcpOptions as $hcpOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($hcpOption['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(trim((string)($hcpOption['first_name'] ?? '') . ' ' . (string)($hcpOption['last_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2"><label class="form-label">Representative *</label>
                  <select name="representative" class="form-select form-select-sm" required><option value="">Select representative</option>
                  <?php foreach ($repOptions as $repOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($repOption['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($repOption['user_username'] ?? ('User ' . ($repOption['user'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="row g-2">
                  <div class="col-6 mb-2"><label class="form-label">Type</label>
                    <select name="relationship_type" class="form-select form-select-sm">
                      <option value="professional">Professional</option><option value="personal">Personal</option>
                      <option value="referral">Referral</option><option value="other">Other</option>
                    </select>
                  </div>
                  <div class="col-6 mb-2"><label class="form-label">Strength</label>
                    <select name="strength" class="form-select form-select-sm">
                      <option value="weak">Weak</option><option value="moderate">Moderate</option><option value="strong">Strong</option>
                    </select>
                  </div>
                </div>
                <div class="mb-2"><label class="form-label">Last interaction</label><input name="last_interaction" type="date" class="form-control form-control-sm"></div>
                <div class="mb-3"><label class="form-label">Notes</label><textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
                <button class="btn btn-teal w-100" type="submit">Save relationship</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header bg-white">
              <form class="d-flex gap-2" method="get"><input name="q" class="form-control form-control-sm" placeholder="Search relationships" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
            </div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>HCP</th><th>Representative</th><th>Type</th><th>Strength</th><th>Last interaction</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-muted p-3"><?php echo $listResp['ok'] ? 'No relationships found.' : 'Unable to load relationships (' . htmlspecialchars((string)($listResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8') . ').'; ?></td></tr>
              <?php else: foreach ($rows as $row): ?>
                <tr>
                  <td class="fw-semibold"><?php echo htmlspecialchars((string)($row['hcp_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['representative_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['relationship_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><span class="badge text-bg-<?php echo ($row['strength'] ?? '') === 'strong' ? 'success' : (($row['strength'] ?? '') === 'weak' ? 'warning' : 'secondary'); ?>"><?php echo htmlspecialchars((string)($row['strength'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                  <td><?php echo htmlspecialchars((string)($row['last_interaction'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td class="text-end">
                    <div class="d-inline-flex gap-1 align-middle">
                    <button type="button" class="edit-row" data-record='<?php echo htmlspecialchars(json_encode($row, JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_TAG|JSON_HEX_AMP), ENT_QUOTES, 'UTF-8'); ?>'>Edit</button>
                    <form method="post" class="d-inline">
                      <?php echo csrf_field(); ?>
                      <input type="hidden" name="action" value="delete">
                      <input type="hidden" name="id" value="<?php echo htmlspecialchars((string)($row['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                      <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                    </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; endif; ?>
              </tbody>
            </table></div>
          </div>
        </div>
      </div>
    </main>
  </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
