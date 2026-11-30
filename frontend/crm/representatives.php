<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM - Representatives';
$token = $_SESSION['access_token'] ?? null;
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $user = trim((string)($_POST['user'] ?? ''));
    $manager = trim((string)($_POST['manager'] ?? ''));
    $quota = trim((string)($_POST['quota'] ?? ''));
    $payload = [
        'user' => $user !== '' ? (int)$user : 0,
        'territory' => trim((string)($_POST['territory'] ?? '')),
        'quota' => $quota !== '' ? $quota : '0',
        'manager' => $manager !== '' ? (int)$manager : null,
    ];
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/crm/representatives/'.$id.'/');
    } elseif ($action === 'update') {
        $resp = api_request('PATCH', '/crm/representatives/'.$id.'/', $payload, $token);
    } else {
        $resp = api_request('POST', '/crm/representatives/', $payload, $token);
    }
    if ($resp['ok']) {
        $message = $action === 'delete' ? 'Representative deleted.' : ($action === 'update' ? 'Representative updated.' : 'Representative created.');
    } else {
        $error = $resp['error'] ?? 'Request failed.';
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$path = '/crm/representatives/' . ($search !== '' ? ('?search=' . urlencode($search)) : '');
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
        <div><h2 class="h4 mb-1">Sales Representatives</h2><p class="text-muted mb-0">Assign territories, quotas, and reporting managers.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/crm/index.php">Back to CRM</a>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/hcps.php">HCPs</a></li>
        <li class="nav-item"><a class="nav-link active" href="/crm/representatives.php">Representatives</a></li>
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
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Representative Details</strong><button type="button" class="reset-create">New</button></div>
            <div class="card-body">
              <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" id="recordId" value="">
                <input type="hidden" name="action" id="recordAction" value="create">
                <div class="mb-2"><label class="form-label">User ID *</label><input name="user" type="number" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label">Territory</label><input name="territory" class="form-control form-control-sm"></div>
                <div class="mb-2"><label class="form-label">Quota</label><input name="quota" type="number" step="0.01" class="form-control form-control-sm" value="0"></div>
                <div class="mb-3"><label class="form-label">Manager</label>
                  <select name="manager" class="form-select form-select-sm"><option value="">No manager</option>
                  <?php foreach ($repOptions as $repOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($repOption['user'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($repOption['user_username'] ?? ('User ' . ($repOption['user'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <button class="btn btn-teal w-100" type="submit">Save representative</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header bg-white">
              <form class="d-flex gap-2" method="get"><input name="q" class="form-control form-control-sm" placeholder="Search representatives" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
            </div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>User</th><th>Territory</th><th>Quota</th><th>Manager</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="5" class="text-muted p-3"><?php echo $listResp['ok'] ? 'No representatives found.' : 'Unable to load representatives (' . htmlspecialchars((string)($listResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8') . ').'; ?></td></tr>
              <?php else: foreach ($rows as $row): ?>
                <tr>
                  <td class="fw-semibold"><?php echo htmlspecialchars((string)($row['user_username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['territory'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['quota'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><?php echo htmlspecialchars((string)($row['manager_username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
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
