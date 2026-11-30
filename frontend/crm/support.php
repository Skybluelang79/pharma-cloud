<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('crm');
$config = app_config();
$pageTitle = 'CRM - Support';
$token = $_SESSION['access_token'] ?? null;
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_write_access();
    $action = $_POST['action'] ?? 'create';
    $id = (int)($_POST['id'] ?? 0);
    $account = trim((string)($_POST['account'] ?? ''));
    $hcp = trim((string)($_POST['hcp'] ?? ''));
    $assignedTo = trim((string)($_POST['assigned_to'] ?? ''));
    $openedAt = trim((string)($_POST['opened_at'] ?? ''));
    $resolvedAt = trim((string)($_POST['resolved_at'] ?? ''));
    $payload = [
        'case_number' => trim((string)($_POST['case_number'] ?? '')),
        'account' => $account !== '' ? (int)$account : null,
        'hcp' => $hcp !== '' ? (int)$hcp : null,
        'subject' => trim((string)($_POST['subject'] ?? '')),
        'description' => trim((string)($_POST['description'] ?? '')),
        'status' => (string)($_POST['status'] ?? 'open'),
        'priority' => (string)($_POST['priority'] ?? 'medium'),
        'assigned_to' => $assignedTo !== '' ? (int)$assignedTo : null,
        'resolved_at' => $resolvedAt !== '' ? $resolvedAt : null,
    ];
    if ($openedAt !== '') {
        $payload['opened_at'] = $openedAt;
    }
    if ($action === 'delete') {
        $resp = api_request('DELETE', '/crm/support-cases/'.$id.'/');
    } elseif ($action === 'update') {
        $resp = api_request('PATCH', '/crm/support-cases/'.$id.'/', $payload, $token);
    } else {
        $resp = api_request('POST', '/crm/support-cases/', $payload, $token);
    }
    if ($resp['ok']) {
        $message = $action === 'delete' ? 'Support case deleted.' : ($action === 'update' ? 'Support case updated.' : 'Support case created.');
    } else {
        $error = $resp['error'] ?? 'Request failed.';
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$path = '/crm/support-cases/' . ($search !== '' ? ('?search=' . urlencode($search)) : '');
$listResp = api_request('GET', $path, null, $token);
$rows = api_list($listResp);
$accountOptions = api_list(api_request('GET', '/crm/accounts/', null, $token));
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
        <div><h2 class="h4 mb-1">Support Cases</h2><p class="text-muted mb-0">Log, prioritise, and resolve customer support requests.</p></div>
        <a class="btn btn-outline-secondary btn-sm" href="/crm/index.php">Back to CRM</a>
      </div>
      <ul class="nav nav-pills nav-fill gap-1 mb-3">
        <li class="nav-item"><a class="nav-link" href="/crm/index.php">Overview</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/accounts.php">Accounts</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/hcps.php">HCPs</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/representatives.php">Representatives</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/relationships.php">Relationships</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/catalog.php">Catalog</a></li>
        <li class="nav-item"><a class="nav-link active" href="/crm/support.php">Support</a></li>
        <li class="nav-item"><a class="nav-link" href="/crm/analytics.php">Analytics</a></li>
      </ul>
      <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars(is_string($error) ? $error : (string)json_encode($error), ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
      <div class="row g-3">
        <div class="col-lg-4">
          <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center"><strong>Support Case Details</strong><button type="button" class="reset-create">New</button></div>
            <div class="card-body">
              <form method="post">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="id" id="recordId" value="">
                <input type="hidden" name="action" id="recordAction" value="create">
                <div class="mb-2"><label class="form-label">Case number *</label><input name="case_number" class="form-control form-control-sm" required></div>
                <div class="mb-2"><label class="form-label">Subject *</label><input name="subject" class="form-control form-control-sm" required></div>
                <div class="row g-2">
                  <div class="col-6 mb-2"><label class="form-label">Status</label>
                    <select name="status" class="form-select form-select-sm">
                      <option value="open">Open</option><option value="in_progress">In Progress</option>
                      <option value="resolved">Resolved</option><option value="closed">Closed</option>
                    </select>
                  </div>
                  <div class="col-6 mb-2"><label class="form-label">Priority</label>
                    <select name="priority" class="form-select form-select-sm">
                      <option value="low">Low</option><option value="medium">Medium</option>
                      <option value="high">High</option><option value="critical">Critical</option>
                    </select>
                  </div>
                </div>
                <div class="mb-2"><label class="form-label">Account</label>
                  <select name="account" class="form-select form-select-sm"><option value="">No account</option>
                  <?php foreach ($accountOptions as $accountOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($accountOption['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($accountOption['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2"><label class="form-label">HCP</label>
                  <select name="hcp" class="form-select form-select-sm"><option value="">No HCP</option>
                  <?php foreach ($hcpOptions as $hcpOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($hcpOption['id'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(trim((string)($hcpOption['first_name'] ?? '') . ' ' . (string)($hcpOption['last_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2"><label class="form-label">Assigned to</label>
                  <select name="assigned_to" class="form-select form-select-sm"><option value="">Unassigned</option>
                  <?php foreach ($repOptions as $repOption): ?>
                    <option value="<?php echo htmlspecialchars((string)($repOption['user'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string)($repOption['user_username'] ?? ('User ' . ($repOption['user'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?></option>
                  <?php endforeach; ?>
                  </select>
                </div>
                <div class="mb-2"><label class="form-label">Description</label><textarea name="description" class="form-control form-control-sm" rows="2"></textarea></div>
                <div class="row g-2">
                  <div class="col-6 mb-2"><label class="form-label">Opened at</label><input name="opened_at" class="form-control form-control-sm" placeholder="2026-11-20T09:00:00Z"></div>
                  <div class="col-6 mb-2"><label class="form-label">Resolved at</label><input name="resolved_at" class="form-control form-control-sm" placeholder="Optional"></div>
                </div>
                <button class="btn btn-teal w-100 mt-2" type="submit">Save support case</button>
              </form>
            </div>
          </div>
        </div>
        <div class="col-lg-8">
          <div class="card">
            <div class="card-header bg-white">
              <form class="d-flex gap-2" method="get"><input name="q" class="form-control form-control-sm" placeholder="Search support cases" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>"><button class="btn btn-sm btn-outline-secondary">Search</button></form>
            </div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0">
              <thead><tr><th>Case</th><th>Subject</th><th>Account</th><th>Status</th><th>Priority</th><th>Assigned</th><th class="text-end">Actions</th></tr></thead>
              <tbody>
              <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-muted p-3"><?php echo $listResp['ok'] ? 'No support cases found.' : 'Unable to load support cases (' . htmlspecialchars((string)($listResp['error'] ?? 'API unavailable'), ENT_QUOTES, 'UTF-8') . ').'; ?></td></tr>
              <?php else: foreach ($rows as $row): ?>
                <tr>
                  <td><code><?php echo htmlspecialchars((string)($row['case_number'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></code></td>
                  <td class="fw-semibold"><?php echo htmlspecialchars((string)($row['subject'] ?? ''), ENT_QUOTES, 'UTF-8'); ?><div class="small text-muted"><?php echo htmlspecialchars((string)($row['opened_at'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div></td>
                  <td><?php echo htmlspecialchars((string)($row['account_name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                  <td><span class="badge text-bg-<?php echo ($row['status'] ?? '') === 'closed' ? 'secondary' : (($row['status'] ?? '') === 'resolved' ? 'success' : 'info'); ?>"><?php echo htmlspecialchars((string)($row['status'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                  <td><span class="badge text-bg-<?php echo ($row['priority'] ?? '') === 'critical' ? 'danger' : (($row['priority'] ?? '') === 'high' ? 'warning' : 'light'); ?>"><?php echo htmlspecialchars((string)($row['priority'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span></td>
                  <td><?php echo htmlspecialchars((string)($row['assigned_to_username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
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
