<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM - HCPs';
$token = $_SESSION['access_token'] ?? null;
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $account = trim((string)($_POST['account'] ?? ''));
    $payload = [
        'first_name' => trim((string)($_POST['first_name'] ?? '')),
        'last_name' => trim((string)($_POST['last_name'] ?? '')),
        'specialty' => trim((string)($_POST['specialty'] ?? '')),
        'role' => trim((string)($_POST['role'] ?? '')),
        'account' => $account !== '' ? (int)$account : null,
        'email' => trim((string)($_POST['email'] ?? '')),
        'phone' => trim((string)($_POST['phone'] ?? '')),
        'consent_contact' => isset($_POST['consent_contact']),
    ];
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/crm/hcps/'.$id.'/');
    } elseif ($action === 'update') {
        $resp = api_request('PATCH', '/crm/hcps/'.$id.'/', $payload, $token);
    } else {
        $resp = api_request('POST', '/crm/hcps/', $payload, $token);
    }
    if ($resp['ok']) {
        $message = $action === 'delete' ? 'HCP deleted.' : ($action === 'update' ? 'HCP updated.' : 'HCP created.');
    } else {
        $error = $resp['error'] ?? 'Request failed.';
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$path = '/crm/hcps/' . ($search !== '' ? ('?search=' . urlencode($search)) : '');
$listResp = api_request('GET', $path, null, $token);
$rows = api_list($listResp);
$accountOptions = api_list(api_request('GET', '/crm/accounts/', null, $token));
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
        <div><h2 class="h4 mb-1">Healthcare Professionals</h2><p class="text-muted mb-0">Maintain HCP profiles, specialties, and contact consent.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/crm/index.php">Back to CRM</a>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link active" href="/crm/hcps.php">HCPs</a></li>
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
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>HCP Details</strong><button type="button" class="reset-create">New</button></div>
            <div class="card-body">
              <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" id="recordId" value="">
                <input type="hidden" name="action" id="recordAction" value="create">
                <div class="row g-2">
                  <div class="col-6 mb-2"><label class="form-label">First name *</label><input name="first_name" class="form-control form-control-sm" required></div>
                  <div class="col-6 mb-2"><label class="form-label">Last name *</label><input name="last_name" class="form-control form-control-sm" required></div>
                </div>
                <div class="mb-2"><label class="form-label">Specialty</label><input name="specialty" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Role</label><input name="role" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Account</label>
                  <select name="account" class="form-select form-select-sm"><option value="">No account</option>
                  <?php foreach ($accountOptions as $accountOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($accountOption['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($accountOption['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2"><label class="form-label">Email</label><input name="email" type="email" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Phone</label><input name="phone" class="form-control form-control-sm"></div>
                <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="consent_contact" id="consentContact"><label class="form-check-label" for="consentContact">Consent to contact</label></div>
                <button class="btn btn-teal w-100" type="submit">Save HCP</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header bg-white">
              <form class="d-flex gap-2" method="get"><input name="q" class="form-control form-control-sm" placeholder="Search HCPs" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
            </div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>Name</th><th>Specialty</th><th>Role</th><th>Account</th><th>Email</th><th>Consent</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-muted p-3"><?php echo $listResp['ok'] ? 'No HCPs found.' : 'Unable to load HCPs (' . htmlspecialchars((string)($listResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8') . ').'; ?></td></tr>
              <?php else: foreach ($rows as $row): ?>
                <tr>
                  <td class="fw-semibold"><?php echo htmlspecialchars(trim((string)($row['first_name'] ?? '') . ' ' . (string)($row['last_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['specialty'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['role'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['account_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['email'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php if (!empty($row['consent_contact'])): ?><span class="badge text-bg-success">Yes</span><?php else: ?><span class="badge text-bg-secondary">No</span><?php endif; ?></td>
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
