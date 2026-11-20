<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/auth.php';
require_module_access('audit');
$config = app_config();
$pageTitle = 'Audit Trail';
$token = $_SESSION['access_token'] ?? null;

$filters = [
    'module' => trim($_GET['module'] ?? ''),
    'action' => trim($_GET['action'] ?? ''),
    'actor' => trim($_GET['actor'] ?? ''),
    'date_from' => trim($_GET['date_from'] ?? ''),
    'date_to' => trim($_GET['date_to'] ?? ''),
    'q' => trim($_GET['q'] ?? ''),
];
$query = http_build_query(array_filter($filters, static fn($value) => $value !== ''));
$resp = api_request('GET', '/audit/events/' . ($query !== '' ? '?' . $query : ''), null, $token);
$events = api_list($resp);
$total = (is_array($resp['data']) && isset($resp['data']['count'])) ? (int) $resp['data']['count'] : count($events);

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?php echo h($pageTitle); ?> - <?php echo h($config['app_name']); ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
  <link rel="stylesheet" href="/assets/css/app.css">
</head>
<body><div class="app-shell d-flex"><?php include __DIR__ . '/../components/sidebar.php'; ?><div class="main flex-grow-1">
<?php include __DIR__ . '/../components/header.php'; ?>
<main class="content container-fluid">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <div><h2 class="h4 mb-1">Audit Trail</h2><p class="text-muted mb-0">Read-only record of mutations across the platform.</p></div>
    <span class="badge text-bg-secondary"><?php echo h($total); ?> events</span>
  </div>
  <?php if (function_exists('is_read_only_user') && is_read_only_user()): ?><div class="alert alert-info py-2">You have read-only audit access.</div><?php endif; ?>
  <?php if (!$resp['ok']): ?><div class="alert alert-warning py-2"><?php echo h($resp['error'] ?: 'Audit log unavailable.'); ?></div><?php endif; ?>
  <div class="card mb-3"><div class="card-body">
    <form class="row g-2" method="get">
      <div class="col-md-2"><input name="module" class="form-control form-control-sm" placeholder="Module" value="<?php echo h($filters['module']); ?>"></div>
      <div class="col-md-2"><select name="action" class="form-select form-select-sm"><option value="">All actions</option><?php foreach (['POST','PUT','PATCH','DELETE'] as $a): ?><option value="<?php echo h($a); ?>" <?php echo $filters['action'] === $a ? 'selected' : ''; ?>><?php echo h($a); ?></option><?php endforeach; ?></select></div>
      <div class="col-md-2"><input name="actor" class="form-control form-control-sm" placeholder="Actor" value="<?php echo h($filters['actor']); ?>"></div>
      <div class="col-md-2"><input name="date_from" type="date" class="form-control form-control-sm" value="<?php echo h($filters['date_from']); ?>"></div>
      <div class="col-md-2"><input name="date_to" type="date" class="form-control form-control-sm" value="<?php echo h($filters['date_to']); ?>"></div>
      <div class="col-md-2"><button class="btn btn-sm btn-teal w-100">Filter</button></div>
    </form>
  </div></div>
  <div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead class="table-light"><tr><th>When (UTC)</th><th>Actor</th><th>Action</th><th>Module</th><th>Entity</th><th>Summary</th><th>Status</th><th>IP</th></tr></thead>
    <tbody>
      <?php if (!$events): ?><tr><td colspan="8" class="text-center text-muted py-4">No audit events found.</td></tr><?php endif; ?>
      <?php foreach ($events as $event): ?>
        <tr>
          <td class="small"><?php echo h($event['created_at'] ?? ''); ?></td>
          <td class="small"><?php echo h($event['actor_username'] ?? 'anonymous'); ?></td>
          <td><span class="badge text-bg-light"><?php echo h($event['action'] ?? ''); ?></span></td>
          <td class="small"><?php echo h($event['module'] ?? ''); ?></td>
          <td class="small"><?php echo h(($event['entity_type'] ?? '') . (($event['entity_id'] ?? '') !== '' ? ' #' . $event['entity_id'] : '')); ?></td>
          <td class="small"><?php echo h($event['summary'] ?? ''); ?><?php if (!empty($event['changes'])): ?><div class="text-muted" title="<?php echo h(json_encode($event['changes'])); ?>"><?php echo h(substr(json_encode($event['changes']), 0, 120)); ?></div><?php endif; ?></td>
          <td class="small"><?php echo h($event['status_code'] ?? ''); ?></td>
          <td class="small"><?php echo h($event['ip_address'] ?? ''); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>
</main></div></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script src="/assets/js/app.js"></script>
</body></html>
