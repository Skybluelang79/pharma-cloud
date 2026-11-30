<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM - Accounts';
$token = $_SESSION['access_token'] ?? null;
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $owner = trim((string)($_POST['owner'] ?? ''));
    $organization = trim((string)($_POST['organization'] ?? ''));
    $payload = [
        'name' => trim((string)($_POST['name'] ?? '')),
        'account_type' => (string)($_POST['account_type'] ?? 'hospital'),
        'region' => trim((string)($_POST['region'] ?? '')),
        'contact_email' => trim((string)($_POST['contact_email'] ?? '')),
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'status' => (string)($_POST['status'] ?? 'prospect'),
        'owner' => $owner !== '' ? (int)$owner : null,
        'organization' => $organization !== '' ? (int)$organization : null,
    ];
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/crm/accounts/'.$id.'/');
    } elseif ($action === 'update') {
        $resp = api_request('PATCH', '/crm/accounts/'.$id.'/', $payload, $token);
    } else {
        $resp = api_request('POST', '/crm/accounts/', $payload, $token);
    }
    if ($resp['ok']) {
        $message = $action === 'delete' ? 'Account deleted.' : ($action === 'update' ? 'Account updated.' : 'Account created.');
    } else {
        $error = $resp['error'] ?? 'Request failed.';
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$path = '/crm/accounts/' . ($search !== '' ? ('?search=' . urlencode($search)) : '');
$listResp = api_request('GET', $path, null, $token);
$rows = api_list($listResp);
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
        <div><h2 class="h4 mb-1">CRM Accounts</h2><p class="text-muted mb-0">Manage hospitals, pharmacies, distributors, and clinics.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/crm/index.php">Back to CRM</a>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link active" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/hcps.php">HCPs</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/representatives.php">Representatives</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/relationships.php">Relationships</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/catalog.php">Catalog</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/support.php">Support</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/analytics.php">Analytics</a></li>
      </ul>
      <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error) ? $error : (string)json_encode($error), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Account Details</strong><button type="button" class="reset-create">New</button></div>
            <div class="card-body">
              <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" id="recordId" value="">
                <input type="hidden" name="action" id="recordAction" value="create">
                <div class="mb-2"><label class="form-label">Name *</label><input name="name" class="form-control form-control-sm" required></div>
                <div class="row g-2">
                  <div class="col-6 mb-2"><label class="form-label">Type</label>
                    <select name="account_type" class="form-select form-select-sm">
                      <option value="hospital">Hospital</option><option value="pharmacy">Pharmacy</option>
                      <option value="distributor">Distributor</option><option value="clinic">Clinic</option>
                    </select>
                  </div>
                  <div class="col-6 mb-2"><label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-sm">
                      <option value="prospect">Prospect</option><option value="active">Active</option><option value="inactive">Inactive</option>
                    </select>
                  </div>
                </div>
                <div class="mb-2"><label class="form-label">Region</label><input name="region" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Contact email</label><input name="contact_email" type="email" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Owner</label>
                  <select name="owner" class="form-select form-select-sm"><option value="">Unassigned</option>
                  <?php foreach ($repOptions as $rep): ?>
                    <option value="<?php echo htmlspecialchars((string)($rep['user'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($rep['user_username'] ?? ('User ' . ($rep['user'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-3"><label class="form-label">Organization ID</label><input name="organization" type="number" class="form-control form-control-sm" placeholder="Optional"></div>
                <button class="btn btn-teal w-100" type="submit">Save account</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header bg-white">
              <form class="d-flex gap-2" method="get"><input name="q" class="form-control form-control-sm" placeholder="Search accounts" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
            </div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>Name</th><th>Type</th><th>Region</th><th>Status</th><th>Owner</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="6" class="text-muted p-3"><?php echo $listResp['ok'] ? 'No accounts found.' : 'Unable to load accounts (' . htmlspecialchars((string)($listResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8') . ').'; ?></td></tr>
              <?php else: foreach ($rows as $row): ?>
                <tr>
                  <td><div class="fw-semibold"><?php echo htmlspecialchars((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div><div class="small text-muted"><?php echo htmlspecialchars((string)($row['contact_email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div></td>
                  <td><?php echo htmlspecialchars((string)($row['account_type'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['region'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><span class="badge text-bg-<?php echo ($row['status'] ?? '') === 'active' ? 'success' : (($row['status'] ?? '') === 'inactive' ? 'secondary' : 'info'); ?>"><?php echo htmlspecialchars((string)($row['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                  <td><?php echo htmlspecialchars((string)($row['owner_username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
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
